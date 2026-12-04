<?php

use App\Enums\CopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);
});

function catalogueUserWithRole(string $roleName): User
{
    $user = User::factory()->create();
    $role = Role::query()->where('name', $roleName)->firstOrFail();
    $user->roles()->attach($role);

    return $user;
}

function catalogueCopyPayload(array $overrides = []): array
{
    return array_replace([
        'accession_number' => 'ACC-'.Str::upper(Str::random(10)),
        'barcode' => null,
        'acquisition_date' => null,
        'acquisition_cost' => null,
        'condition' => 'good',
        'shelf_location' => null,
        'notes' => null,
    ], $overrides);
}

test('authors can be created updated and viewed with associated books', function () {
    $this->actingAs(catalogueUserWithRole('Librarian'));
    $author = Author::factory()->create(['name' => 'Octavia Wells']);
    $book = Book::factory()->create(['title' => 'The River Atlas']);
    $book->authors()->attach($author);

    $this->get(route('authors.index'))
        ->assertOk()
        ->assertSee('Octavia Wells');

    $this->get(route('authors.show', $author))
        ->assertOk()
        ->assertSee('The River Atlas');

    $this->put(route('authors.update', $author), [
        'name' => 'Octavia M. Wells',
        'biography' => 'A sample author biography.',
    ])->assertRedirect(route('authors.show', $author));

    $this->assertDatabaseHas('authors', [
        'id' => $author->id,
        'name' => 'Octavia M. Wells',
        'biography' => 'A sample author biography.',
    ]);
});

test('categories can be created updated and viewed with associated books', function () {
    $this->actingAs(catalogueUserWithRole('Librarian'));
    $category = Category::factory()->create(['name' => 'Natural History']);
    $book = Book::factory()->create(['title' => 'Field Notes']);
    $book->categories()->attach($category);

    $this->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Natural History');

    $this->get(route('categories.show', $category))
        ->assertOk()
        ->assertSee('Field Notes');

    $this->put(route('categories.update', $category), [
        'name' => 'Regional Natural History',
        'description' => 'Updated category description.',
    ])->assertRedirect(route('categories.show', $category));

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Regional Natural History',
        'description' => 'Updated category description.',
    ]);
});

test('category names are unique and the current category can retain its name', function () {
    $this->actingAs(catalogueUserWithRole('Librarian'));
    $category = Category::factory()->create(['name' => 'History']);
    Category::factory()->create(['name' => 'Science']);

    $this->put(route('categories.update', $category), [
        'name' => 'History',
        'description' => null,
    ])->assertRedirect(route('categories.show', $category))
        ->assertSessionHasNoErrors();

    $this->post(route('categories.store'), [
        'name' => 'Science',
        'description' => null,
    ])->assertSessionHasErrors('name');
});

test('books can be created without an ISBN and synchronize multiple authors and categories', function () {
    $this->actingAs(catalogueUserWithRole('Librarian'));
    $authors = Author::factory()->count(2)->create();
    $categories = Category::factory()->count(2)->create();

    $this->post(route('books.store'), [
        'title' => 'Unnumbered Field Guide',
        'author_ids_selected' => '1',
        'author_ids' => $authors->modelKeys(),
        'category_ids_selected' => '1',
        'category_ids' => $categories->modelKeys(),
    ])->assertSessionHasNoErrors();

    $book = Book::query()->where('title', 'Unnumbered Field Guide')->firstOrFail();

    expect($book->isbn)->toBeNull()
        ->and($book->authors)->toHaveCount(2)
        ->and($book->categories)->toHaveCount(2);

    $this->assertDatabaseCount('book_author', 2);
    $this->assertDatabaseCount('book_category', 2);

    $this->put(route('books.update', $book), [
        'title' => 'Updated Field Guide',
        'author_ids_selected' => '1',
        'author_ids' => [$authors->first()->id],
        'category_ids_selected' => '1',
        'category_ids' => [$categories->last()->id],
    ])->assertRedirect(route('books.show', $book));

    $book->refresh();

    expect($book->title)->toBe('Updated Field Guide')
        ->and($book->authors->modelKeys())->toBe([$authors->first()->id])
        ->and($book->categories->modelKeys())->toBe([$categories->last()->id]);
});

test('book forms reject unknown author and category identifiers', function () {
    $this->actingAs(catalogueUserWithRole('Admin'));

    $this->post(route('books.store'), [
        'title' => 'Invalid relationship book',
        'author_ids_selected' => '1',
        'author_ids' => [99999],
        'category_ids_selected' => '1',
        'category_ids' => [99999],
    ])->assertSessionHasErrors(['author_ids.0', 'category_ids.0']);
});

test('catalogue staff roles can create authors categories books and physical copies', function (string $roleName) {
    $this->actingAs(catalogueUserWithRole($roleName));
    $author = Author::factory()->create();
    $category = Category::factory()->create();

    $this->post(route('authors.store'), [
        'name' => 'Staff-created Author',
        'biography' => null,
    ])->assertRedirect();

    $this->post(route('categories.store'), [
        'name' => 'Staff-created Category',
        'description' => null,
    ])->assertRedirect();

    $this->post(route('books.store'), [
        'title' => 'Staff-created Book',
        'author_ids_selected' => '1',
        'author_ids' => [$author->id],
        'category_ids_selected' => '1',
        'category_ids' => [$category->id],
    ])->assertSessionHasNoErrors();

    $book = Book::query()->where('title', 'Staff-created Book')->firstOrFail();

    $this->post(route('books.copies.store', $book), catalogueCopyPayload())
        ->assertRedirect(route('books.show', $book));

    $this->assertDatabaseHas('book_copies', [
        'book_id' => $book->id,
        'status' => CopyStatus::Available->value,
    ]);
})->with(['Admin', 'Librarian']);

test('members can browse the catalogue but cannot write catalogue records', function () {
    $member = catalogueUserWithRole('Member');
    $author = Author::factory()->create();
    $category = Category::factory()->create();
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->for($book)->create();

    $this->actingAs($member)
        ->get(route('books.index'))
        ->assertOk()
        ->assertSee($book->title);

    $this->get(route('books.show', $book))->assertOk();
    $this->get(route('authors.index'))->assertOk();
    $this->get(route('authors.show', $author))->assertOk();
    $this->get(route('categories.index'))->assertOk();
    $this->get(route('categories.show', $category))->assertOk();

    $this->post(route('authors.store'), ['name' => 'Member Author'])
        ->assertForbidden();
    $this->put(route('authors.update', $author), ['name' => 'Changed Author'])
        ->assertForbidden();
    $this->post(route('categories.store'), ['name' => 'Member Category'])
        ->assertForbidden();
    $this->put(route('categories.update', $category), ['name' => 'Changed Category'])
        ->assertForbidden();
    $this->post(route('books.store'), ['title' => 'Member Book'])
        ->assertForbidden();
    $this->put(route('books.update', $book), ['title' => 'Changed Book'])
        ->assertForbidden();
    $this->post(route('books.copies.store', $book), catalogueCopyPayload())
        ->assertForbidden();
    $this->put(route('books.copies.update', [$book, $copy]), catalogueCopyPayload([
        'accession_number' => $copy->accession_number,
    ]))->assertForbidden();
});

test('catalogue search covers book fields and related authors categories and copies', function () {
    $this->actingAs(catalogueUserWithRole('Member'));
    $author = Author::factory()->create(['name' => 'Rivers Scholar']);
    $category = Category::factory()->create(['name' => 'Water Geography']);
    $book = Book::factory()->create([
        'title' => 'Atlas of Waterways',
        'isbn' => '9781234567890',
        'publisher' => 'River House Press',
        'publication_year' => 2020,
    ]);
    $book->authors()->attach($author);
    $book->categories()->attach($category);
    BookCopy::factory()->for($book)->create([
        'accession_number' => 'ACC-WATER-001',
        'barcode' => 'BAR-WATER-001',
        'status' => CopyStatus::Available,
    ]);

    foreach ([
        'Atlas of Waterways',
        '9781234567890',
        'River House Press',
        'Rivers Scholar',
        'Water Geography',
        'ACC-WATER-001',
    ] as $term) {
        $this->get(route('books.index', ['search' => $term]))
            ->assertOk()
            ->assertSee('Atlas of Waterways');
    }

    $this->get(route('books.index', [
        'search' => 'Atlas',
        'category_id' => $category->id,
        'publication_year' => 2020,
        'available_only' => 1,
    ]))->assertOk()
        ->assertSee('Atlas of Waterways');

    BookCopy::factory()->for($book)->create([
        'accession_number' => 'ACC-WATER-002',
        'status' => CopyStatus::Borrowed,
    ]);

    $this->get(route('books.index', [
        'search' => 'Atlas',
        'available_only' => 1,
    ]))->assertOk()
        ->assertSee('Atlas of Waterways');

    $unavailableBook = Book::factory()->create(['title' => 'No Available Copy']);
    BookCopy::factory()->for($unavailableBook)->create([
        'status' => CopyStatus::Borrowed,
    ]);

    $this->get(route('books.index', ['available_only' => 1]))
        ->assertOk()
        ->assertDontSee('No Available Copy');
});

test('book catalogue results are paginated', function () {
    $this->actingAs(catalogueUserWithRole('Member'));
    Book::factory()->count(13)->create();

    $this->get(route('books.index'))
        ->assertOk()
        ->assertSee('Next')
        ->assertSee('Showing');
});

test('physical copies have unique accession numbers optional unique barcodes and editable details', function () {
    $this->actingAs(catalogueUserWithRole('Librarian'));
    $book = Book::factory()->create();

    $this->post(route('books.copies.store', $book), catalogueCopyPayload([
        'accession_number' => 'ACC-ONE',
    ]))->assertRedirect(route('books.show', $book));

    $this->post(route('books.copies.store', $book), catalogueCopyPayload([
        'accession_number' => 'ACC-TWO',
    ]))->assertRedirect(route('books.show', $book));

    $this->assertDatabaseCount('book_copies', 2);
    $this->assertDatabaseHas('book_copies', ['accession_number' => 'ACC-ONE', 'barcode' => null]);
    $this->assertDatabaseHas('book_copies', ['accession_number' => 'ACC-TWO', 'barcode' => null]);

    $this->post(route('books.copies.store', $book), catalogueCopyPayload([
        'accession_number' => 'ACC-ONE',
    ]))->assertSessionHasErrors('accession_number');

    $this->post(route('books.copies.store', $book), catalogueCopyPayload([
        'accession_number' => 'ACC-THREE',
        'barcode' => 'BAR-DUPLICATE',
    ]))->assertRedirect();

    $copy = BookCopy::query()->where('accession_number', 'ACC-TWO')->firstOrFail();

    $this->put(route('books.copies.update', [$book, $copy]), catalogueCopyPayload([
        'accession_number' => 'ACC-TWO-UPDATED',
        'barcode' => 'BAR-DUPLICATE',
    ]))->assertSessionHasErrors('barcode');

    $this->put(route('books.copies.update', [$book, $copy]), catalogueCopyPayload([
        'accession_number' => 'ACC-TWO-UPDATED',
        'barcode' => 'BAR-UNIQUE',
        'condition' => 'fair',
        'shelf_location' => 'A-12-3',
    ]))->assertRedirect(route('books.show', $book));

    $this->assertDatabaseHas('book_copies', [
        'id' => $copy->id,
        'accession_number' => 'ACC-TWO-UPDATED',
        'barcode' => 'BAR-UNIQUE',
        'condition' => 'fair',
        'shelf_location' => 'A-12-3',
    ]);
});

test('copy routes are scoped to their parent book', function () {
    $this->actingAs(catalogueUserWithRole('Librarian'));
    $firstBook = Book::factory()->create();
    $secondBook = Book::factory()->create();
    $copy = BookCopy::factory()->for($secondBook)->create();

    $this->get(route('books.copies.edit', [$firstBook, $copy]))
        ->assertNotFound();

    $this->put(route('books.copies.update', [$firstBook, $copy]), catalogueCopyPayload([
        'accession_number' => $copy->accession_number,
    ]))->assertNotFound();
});

test('only available copies can be withdrawn and books with copies cannot be deleted', function () {
    $this->actingAs(catalogueUserWithRole('Admin'));
    $book = Book::factory()->create();
    $availableCopy = BookCopy::factory()->for($book)->create([
        'status' => CopyStatus::Available,
    ]);
    $borrowedCopy = BookCopy::factory()->for($book)->create([
        'status' => CopyStatus::Borrowed,
    ]);

    $this->patch(route('books.copies.withdraw', [$book, $availableCopy]))
        ->assertRedirect(route('books.show', $book));

    $this->assertDatabaseHas('book_copies', [
        'id' => $availableCopy->id,
        'status' => CopyStatus::Withdrawn->value,
    ]);

    $this->from(route('books.show', $book))
        ->patch(route('books.copies.withdraw', [$book, $borrowedCopy]))
        ->assertRedirect(route('books.show', $book))
        ->assertSessionHasErrors('copy');

    $this->delete(route('books.show', $book))->assertMethodNotAllowed();

    $this->expectException(QueryException::class);
    $book->delete();
});

test('author and category deletion cascades their catalogue pivot rows', function () {
    $author = Author::factory()->create();
    $category = Category::factory()->create();
    $book = Book::factory()->create();
    $book->authors()->attach($author);
    $book->categories()->attach($category);

    $author->delete();
    $category->delete();

    $this->assertDatabaseMissing('book_author', [
        'book_id' => $book->id,
        'author_id' => $author->id,
    ]);
    $this->assertDatabaseMissing('book_category', [
        'book_id' => $book->id,
        'category_id' => $category->id,
    ]);
    $this->assertModelExists($book);
});

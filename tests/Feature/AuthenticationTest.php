<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('staff can sign in and sign out without public account registration', function () {
    $user = User::factory()->create([
        'email' => 'librarian@example.test',
        'password' => 'secure-password',
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Staff sign in');

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secure-password',
    ])->assertRedirect(route('books.index'))
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'))
        ->assertRedirect(route('books.index'));

    $this->assertGuest();
    $this->get('/register')->assertNotFound();
});

test('invalid staff credentials do not authenticate the user', function () {
    $user = User::factory()->create([
        'email' => 'staff@example.test',
        'password' => 'secure-password',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('catalogue writes require authentication', function () {
    $this->post(route('authors.store'), [
        'name' => 'Unauthenticated Author',
    ])->assertRedirect(route('login'));
});

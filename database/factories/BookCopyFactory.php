<?php

namespace Database\Factories;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'accession_number' => 'ACC-'.fake()->unique()->numerify('######'),
            'barcode' => null,
            'acquisition_date' => fake()->optional()->date(),
            'acquisition_cost' => fake()->optional()->randomFloat(2, 0, 1000),
            'condition' => CopyCondition::Good,
            'status' => CopyStatus::Available,
            'shelf_location' => fake()->optional()->bothify('##-?-##'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

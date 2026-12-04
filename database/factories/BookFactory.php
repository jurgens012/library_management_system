<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'isbn' => fake()->boolean(50) ? fake()->unique()->numerify('978##########') : null,
            'description' => fake()->optional()->paragraph(),
            'publisher' => fake()->optional()->company(),
            'publication_year' => fake()->optional()->numberBetween(1500, 2026),
            'edition' => fake()->boolean(50) ? fake()->numberBetween(1, 10).' edition' : null,
            'language' => fake()->optional()->randomElement(['English', 'French', 'Spanish']),
            'cover_image_path' => null,
        ];
    }
}

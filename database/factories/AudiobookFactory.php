<?php

namespace Database\Factories;

use App\Models\Audiobook;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Audiobook> */
class AudiobookFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'title' => ucfirst($title),
            'slug' => Str::slug($title),
            'author' => fake()->name(),
            'narrator' => fake()->name(),
            'description' => fake()->paragraph(),
            'published' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Audiobook;
use App\Models\Chapter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Chapter> */
class ChapterFactory extends Factory
{
    public function definition(): array
    {
        return ['audiobook_id' => Audiobook::factory(), 'title' => 'Kapitel'];
    }
}

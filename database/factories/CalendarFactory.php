<?php

namespace Database\Factories;

use App\Enums\CalendarTheme;
use App\Models\Calendar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Calendar> */
class CalendarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Adventskalender',
            'subdomain' => fake()->unique()->lexify('kalender-????'),
            'year' => 2026,
            'theme' => CalendarTheme::Classic,
            'settings' => [],
            'published' => true,
        ];
    }
}

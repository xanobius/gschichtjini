<?php

namespace Database\Seeders;

use App\Enums\CalendarTheme;
use App\Models\Audiobook;
use App\Models\Calendar;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Demo data for local development only. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new RuntimeException('Demo data is for local development only. Use app:create-admin instead.');
        }

        User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
        $listener = User::factory()->create(['name' => 'Hörer', 'email' => 'user@example.com']);

        foreach (['Der Schneesturm', 'Die Lichter am Hafen'] as $title) {
            $book = Audiobook::factory()->create(['title' => $title, 'slug' => Str::slug($title)]);
            $book->users()->attach($listener);

            foreach (range(1, 3) as $i) {
                $book->chapters()->create(['title' => "Kapitel {$i}", 'sort' => $i, 'audio_path' => $this->audio()]);
            }
        }

        foreach (CalendarTheme::cases() as $theme) {
            $calendar = Calendar::create([
                'title' => 'Vierundzwanzig Geschichten', 'subdomain' => $theme->value, 'year' => now()->year, 'theme' => $theme,
                'settings' => ['intro' => 'Jeden Tag im Advent öffnet sich ein neues Türchen.'], 'published' => true,
            ]);

            foreach ($calendar->doors as $door) {
                $door->update([
                    'title' => "Geschichte {$door->day}",
                    'text' => '<p>Eine kleine Geschichte zum <strong>Zuhören</strong>.</p>',
                    'audio_path' => $this->audio(),
                ]);
            }
        }
    }

    private function audio(): string
    {
        $path = 'audio/'.Str::random(40).'.mp3';
        Storage::disk('local')->put($path, file_get_contents(base_path('tests/Fixtures/tone.mp3')));

        return $path;
    }
}

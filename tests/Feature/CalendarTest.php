<?php

namespace Tests\Feature;

use App\Enums\CalendarTheme;
use App\Models\Calendar;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private function calendar(array $attributes = []): Calendar
    {
        return Calendar::factory()->create(['subdomain' => 'familie', ...$attributes]);
    }

    private function at(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Europe/Zurich'));
    }

    private function fillDoor(Calendar $calendar, int $day): void
    {
        $image = UploadedFile::fake()->image('x.jpg')->store('calendar-images', 'local');
        $calendar->doors()->where('day', $day)->first()->update([
            'title' => "Geheimnis {$day}", 'text' => '<p>Text</p><script>alert(1)</script>',
            'audio_path' => $this->storeAudio(), 'image_path' => $image,
        ]);
    }

    public function test_a_calendar_has_24_doors(): void
    {
        $this->assertSame(range(1, 24), $this->calendar()->doors()->pluck('day')->all());
    }

    /** @return array<string, array{string, int, bool}> */
    public static function doorTimes(): array
    {
        return [
            'one second before midnight' => ['2026-12-04 23:59:59', 5, false],
            'at midnight' => ['2026-12-05 00:00:00', 5, true],
            'earlier door stays open' => ['2026-12-05 00:00:00', 1, true],
            'same day in November' => ['2026-11-05 12:00:00', 5, false],
            'December of the year before' => ['2025-12-24 12:00:00', 1, false],
            'after Christmas' => ['2026-12-31 12:00:00', 24, true],
            'the following year' => ['2027-03-01 12:00:00', 24, true],
        ];
    }

    #[DataProvider('doorTimes')]
    public function test_door_opens_at_midnight_in_the_calendar_timezone(string $now, int $day, bool $open): void
    {
        $this->fillDoor($this->calendar(), $day);
        $this->at($now);
        $status = $open ? 200 : 403;

        foreach (['', '/image', '/audio'] as $path) {
            $this->get("https://familie.advent.test/door/{$day}{$path}")->assertStatus($status);
        }
    }

    public function test_page_does_not_leak_locked_doors(): void
    {
        $calendar = $this->calendar();
        $this->fillDoor($calendar, 5);
        $this->fillDoor($calendar, 6);
        $this->at('2026-12-05 08:00');

        $response = $this->get('https://familie.advent.test/')->assertOk();
        $response->assertSee('data-url="/door/5"', false);
        $response->assertDontSee('/door/6', false)->assertDontSee('Geheimnis');
    }

    public function test_public_calendar_sets_no_cookies_and_is_not_indexed(): void
    {
        $this->calendar();
        $response = $this->get('https://familie.advent.test/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_door_text_is_sanitised(): void
    {
        $this->fillDoor($this->calendar(), 1);
        $this->at('2026-12-01 08:00');
        $this->get('https://familie.advent.test/door/1')->assertSee('<p>Text</p>', false)->assertDontSee('<script', false);
    }

    public function test_unknown_unpublished_and_reserved_subdomains_are_not_found(): void
    {
        $this->calendar(['published' => false]);
        $this->calendar(['subdomain' => 'admin']);

        foreach (['familie', 'admin', 'unbekannt'] as $subdomain) {
            $this->get("https://{$subdomain}.advent.test/")->assertNotFound();
        }
    }

    public function test_highest_published_year_is_shown(): void
    {
        $this->calendar(['title' => 'Alt', 'year' => 2025]);
        $this->calendar(['title' => 'Aktuell', 'year' => 2026]);
        $this->calendar(['title' => 'Entwurf', 'year' => 2027, 'published' => false]);
        $this->get('https://familie.advent.test/')->assertSee('Aktuell');
    }

    public function test_invalid_days_are_not_found(): void
    {
        $this->calendar();
        $this->at('2026-12-31 08:00');
        $this->get('https://familie.advent.test/door/25')->assertNotFound();
        $this->get('https://familie.advent.test/door/0')->assertNotFound();
    }

    public function test_every_theme_renders_with_safe_colours(): void
    {
        foreach (CalendarTheme::cases() as $theme) {
            $this->calendar(['subdomain' => $theme->value, 'theme' => $theme, 'settings' => ['accent' => 'red;} body{display:none']]);
            $this->get("https://{$theme->value}.advent.test/")->assertOk()
                ->assertSee('--accent: '.$theme->defaults()['accent'], false)
                ->assertDontSee('display:none', false);
        }
    }

    public function test_preview_is_for_admins_only_and_simulates_the_date(): void
    {
        $calendar = $this->calendar(['published' => false]);
        $this->fillDoor($calendar, 10);
        $this->at('2026-07-01 08:00');
        $url = "https://advent.test/preview/{$calendar->id}";

        $this->get($url)->assertRedirect('https://advent.test/login');
        $this->actingAs(User::factory()->create())->get("{$url}/door/10?date=2026-12-24")->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get("{$url}?date=2026-12-10")->assertOk();
        $this->get("{$url}/door/10?date=2026-12-10")->assertOk()->assertSee('Geheimnis 10');
        $this->get("{$url}/door/10?date=2026-12-09")->assertForbidden();
    }

    public function test_duplicate_copies_content_unpublished(): void
    {
        $calendar = $this->calendar();
        $this->fillDoor($calendar, 3);
        $copy = $calendar->duplicate('familie', 2027);

        $this->assertFalse($copy->published);
        $this->assertSame(24, $copy->doors()->count());
        $this->assertSame($calendar->doors()->where('day', 3)->value('audio_path'), $copy->doors()->where('day', 3)->value('audio_path'));
        $this->assertSame(3, $copy->doors()->where('day', 3)->value('duration_seconds'));
        Storage::disk('local')->assertExists($copy->doors()->where('day', 3)->value('audio_path'));
    }
}

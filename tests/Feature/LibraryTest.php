<?php

namespace Tests\Feature;

use App\Models\Audiobook;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private Audiobook $book;

    private Chapter $chapter;

    private User $listener;

    protected function setUp(): void
    {
        parent::setUp();

        $this->book = Audiobook::factory()->create(['title' => 'Schneesturm', 'slug' => 'schneesturm', 'cover_path' => 'covers/x.jpg']);
        $this->chapter = Chapter::factory()->for($this->book)->create(['audio_path' => $this->storeAudio()]);
        $this->listener = User::factory()->create();
        $this->book->users()->attach($this->listener);
    }

    /** @return list<string> */
    private function protectedUrls(): array
    {
        return array_map(fn (string $path): string => "https://advent.test{$path}", [
            '/books/schneesturm', '/books/schneesturm/cover', '/books/schneesturm/position', "/chapters/{$this->chapter->id}/audio",
        ]);
    }

    private function assertDenied(User $user): void
    {
        $this->actingAs($user)->get('https://advent.test/')->assertOk()->assertDontSee('Schneesturm');

        foreach ($this->protectedUrls() as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->postJson('https://advent.test/books/schneesturm/position', ['chapter_id' => $this->chapter->id, 'seconds' => 1])->assertForbidden();
    }

    public function test_guests_must_log_in(): void
    {
        foreach (['https://advent.test/', ...$this->protectedUrls()] as $url) {
            $this->get($url)->assertRedirect('https://advent.test/login');
        }
    }

    public function test_listener_sees_and_plays_assigned_book(): void
    {
        $this->actingAs($this->listener)->get('https://advent.test/')->assertSee('Schneesturm');
        $this->get('https://advent.test/books/schneesturm')->assertOk()->assertSee('Schneesturm');
        $this->get("https://advent.test/chapters/{$this->chapter->id}/audio")->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    }

    public function test_unassigned_user_is_denied(): void
    {
        $this->assertDenied(User::factory()->create());
    }

    public function test_revoked_access_takes_effect_immediately(): void
    {
        $this->book->users()->detach($this->listener);
        $this->assertDenied($this->listener);
    }

    public function test_unpublished_book_is_hidden_from_listeners_but_not_admins(): void
    {
        $this->book->update(['published' => false]);
        $this->assertDenied($this->listener);
        $this->actingAs(User::factory()->admin()->create())->get('https://advent.test/books/schneesturm')->assertOk();
    }

    public function test_audio_supports_ranges(): void
    {
        $url = "https://advent.test/chapters/{$this->chapter->id}/audio";
        $bytes = file_get_contents(base_path('tests/Fixtures/tone.mp3'));
        $size = strlen($bytes);
        $this->actingAs($this->listener);

        $this->get($url)->assertOk()->assertHeader('Accept-Ranges', 'bytes')->assertHeader('Content-Length', (string) $size);

        // Safari probes with exactly this range before it plays anything.
        $this->get($url, ['Range' => 'bytes=0-1'])->assertStatus(206)->assertHeader('Content-Range', "bytes 0-1/{$size}");

        $partial = $this->get($url, ['Range' => 'bytes=100-199'])->assertStatus(206)->assertHeader('Content-Length', '100');
        $this->assertSame(substr($bytes, 100, 100), $partial->streamedContent());

        $this->get($url, ['Range' => "bytes={$size}-"])->assertStatus(416);
    }

    public function test_client_cannot_trigger_sendfile_header(): void
    {
        $this->actingAs($this->listener)
            ->get("https://advent.test/chapters/{$this->chapter->id}/audio", ['X-Sendfile-Type' => 'X-Sendfile'])
            ->assertOk()->assertHeaderMissing('X-Sendfile');
    }

    public function test_position_is_saved_per_user_and_last_write_wins(): void
    {
        $url = 'https://advent.test/books/schneesturm/position';
        $this->actingAs($this->listener);

        $this->getJson($url)->assertExactJson(['position' => null]);
        $this->postJson($url, ['chapter_id' => $this->chapter->id, 'seconds' => 10])->assertNoContent();
        $this->postJson($url, ['chapter_id' => $this->chapter->id, 'seconds' => 42])->assertNoContent();
        $this->getJson($url)->assertExactJson(['position' => ['chapter_id' => $this->chapter->id, 'seconds' => 42, 'completed' => false]]);

        $this->postJson($url, ['chapter_id' => $this->chapter->id, 'seconds' => 3, 'completed' => '1'])->assertNoContent();
        $this->getJson($url)->assertJsonPath('position.completed', true);
        $this->assertDatabaseCount('playback_positions', 1);
    }

    public function test_position_rejects_chapters_of_other_books(): void
    {
        $this->actingAs($this->listener)
            ->postJson('https://advent.test/books/schneesturm/position', ['chapter_id' => Chapter::factory()->create()->id, 'seconds' => 1])
            ->assertUnprocessable();
    }

    public function test_continue_listening_ignores_finished_books(): void
    {
        $position = $this->listener->playbackPositions()->create(['audiobook_id' => $this->book->id, 'chapter_id' => $this->chapter->id, 'position_seconds' => 5]);
        $this->actingAs($this->listener)->get('https://advent.test/')->assertSee('Weiterhören');
        $position->update(['completed_at' => now()]);
        $this->get('https://advent.test/')->assertDontSee('Weiterhören');
    }

    public function test_manifest_is_public(): void
    {
        $this->get('https://advent.test/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');
    }
}

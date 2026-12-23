<?php

namespace Tests\Feature;

use App\Jobs\PruneOrphanedFiles;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use RefreshDatabase;

    private function sendChunk(string $id, int $index, array $parts, string $name = 'Kapitel 1.mp3'): TestResponse
    {
        return $this->post('https://advent.test/admin-audio/chunks', [
            'upload_id' => $id, 'index' => $index, 'total' => count($parts), 'name' => $name,
            'chunk' => UploadedFile::fake()->createWithContent('chunk', $parts[$index]),
        ], ['Accept' => 'application/json']);
    }

    private function parts(string $file = 'tone.mp3'): array
    {
        return str_split(file_get_contents(base_path("tests/Fixtures/{$file}")), 5000);
    }

    public function test_chunks_are_assembled_in_order_even_with_retries(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $parts = $this->parts();
        $id = (string) Str::uuid();
        $last = count($parts) - 1;

        // Out of order, and the first chunk sent twice.
        foreach ([0, 0, ...range(2, $last)] as $i) {
            $this->sendChunk($id, $i, $parts)->assertOk()->assertExactJson(['file' => null]);
        }

        $file = $this->sendChunk($id, 1, $parts)->assertOk()->json('file');
        $this->assertSame('Kapitel 1', $file['name']);
        $this->assertSame(3, $file['duration']);
        $this->assertSame(implode('', $parts), Storage::disk('local')->get($file['path']));
        $this->assertSame([], Storage::disk('local')->allFiles('chunks'));

        // The answer got lost and the browser repeats the last chunk: same file, no duplicate.
        $this->sendChunk($id, 1, $parts)->assertOk()->assertJsonPath('file.path', $file['path']);
        $this->assertCount(1, Storage::disk('local')->files('audio'));

        $this->get('https://advent.test/admin-audio?path='.$file['path'])->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    }

    public function test_m4a_is_supported(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $path = $this->sendChunk((string) Str::uuid(), 0, [implode('', $this->parts('tone.m4a'))], 'a.M4A')->assertOk()->json('file.path');
        $chapter = Chapter::factory()->create(['audio_path' => $path]);
        $this->assertSame('audio/mp4', $chapter->audio_mime);
        $this->assertSame(2, $chapter->duration_seconds);
    }

    public function test_ogg_vorbis_is_supported(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['a.ogg', 'b.OGA'] as $name) {
            $path = $this->sendChunk((string) Str::uuid(), 0, [implode('', $this->parts('tone.ogg'))], $name)->assertOk()->json('file.path');
            $chapter = Chapter::factory()->create(['audio_path' => $path]);
            $this->assertSame(['audio/ogg', 3], [$chapter->audio_mime, $chapter->duration_seconds]);
            $this->get("https://advent.test/chapters/{$chapter->id}/audio", ['Range' => 'bytes=0-1'])
                ->assertStatus(206)->assertHeader('Content-Type', 'audio/ogg');
        }
    }

    public function test_other_codecs_in_ogg_and_mismatched_extensions_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->sendChunk((string) Str::uuid(), 0, [implode('', $this->parts('tone-opus.ogg'))], 'a.ogg')->assertUnprocessable();
        $this->sendChunk((string) Str::uuid(), 0, [implode('', $this->parts('tone.mp3'))], 'a.ogg')->assertUnprocessable();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_non_audio_is_rejected_and_removed(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->sendChunk((string) Str::uuid(), 0, ['<?php echo 1;'], 'x.php')->assertUnprocessable();
        $this->sendChunk((string) Str::uuid(), 0, ['<?php echo 1;'], 'x.mp3')->assertUnprocessable();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_admins_can_upload_or_listen(): void
    {
        $path = $this->storeAudio();
        $this->sendChunk((string) Str::uuid(), 0, $this->parts())->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->sendChunk((string) Str::uuid(), 0, $this->parts())->assertForbidden();
        $this->get("https://advent.test/admin-audio?path={$path}")->assertForbidden();
    }

    public function test_admin_listen_route_cannot_read_other_files(): void
    {
        Storage::disk('local')->put('secret.txt', 'x');
        $this->actingAs(User::factory()->admin()->create());
        $this->get('https://advent.test/admin-audio?path=secret.txt')->assertNotFound();
        $this->get('https://advent.test/admin-audio?path=audio/../secret.txt')->assertNotFound();
    }

    public function test_prune_removes_only_old_unused_files(): void
    {
        $used = $this->storeAudio();
        $orphan = $this->storeAudio();
        $fresh = $this->storeAudio();
        Chapter::factory()->create(['audio_path' => $used]);
        Storage::disk('local')->put('chunks/1/x/0', 'x');

        foreach ([$used, $orphan, 'chunks/1/x/0'] as $path) {
            touch(Storage::disk('local')->path($path), now()->subDays(2)->getTimestamp());
        }

        (new PruneOrphanedFiles)->handle();

        Storage::disk('local')->assertExists([$used, $fresh])->assertMissing([$orphan, 'chunks/1/x/0']);
    }
}

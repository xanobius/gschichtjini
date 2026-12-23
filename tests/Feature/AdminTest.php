<?php

namespace Tests\Feature;

use App\Enums\CalendarTheme;
use App\Filament\Resources\Audiobooks\Pages\CreateAudiobook;
use App\Filament\Resources\Audiobooks\Pages\EditAudiobook;
use App\Filament\Resources\Audiobooks\RelationManagers\ChaptersRelationManager;
use App\Filament\Resources\Calendars\Pages\CreateCalendar;
use App\Filament\Resources\Calendars\Pages\EditCalendar;
use App\Filament\Resources\Calendars\Pages\ListCalendars;
use App\Filament\Resources\Calendars\RelationManagers\DoorsRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Jobs\PruneOrphanedFiles;
use App\Models\Audiobook;
use App\Models\Calendar;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_panel_is_for_admins_only(): void
    {
        $book = Audiobook::factory()->create();
        $calendar = Calendar::factory()->create();
        $urls = ['/admin', '/admin/calendars', '/admin/calendars/create', "/admin/calendars/{$calendar->id}/edit",
            '/admin/audiobooks', '/admin/audiobooks/create', "/admin/audiobooks/{$book->id}/edit", '/admin/users', '/admin/users/create', "/admin/users/{$this->admin->id}/edit"];

        foreach ($urls as $url) {
            $this->get("https://advent.test{$url}")->assertOk();
        }

        $this->actingAs(User::factory()->create());

        foreach ($urls as $url) {
            $this->get("https://advent.test{$url}")->assertForbidden();
        }
    }

    public function test_create_calendar_with_theme_defaults(): void
    {
        Livewire::test(CreateCalendar::class)
            ->fillForm(['title' => 'Familie', 'subdomain' => 'familie', 'year' => 2026])
            ->set('data.theme', CalendarTheme::WinterNight->value)
            ->call('create')
            ->assertHasNoFormErrors();

        $calendar = Calendar::sole();
        $this->assertSame(CalendarTheme::WinterNight, $calendar->theme);
        $this->assertSame('#0c1a3a', $calendar->color('background'));
        $this->assertSame('glass', $calendar->setting('door_style'));
    }

    public function test_subdomain_rules(): void
    {
        $existing = Calendar::factory()->create(['subdomain' => 'familie', 'year' => 2026]);

        foreach (['www', 'Familie', '-x', 'a.b', 'familie'] as $subdomain) {
            Livewire::test(CreateCalendar::class)
                ->fillForm(['title' => 'X', 'subdomain' => $subdomain, 'year' => 2026])
                ->call('create')
                ->assertHasFormErrors(['subdomain']);
        }

        Livewire::test(CreateCalendar::class)
            ->fillForm(['title' => 'X', 'subdomain' => 'familie', 'year' => 2027])
            ->call('create')->assertHasNoFormErrors();

        Livewire::test(EditCalendar::class, ['record' => $existing->id])->fillForm(['title' => 'Y'])->call('save')->assertHasNoFormErrors();
    }

    public function test_duplicate_action_validates_and_copies(): void
    {
        $calendar = Calendar::factory()->create(['subdomain' => 'familie', 'year' => 2026]);

        Livewire::test(ListCalendars::class)
            ->callAction(TestAction::make('duplicate')->table($calendar), ['subdomain' => 'familie', 'year' => 2026])
            ->assertHasFormErrors(['subdomain']);

        Livewire::test(ListCalendars::class)
            ->callAction(TestAction::make('duplicate')->table($calendar), ['subdomain' => 'familie', 'year' => 2027])
            ->assertHasNoFormErrors();

        $this->assertSame(2, Calendar::count());
    }

    public function test_edit_door(): void
    {
        $calendar = Calendar::factory()->create();
        $door = $calendar->doors()->first();
        $path = $this->storeAudio();
        $manager = fn () => Livewire::test(DoorsRelationManager::class, ['ownerRecord' => $calendar, 'pageClass' => EditCalendar::class]);

        $manager()->assertCanSeeTableRecords($calendar->doors)
            ->callAction(TestAction::make('edit')->table($door), ['title' => 'Eins', 'audio_path' => $path])
            ->assertHasNoFormErrors();
        $this->assertSame([$path, 'audio/mpeg', 3], [$door->fresh()->audio_path, $door->fresh()->audio_mime, $door->fresh()->duration_seconds]);

        $manager()->callAction(TestAction::make('edit')->table($door), ['audio_path' => '../.env'])->assertHasFormErrors(['audio_path']);
    }

    private function bookWithChapters(int $count): Audiobook
    {
        $book = Audiobook::factory()->create();

        foreach (range(1, $count) as $i) {
            $book->chapters()->create(['title' => "Kapitel {$i}", 'sort' => $i, 'audio_path' => $this->storeAudio()]);
        }

        return $book;
    }

    private function doorsOf(Calendar $calendar): Testable
    {
        return Livewire::test(DoorsRelationManager::class, ['ownerRecord' => $calendar, 'pageClass' => EditCalendar::class]);
    }

    public function test_door_can_use_a_chapter_and_survives_deleting_the_book(): void
    {
        $calendar = Calendar::factory()->create();
        [$door, $second] = $calendar->doors()->limit(2)->get();
        $book = $this->bookWithChapters(2);
        [$one, $two] = $book->chapters;

        $this->doorsOf($calendar)
            ->mountAction(TestAction::make('edit')->table($door))
            ->set('mountedActions.0.data.source_book', $book->id)
            ->set('mountedActions.0.data.source_chapter', $one->id)
            ->assertSet('mountedActions.0.data.title', 'Kapitel 1')
            ->set('mountedActions.0.data.source_chapter', $two->id)
            ->callMountedAction()->assertHasNoFormErrors();

        $door->refresh();
        $this->assertSame(['Kapitel 2', $two->audio_path, 3], [$door->title, $door->audio_path, $door->duration_seconds]);

        // Reopening shows the chapter, and the next door suggests the same book.
        $this->doorsOf($calendar)->mountAction(TestAction::make('edit')->table($door))
            ->assertSet('mountedActions.0.data.source_chapter', $two->id)
            ->set('mountedActions.0.data.audio_path', null)
            ->assertSet('mountedActions.0.data.source_chapter', null);
        $this->doorsOf($calendar)->mountAction(TestAction::make('edit')->table($second))
            ->assertSet('mountedActions.0.data.source_book', $book->id);

        $book->delete();
        touch(Storage::disk('local')->path($door->audio_path), now()->subDays(2)->getTimestamp());
        (new PruneOrphanedFiles)->handle();
        Storage::disk('local')->assertExists($door->audio_path);
    }

    public function test_choosing_a_chapter_keeps_a_custom_title(): void
    {
        $calendar = Calendar::factory()->create();
        $door = $calendar->doors()->first();
        $door->update(['title' => 'Mein Titel']);
        $book = $this->bookWithChapters(1);

        $this->doorsOf($calendar)
            ->mountAction(TestAction::make('edit')->table($door))
            ->set('mountedActions.0.data.source_book', $book->id)
            ->set('mountedActions.0.data.source_chapter', $book->chapters->first()->id)
            ->callMountedAction()->assertHasNoFormErrors();

        $this->assertSame('Mein Titel', $door->fresh()->title);
        $this->assertNotNull($door->fresh()->audio_path);
    }

    public function test_fill_empty_calendar_from_book(): void
    {
        $calendar = Calendar::factory()->create();
        // An emptied text editor does not count as content.
        $calendar->doors()->first()->update(['text' => '<p></p>']);
        $book = $this->bookWithChapters(26);
        $fill = TestAction::make('fillFromBook')->table();

        $this->doorsOf($calendar)->assertActionVisible($fill)
            ->callAction($fill, ['audiobook_id' => $book->id])->assertHasNoFormErrors()
            ->assertNotified('24 von 24 Türchen gefüllt')
            ->assertActionHidden($fill);

        $this->assertSame(
            $book->chapters()->limit(24)->get(['title', 'audio_path'])->toArray(),
            $calendar->doors()->get(['title', 'audio_path'])->toArray(),
        );
    }

    public function test_fill_with_a_short_book_and_never_overwrites(): void
    {
        $calendar = Calendar::factory()->create();
        $this->assertSame(3, $calendar->fillFromAudiobook($this->bookWithChapters(3)));
        $this->assertSame(3, $calendar->doors()->whereNotNull('audio_path')->count());

        $before = $calendar->doors()->pluck('audio_path');
        $this->assertSame(0, $calendar->fillFromAudiobook($this->bookWithChapters(5)));
        $this->assertEquals($before, $calendar->doors()->pluck('audio_path'));
    }

    public function test_create_audiobook_with_access(): void
    {
        $listener = User::factory()->create();

        Livewire::test(CreateAudiobook::class)
            ->fillForm(['title' => 'Über den Fluss', 'users' => [$listener->id], 'published' => true])
            ->assertSchemaStateSet(['slug' => 'ueber-den-fluss'])
            ->call('create')->assertHasNoFormErrors()
            ->assertRedirect('https://advent.test/admin/audiobooks/'.Audiobook::sole()->id.'/edit');

        $this->assertTrue($listener->can('view', Audiobook::sole()));
    }

    public function test_bulk_upload_creates_chapters_in_natural_order(): void
    {
        $book = Audiobook::factory()->create();
        $book->chapters()->create(['title' => 'Prolog', 'audio_path' => $this->storeAudio()]);
        $files = array_map(fn (string $name): array => ['path' => $this->storeAudio(), 'name' => $name], ['Kapitel 10', 'Kapitel_2', 'Kapitel 1']);
        $manager = Livewire::test(ChaptersRelationManager::class, ['ownerRecord' => $book, 'pageClass' => EditAudiobook::class]);

        $manager->callAction(TestAction::make('bulkUpload')->table(), ['files' => $files])->assertHasNoFormErrors();
        $this->assertSame(['Prolog', 'Kapitel 1', 'Kapitel 2', 'Kapitel 10'], $book->chapters()->pluck('title')->all());

        $manager->callAction(TestAction::make('bulkUpload')->table(), ['files' => [['path' => 'audio/evil.mp3', 'name' => 'x']]])->assertHasFormErrors(['files']);
    }

    public function test_creating_a_user_sends_an_invitation(): void
    {
        Notification::fake();
        $book = Audiobook::factory()->create();

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Neu', 'email' => 'Neu@Example.com', 'audiobooks' => [$book->id]])
            ->call('create')->assertHasNoFormErrors();

        $user = User::where('email', 'neu@example.com')->sole();
        $this->assertNotNull($user->invited_at);
        $this->assertTrue($user->can('view', $book));
        Notification::assertSentTo($user, InvitationNotification::class);

        Livewire::test(CreateUser::class)->fillForm(['name' => 'Neu', 'email' => 'NEU@example.com'])->call('create')->assertHasFormErrors(['email']);
    }

    public function test_mail_failure_keeps_the_user_and_is_reported(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        Livewire::test(CreateUser::class)->fillForm(['name' => 'Neu', 'email' => 'neu@example.com'])->call('create')
            ->assertHasNoFormErrors()->assertNotified(__('admin.invite_failed'));

        $this->assertNull(User::where('email', 'neu@example.com')->sole()->invited_at);
    }

    public function test_admins_cannot_demote_themselves(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->id])->assertFormFieldIsDisabled('is_admin')
            ->set('data.is_admin', false)->call('save');
        $this->assertTrue($this->admin->fresh()->is_admin);
    }
}

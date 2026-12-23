<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function invitedUser(string &$token): User
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'Neu@Example.com']);
        $user->sendInvitation();
        Notification::assertSentTo($user, InvitationNotification::class, function (InvitationNotification $n) use (&$token): bool {
            $token = $n->token;

            return true;
        });

        return $user;
    }

    private function accept(string $token): TestResponse
    {
        return $this->post('https://advent.test/invitation', [
            'token' => $token, 'email' => 'neu@example.com', 'password' => 'sehr-geheim', 'password_confirmation' => 'sehr-geheim',
        ]);
    }

    public function test_login_and_logout(): void
    {
        User::factory()->create(['email' => 'Jemand@Example.com']);
        $this->get('https://advent.test/login')->assertOk();
        $this->post('https://advent.test/login', ['email' => 'JEMAND@example.com', 'password' => 'password'])->assertRedirect('https://advent.test');
        $this->assertAuthenticated();
        $this->post('https://advent.test/logout')->assertRedirect('https://advent.test/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('https://advent.test/login', ['email' => 'a@example.com', 'password' => 'falsch'])->assertSessionHasErrors('email');
        }

        $this->post('https://advent.test/login', ['email' => 'a@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invitation_sets_password_and_logs_in_once(): void
    {
        $token = '';
        $user = $this->invitedUser($token);
        $this->assertFalse($user->hasAcceptedInvitation());

        $this->travel(6)->days();
        $this->get("https://advent.test/invitation/{$token}?email=neu@example.com")->assertOk()->assertSee('Willkommen');
        $this->accept($token)->assertRedirect('https://advent.test');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasAcceptedInvitation());
        $this->assertTrue(Hash::check('sehr-geheim', $user->fresh()->password));

        $this->post('https://advent.test/logout');
        $this->accept($token)->assertSessionHasErrors('email');
    }

    public function test_invitation_expires_after_seven_days(): void
    {
        $token = '';
        $this->invitedUser($token);
        $this->travel(8)->days();
        $this->accept($token)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_reset_does_not_reveal_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@example.com']);
        $known = $this->post('https://advent.test/forgot-password', ['email' => 'a@example.com'])->getSession()->get('status');
        $unknown = $this->post('https://advent.test/forgot-password', ['email' => 'b@example.com'])->getSession()->get('status');

        $this->assertSame($known, $unknown);
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_invitation_mail_renders_with_working_link(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);
        $html = (string) (new InvitationNotification('abc'))->toMail($user)->render();
        $this->assertStringContainsString('https://advent.test/invitation/abc?email=a%40example.com', $html);
        $this->assertStringContainsString('7 Tage', $html);
    }
}

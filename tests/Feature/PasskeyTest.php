<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Passkey;
use Tests\TestCase;

/** Access rules around passkeys. The cryptographic part is covered by laravel/passkeys itself. */
class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://advent.test';

    private function passkeyFor(User $user): Passkey
    {
        $passkey = new Passkey;
        $passkey->forceFill(['user_id' => $user->id, 'name' => 'Mein Telefon', 'credential_id' => 'abc'.$user->id, 'credential' => []])->save();

        return $passkey;
    }

    private function login(User $user): void
    {
        $this->post(self::URL.'/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    }

    public function test_login_page_offers_passkeys_for_the_main_domain(): void
    {
        $this->get(self::URL.'/login')->assertSee('Mit Passkey anmelden');
        $this->get(self::URL.'/admin/login')->assertSee('Mit Passkey anmelden');
        $this->getJson(self::URL.'/passkeys/login/options')->assertOk()
            ->assertJsonPath('options.rpId', 'advent.test')
            ->assertJsonPath('options.userVerification', 'required');
        $this->getJson('https://familie.advent.test/passkeys/login/options')->assertNotFound();
    }

    public function test_guests_cannot_manage_passkeys(): void
    {
        $this->get(self::URL.'/account')->assertRedirect(self::URL.'/login');
        $this->getJson(self::URL.'/user/passkeys/options')->assertUnauthorized();
    }

    public function test_fresh_login_counts_as_confirmation(): void
    {
        $this->login(User::factory()->create());
        $this->get(self::URL.'/account')->assertOk()->assertSee('Passkey hinzufügen');
        $this->getJson(self::URL.'/user/passkeys/options')->assertOk()->assertJsonPath('options.rp.id', 'advent.test');
    }

    public function test_confirmation_is_required_again_later(): void
    {
        $user = User::factory()->create();
        $this->login($user);
        $this->travel(4)->hours();

        $this->getJson(self::URL.'/user/passkeys/options')->assertStatus(423);
        $this->get(self::URL.'/account')->assertRedirect(self::URL.'/confirm-password');
        $this->get(self::URL.'/confirm-password')->assertOk()->assertDontSee('Mit Passkey bestätigen');
        $this->post(self::URL.'/confirm-password', ['password' => 'falsch'])->assertSessionHasErrors('password');
        $this->get(self::URL.'/account')->assertRedirect(self::URL.'/confirm-password');
        $this->post(self::URL.'/confirm-password', ['password' => 'password'])->assertRedirect(self::URL.'/account');
        $this->get(self::URL.'/account')->assertOk();
    }

    public function test_remember_cookie_alone_is_no_confirmation(): void
    {
        $user = User::factory()->create();
        $cookie = Auth::guard('web')->getRecallerName();
        $value = implode('|', [$user->id, $user->getRememberToken(), Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword())]);

        $this->withCookie($cookie, $value)->get(self::URL.'/')->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->get(self::URL.'/account')->assertRedirect(self::URL.'/confirm-password');
    }

    public function test_users_only_see_and_delete_their_own_passkeys(): void
    {
        $user = User::factory()->create();
        $own = $this->passkeyFor($user);
        $foreign = $this->passkeyFor(User::factory()->create());
        $this->login($user);

        $this->get(self::URL.'/account')->assertSee(self::URL."/user/passkeys/{$own->id}", false)
            ->assertDontSee(self::URL."/user/passkeys/{$foreign->id}", false);
        $this->delete(self::URL."/user/passkeys/{$foreign->id}")->assertForbidden();
        $this->delete(self::URL."/user/passkeys/{$own->id}")->assertRedirect();
        $this->assertSame([$foreign->id], Passkey::pluck('id')->all());
    }

    public function test_deleting_a_user_deletes_their_passkeys(): void
    {
        $user = User::factory()->create();
        $this->passkeyFor($user);
        $user->delete();
        $this->assertSame(0, Passkey::count());
    }

    public function test_forged_login_is_rejected(): void
    {
        $this->getJson(self::URL.'/passkeys/login/options');
        $this->postJson(self::URL.'/passkeys/login', ['credential' => ['id' => 'x', 'rawId' => 'x', 'type' => 'public-key', 'response' => ['a' => 'b']]])
            ->assertUnprocessable();
        $this->assertGuest();
    }
}

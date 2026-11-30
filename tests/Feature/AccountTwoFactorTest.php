<?php

namespace Tests\Feature;

use App\Mail\SendOTP;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccountTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_list_excludes_drivers(): void
    {
        $user = User::factory()->create(['group' => 'admins']);
        User::factory()->create(['group' => 'drivers']);

        $this->actingAs($user, 'sanctum')->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', $user->id);
    }

    public function test_enabled_login_requires_a_single_use_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('requires_2fa', true)
            ->assertJsonMissingPath('token');
        Mail::assertSent(SendOTP::class, 1);

        $challenge = ['email' => $user->email, 'otp' => $user->fresh()->two_factor_code];
        $this->postJson('/api/verify-otp', $challenge)
            ->assertOk()
            ->assertJsonStructure(['token'])
            ->assertJsonMissingPath('user.two_factor_code');

        $this->postJson('/api/verify-otp', $challenge)->assertUnauthorized();
    }

    public function test_admin_user_update_persists_an_explicit_false_two_factor_setting(): void
    {
        $admin = User::factory()->create(['group' => 'admins']);
        $user = User::factory()->create([
            'two_factor_code' => '123456',
            'two_factor_expires_at' => now()->addMinutes(10),
        ]);
        $payload = $user->refresh()->only(['email', 'name', 'group', 'status']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/users/{$user->id}", $payload + ['two_factor_enabled' => false])
            ->assertOk();

        $user->refresh();
        $this->assertFalse($user->two_factor_enabled);
        $this->assertNull($user->two_factor_code);
        $this->assertNull($user->two_factor_expires_at);

        $this->putJson("/api/users/{$user->id}", $payload)->assertOk();
        $this->assertFalse($user->fresh()->two_factor_enabled);
    }

    public function test_account_can_disable_two_factor_and_sign_in_without_an_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'two_factor_code' => '123456',
            'two_factor_expires_at' => now()->addMinutes(10),
        ]);

        $this->patchJson('/api/account/two-factor', ['two_factor_enabled' => false])
            ->assertUnauthorized();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->patchJson('/api/account/two-factor', ['two_factor_enabled' => false])
            ->assertOk()
            ->assertJsonPath('two_factor_enabled', false);
        $this->assertNull($user->fresh()->two_factor_code);

        $this->postJson('/api/verify-otp', ['email' => $user->email, 'otp' => '123456'])
            ->assertUnauthorized();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('requires_2fa', false)
            ->assertJsonStructure(['token', 'user']);
        Mail::assertNothingSent();
    }
}

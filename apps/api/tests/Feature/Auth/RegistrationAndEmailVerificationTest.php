<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

final class RegistrationAndEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 初回登録では未認証 user を作成し、session にログインし、email verification notification を送信する仕様を確認する。
     */
    public function test_user_can_register_and_receives_email_verification_notification(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Example User',
            'email' => 'member@example.com',
            'password' => 'correct-password',
            'password_confirmation' => 'correct-password',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Registration successful. Please verify your email address.')
            ->assertJsonPath('data.user.name', 'Example User')
            ->assertJsonPath('data.user.email', 'member@example.com')
            ->assertJsonMissingPath('data.user.id')
            ->assertJsonStructure([
                'data' => [
                    'user' => [
                        'user_uuid',
                    ],
                ],
            ]);

        $user = User::query()->where('email', 'member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('correct-password', $user->password));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * 登録済み email では user を作成せず validation error を返す仕様を確認する。
     */
    public function test_user_cannot_register_with_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $this->postJson('/api/register', [
            'name' => 'Example User',
            'email' => 'member@example.com',
            'password' => 'correct-password',
            'password_confirmation' => 'correct-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    /**
     * password confirmation が一致しない場合、user を作成せず validation error を返す仕様を確認する。
     */
    public function test_register_requires_password_confirmation(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Example User',
            'email' => 'member@example.com',
            'password' => 'correct-password',
            'password_confirmation' => 'different-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    /**
     * signed verification URL にアクセスすると email_verified_at を設定する仕様を確認する。
     */
    public function test_authenticated_user_can_verify_email_with_signed_url(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'member@example.com',
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ],
        );

        $this->actingAs($user)
            ->getJson($verificationUrl)
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('message', 'Email verified.');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    /**
     * hash が一致しない verification URL は email を認証せず 403 を返す仕様を確認する。
     */
    public function test_user_cannot_verify_email_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'member@example.com',
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1('other@example.com'),
            ],
        );

        $this->actingAs($user)
            ->getJson($verificationUrl)
            ->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    /**
     * 未認証 user は email verification notification を再送できる仕様を確認する。
     */
    public function test_unverified_user_can_resend_email_verification_notification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->postJson('/api/email/verification-notification')
            ->assertAccepted()
            ->assertJsonPath('data', [])
            ->assertJsonPath('message', 'Verification link sent.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * 認証済み user が再送 endpoint を呼んだ場合、notification を送らず 204 を返す仕様を確認する。
     */
    public function test_verified_user_does_not_receive_duplicate_verification_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/email/verification-notification')
            ->assertNoContent();

        Notification::assertNothingSent();
    }
}

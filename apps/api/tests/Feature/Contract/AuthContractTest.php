<?php

namespace Tests\Feature\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Spectator\Spectator;
use Tests\TestCase;

final class AuthContractTest extends TestCase
{
    use RefreshDatabase;

    /**
     * contract test のため OpenAPI document を生成し、Spectator に読み込ませる。
     */
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('l5-swagger:generate');
        Spectator::using('api-docs.json');
    }

    /**
     * register 成功時の response が OpenAPI contract と一致する仕様を確認する。
     */
    public function test_register_response_matches_openapi_contract(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Example User',
            'email' => 'member@example.com',
            'password' => 'correct-password',
            'password_confirmation' => 'correct-password',
        ])
            ->assertCreated()
            ->assertValidResponse(201);
    }

    /**
     * login 成功時の response が OpenAPI contract と一致する仕様を確認する。
     */
    public function test_login_response_matches_openapi_contract(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'member@example.com',
            'password' => 'correct-password',
        ])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * current user 取得時の response が OpenAPI contract と一致する仕様を確認する。
     */
    public function test_current_user_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * email verification 成功時の response が OpenAPI contract と一致する仕様を確認する。
     */
    public function test_email_verification_response_matches_openapi_contract(): void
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
            ->assertValidResponse(200);
    }

    /**
     * email verification notification 再送成功時の response が OpenAPI contract と一致する仕様を確認する。
     */
    public function test_email_verification_notification_response_matches_openapi_contract(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->postJson('/api/email/verification-notification')
            ->assertAccepted()
            ->assertValidResponse(202);
    }

    /**
     * logout 成功時の response が OpenAPI contract と一致する仕様を確認する。
     */
    public function test_logout_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/logout')
            ->assertNoContent()
            ->assertValidResponse(204);
    }
}

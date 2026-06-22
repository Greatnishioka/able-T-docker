<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class SessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 正しい credentials を送信した場合、session にログイン状態を保存し、認証済み user を JSON で返す仕様を確認する。
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'user_uuid' => '019a0367-43e2-73dd-bd68-9cb1d2efea70',
            'email' => 'member@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'member@example.com',
            'password' => 'correct-password',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('data.user.user_uuid', '019a0367-43e2-73dd-bd68-9cb1d2efea70')
            ->assertJsonPath('data.user.name', $user->name)
            ->assertJsonPath('data.user.email', 'member@example.com')
            ->assertJsonMissingPath('data.user.id')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonMissingPath('data.user.remember_token');

        $this->assertAuthenticatedAs($user);
    }

    /**
     * 誤った password を送信した場合、ログインさせず validation error として扱う仕様を確認する。
     */
    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    /**
     * email と password が空の場合、必須 validation error を返す仕様を確認する。
     */
    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/login', [
            'email' => '',
            'password' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertGuest();
    }

    /**
     * 認証済み user は session から自分の user 情報を取得できる仕様を確認する。
     */
    public function test_authenticated_user_can_fetch_current_user(): void
    {
        $user = User::factory()->create([
            'user_uuid' => '019a0367-43e2-73dd-bd68-9cb1d2efea70',
            'email' => 'member@example.com',
        ]);

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('message', 'Current user retrieved.')
            ->assertJsonPath('data.user.user_uuid', '019a0367-43e2-73dd-bd68-9cb1d2efea70')
            ->assertJsonPath('data.user.email', 'member@example.com')
            ->assertJsonMissingPath('data.user.id')
            ->assertJsonMissingPath('data.user.password');
    }

    /**
     * 未認証の場合、current user endpoint は user 情報を返さず 401 を返す仕様を確認する。
     */
    public function test_guest_cannot_fetch_current_user(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized();
    }

    /**
     * logout 後は session を破棄し、同じ client で current user endpoint にアクセスできない仕様を確認する。
     */
    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertGuest();

        $this->getJson('/api/user')
            ->assertUnauthorized();
    }
}

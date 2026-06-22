<?php

namespace Tests\Unit\Http\Responders\Auth;

use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Auth\UserResources;
use App\Http\Responders\Auth\UserResponder;
use Tests\TestCase;

final class UserResponderTest extends TestCase
{
    /**
     * success response は指定した HTTP status code と user payload を返す仕様を確認する。
     */
    public function test_success_response_uses_specified_http_status_code(): void
    {
        $responder = new UserResponder(new UserResources);
        $user = $this->makeAuthenticatedUserEntity();

        $response = $responder->success(HttpResponseCode::OK, 'OK.', $user);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            '{"message":"OK.","data":{"user":{"user_uuid":"019a0367-43e2-73dd-bd68-9cb1d2efea70","name":"Example User","email":"member@example.com"}}}',
            $response->getContent(),
        );
    }

    /**
     * error response は指定した HTTP status code を実際の response status に反映する仕様を確認する。
     */
    public function test_error_response_uses_specified_http_status_code(): void
    {
        $responder = new UserResponder(new UserResources);
        $user = $this->makeAuthenticatedUserEntity();

        $response = $responder->error(HttpResponseCode::UNAUTHORIZED, 'Unauthorized.', $user);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(
            '{"message":"Unauthorized.","data":{"user":{"user_uuid":"019a0367-43e2-73dd-bd68-9cb1d2efea70","name":"Example User","email":"member@example.com"}}}',
            $response->getContent(),
        );
    }

    /**
     * テスト用の認証済み user Entity を生成する。
     */
    private function makeAuthenticatedUserEntity(): AuthenticatedUserEntity
    {
        return new AuthenticatedUserEntity(
            id: new AuthenticatedUserId(1),
            userUuid: new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            name: 'Example User',
            email: new AuthenticatedUserEmail('member@example.com'),
        );
    }
}

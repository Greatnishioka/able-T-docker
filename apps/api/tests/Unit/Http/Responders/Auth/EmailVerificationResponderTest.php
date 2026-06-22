<?php

namespace Tests\Unit\Http\Responders\Auth;

use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\Auth\EmailVerificationResources;
use App\Http\Responders\Auth\EmailVerificationResponder;
use Tests\TestCase;

final class EmailVerificationResponderTest extends TestCase
{
    /**
     * success response は指定した HTTP status code と message を返す仕様を確認する。
     */
    public function test_success_response_uses_specified_http_status_code(): void
    {
        $responder = new EmailVerificationResponder(new EmailVerificationResources);

        $response = $responder->success(HttpResponseCode::ACCEPTED, 'Verification link sent.');

        $this->assertSame(202, $response->getStatusCode());
        $this->assertSame('{"message":"Verification link sent.","data":[]}', $response->getContent());
    }

    /**
     * NO_CONTENT の success response は body を返さない仕様を確認する。
     */
    public function test_success_response_can_return_no_content(): void
    {
        $responder = new EmailVerificationResponder(new EmailVerificationResources);

        $response = $responder->success(HttpResponseCode::NO_CONTENT, '');

        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('', $response->getContent());
    }

    /**
     * error response は指定した HTTP status code と message を返す仕様を確認する。
     */
    public function test_error_response_uses_specified_http_status_code(): void
    {
        $responder = new EmailVerificationResponder(new EmailVerificationResources);

        $response = $responder->error(HttpResponseCode::FORBIDDEN, 'Forbidden.');

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame('{"message":"Forbidden.","data":[]}', $response->getContent());
    }
}

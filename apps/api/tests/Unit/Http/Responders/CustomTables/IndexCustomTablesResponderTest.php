<?php

namespace Tests\Unit\Http\Responders\CustomTables;

use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\IndexCustomTablesResources;
use App\Http\Responders\CustomTables\IndexCustomTablesResponder;
use Tests\TestCase;

final class IndexCustomTablesResponderTest extends TestCase
{
    /**
     * 何をテストしているか: IndexCustomTablesResponder の success response が引数で受け取った HTTP status code を実際の response に反映することを確認する。
     * どの仕様をテストしているか: ARGENTS.md「Responder は受け取った `HttpResponseCode` を response body だけでなく実際の HTTP status code にも必ず反映してください」。Responder 内で status code をハードコードしている現状から、caller が status を制御できる API になった regression を検知する。
     */
    public function test_success_response_uses_specified_http_status_code(): void
    {
        $responder = new IndexCustomTablesResponder(new IndexCustomTablesResources);

        $response = $responder->success(HttpResponseCode::OK, 'Custom tables retrieved.', []);

        $this->assertSame(HttpResponseCode::OK->value, $response->getStatusCode());
        $this->assertSame(
            '{"message":"Custom tables retrieved.","data":{"custom_tables":[]}}',
            $response->getContent(),
        );
    }

    /**
     * 何をテストしているか: IndexCustomTablesResponder の error response が指定した HTTP status code と message を返すことを確認する。
     * どの仕様をテストしているか: ARGENTS.md「Responder は原則として最低限 success または error method を持たせ、通常は両方を実装してください」と HTTP status code 反映。CustomTables Responder が error method を持たない現状の regression を検知する。
     */
    public function test_error_response_uses_specified_http_status_code(): void
    {
        $responder = new IndexCustomTablesResponder(new IndexCustomTablesResources);

        $response = $responder->error(HttpResponseCode::INTERNAL_SERVER_ERROR, 'Failed to retrieve custom tables.');

        $this->assertSame(HttpResponseCode::INTERNAL_SERVER_ERROR->value, $response->getStatusCode());
        $this->assertStringContainsString('Failed to retrieve custom tables.', (string) $response->getContent());
    }
}

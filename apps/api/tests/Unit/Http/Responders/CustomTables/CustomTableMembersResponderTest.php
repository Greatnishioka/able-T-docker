<?php

namespace Tests\Unit\Http\Responders\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableMemberEntity;
use App\Domain\CustomTables\ValueObject\CustomTableMemberRole;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;
use App\Http\Enums\HttpResponseCode;
use App\Http\Resources\CustomTables\CustomTableMembersResources;
use App\Http\Responders\CustomTables\CustomTableMembersResponder;
use Tests\TestCase;

final class CustomTableMembersResponderTest extends TestCase
{
    /**
     * 何をテストしているか: list / member / empty response が指定した HTTP status code を実際の status に反映することを確認する。
     * どの仕様をテストしているか: Responder が HttpResponseCode を HTTP status code に反映する regression を検知する。
     */
    public function test_response_methods_reflect_specified_http_status_code(): void
    {
        $responder = new CustomTableMembersResponder(new CustomTableMembersResources);

        $this->assertSame(200, $responder->list(HttpResponseCode::OK, 'Retrieved.', [$this->makeMember()])->getStatusCode());
        $this->assertSame(200, $responder->member(HttpResponseCode::OK, 'Saved.', $this->makeMember())->getStatusCode());
        $this->assertSame(204, $responder->empty(HttpResponseCode::NO_CONTENT, 'Removed.')->getStatusCode());
    }

    /**
     * 何をテストしているか: error response が指定した HTTP status code を実際の status に反映することを確認する。
     * どの仕様をテストしているか: success 系だけでなく error 系でも HTTP status を反映する Responder 規約の regression を検知する。
     */
    public function test_error_response_uses_specified_http_status_code(): void
    {
        $responder = new CustomTableMembersResponder(new CustomTableMembersResources);

        $response = $responder->error(HttpResponseCode::UNAUTHORIZED, 'Unauthorized.');

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('{"message":"Unauthorized.","data":[]}', $response->getContent());
    }

    /**
     * テスト用の member Entity を生成する。
     */
    private function makeMember(): CustomTableMemberEntity
    {
        return new CustomTableMemberEntity(
            new CustomTableMemberUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            new CustomTableMemberRole('viewer'),
        );
    }
}

<?php

namespace Tests\Unit\Http\Responders\CustomTables;

use App\Http\Enums\HttpResponseCode;
use App\Http\Responders\BaseResponder;
use App\Http\Responders\CustomTables\DestroyCustomColumnResponder;
use App\Http\Responders\CustomTables\DestroyCustomRowResponder;
use App\Http\Responders\CustomTables\DestroyCustomTableResponder;
use App\Http\Responders\CustomTables\IndexCustomColumnsResponder;
use App\Http\Responders\CustomTables\IndexCustomColumnTypesResponder;
use App\Http\Responders\CustomTables\IndexCustomRowsResponder;
use App\Http\Responders\CustomTables\IndexCustomTablesResponder;
use App\Http\Responders\CustomTables\SearchCustomRowsResponder;
use App\Http\Responders\CustomTables\ShowCustomColumnResponder;
use App\Http\Responders\CustomTables\ShowCustomRowResponder;
use App\Http\Responders\CustomTables\ShowCustomTableResponder;
use App\Http\Responders\CustomTables\StoreCustomColumnResponder;
use App\Http\Responders\CustomTables\StoreCustomRowResponder;
use App\Http\Responders\CustomTables\StoreCustomTableResponder;
use App\Http\Responders\CustomTables\UpdateCustomColumnResponder;
use App\Http\Responders\CustomTables\UpdateCustomRowResponder;
use App\Http\Responders\CustomTables\UpdateCustomTableResponder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;

final class CustomTablesResponderContractTest extends TestCase
{
    /**
     * CustomTables feature の全 Responder class を列挙する data provider。
     *
     * @return iterable<string, array{class-string}>
     */
    public static function customTablesResponderProvider(): iterable
    {
        yield 'DestroyCustomColumnResponder' => [DestroyCustomColumnResponder::class];
        yield 'DestroyCustomRowResponder' => [DestroyCustomRowResponder::class];
        yield 'DestroyCustomTableResponder' => [DestroyCustomTableResponder::class];
        yield 'IndexCustomColumnsResponder' => [IndexCustomColumnsResponder::class];
        yield 'IndexCustomColumnTypesResponder' => [IndexCustomColumnTypesResponder::class];
        yield 'IndexCustomRowsResponder' => [IndexCustomRowsResponder::class];
        yield 'IndexCustomTablesResponder' => [IndexCustomTablesResponder::class];
        yield 'SearchCustomRowsResponder' => [SearchCustomRowsResponder::class];
        yield 'ShowCustomColumnResponder' => [ShowCustomColumnResponder::class];
        yield 'ShowCustomRowResponder' => [ShowCustomRowResponder::class];
        yield 'ShowCustomTableResponder' => [ShowCustomTableResponder::class];
        yield 'StoreCustomColumnResponder' => [StoreCustomColumnResponder::class];
        yield 'StoreCustomRowResponder' => [StoreCustomRowResponder::class];
        yield 'StoreCustomTableResponder' => [StoreCustomTableResponder::class];
        yield 'UpdateCustomColumnResponder' => [UpdateCustomColumnResponder::class];
        yield 'UpdateCustomRowResponder' => [UpdateCustomRowResponder::class];
        yield 'UpdateCustomTableResponder' => [UpdateCustomTableResponder::class];
    }

    /**
     * 何をテストしているか: CustomTables feature の全 Responder が `BaseResponder` を継承していることを確認する。
     * どの仕様をテストしているか: ARGENTS.md「Responder / Resource の共通基底クラスは共通 helper に留め」と Auth 系 Responder との一貫性。
     * BaseResponder の `jsonResponse()` を経由することで HTTP status code が response に反映される共通 path を担保し、各 Responder の独自 `response()` 呼び出しによる差異を防ぐ regression を検知する。
     *
     * @param  class-string  $class
     */
    #[DataProvider('customTablesResponderProvider')]
    public function test_responder_extends_base_responder(string $class): void
    {
        $reflection = new ReflectionClass($class);

        $this->assertTrue(
            $reflection->isSubclassOf(BaseResponder::class),
            sprintf('%s must extend %s.', $class, BaseResponder::class)
        );
    }

    /**
     * 何をテストしているか: 全 Responder の `success` method が第 1 引数に `HttpResponseCode`、第 2 引数に `string $message` を受け取ることを確認する。
     * どの仕様をテストしているか: ARGENTS.md「Responder は受け取った `HttpResponseCode` を response body だけでなく実際の HTTP status code にも必ず反映してください」。Auth 系 Responder と統一された API（success(HttpResponseCode, string $message, ...)) になっている regression を検知する。
     *
     * @param  class-string  $class
     */
    #[DataProvider('customTablesResponderProvider')]
    public function test_responder_success_signature_accepts_http_response_code_and_message(string $class): void
    {
        $reflection = new ReflectionClass($class);

        $this->assertTrue($reflection->hasMethod('success'), sprintf('%s must define success().', $class));

        $parameters = $reflection->getMethod('success')->getParameters();
        $this->assertGreaterThanOrEqual(
            2,
            count($parameters),
            sprintf('%s::success() must accept at least HttpResponseCode and string $message.', $class)
        );

        $firstType = $parameters[0]->getType();
        $this->assertInstanceOf(ReflectionNamedType::class, $firstType);
        $this->assertSame(
            HttpResponseCode::class,
            $firstType->getName(),
            sprintf('%s::success() first parameter must be %s.', $class, HttpResponseCode::class)
        );

        $secondType = $parameters[1]->getType();
        $this->assertInstanceOf(ReflectionNamedType::class, $secondType);
        $this->assertSame(
            'string',
            $secondType->getName(),
            sprintf('%s::success() second parameter must be string $message.', $class)
        );
    }

    /**
     * 何をテストしているか: 全 Responder が `error` method を提供し、第 1 引数 `HttpResponseCode`、第 2 引数 `string $message` を受け取ることを確認する。
     * どの仕様をテストしているか: ARGENTS.md「Responder は原則として最低限 success または error method を持たせ、通常は両方を実装してください」。CustomTables Responder が error method を持たない現状の regression を検知する。
     *
     * @param  class-string  $class
     */
    #[DataProvider('customTablesResponderProvider')]
    public function test_responder_error_signature_accepts_http_response_code_and_message(string $class): void
    {
        $reflection = new ReflectionClass($class);

        $this->assertTrue($reflection->hasMethod('error'), sprintf('%s must define error().', $class));

        $parameters = $reflection->getMethod('error')->getParameters();
        $this->assertGreaterThanOrEqual(
            2,
            count($parameters),
            sprintf('%s::error() must accept at least HttpResponseCode and string $message.', $class)
        );

        $firstType = $parameters[0]->getType();
        $this->assertInstanceOf(ReflectionNamedType::class, $firstType);
        $this->assertSame(
            HttpResponseCode::class,
            $firstType->getName(),
            sprintf('%s::error() first parameter must be %s.', $class, HttpResponseCode::class)
        );

        $secondType = $parameters[1]->getType();
        $this->assertInstanceOf(ReflectionNamedType::class, $secondType);
        $this->assertSame(
            'string',
            $secondType->getName(),
            sprintf('%s::error() second parameter must be string $message.', $class)
        );
    }
}

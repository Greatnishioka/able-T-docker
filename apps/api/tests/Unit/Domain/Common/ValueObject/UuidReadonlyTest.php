<?php

namespace Tests\Unit\Domain\Common\ValueObject;

use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use App\Domain\Common\ValueObject\Uuid;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use Error;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class UuidReadonlyTest extends TestCase
{
    /**
     * 何をテストしているか: 抽象 base Uuid class が readonly modifier 付きで宣言されていることを確認する。
     * どの仕様をテストしているか: ARGENTS.md「VO は可能な限り readonly とし」「DTOや、VOには readonly 句を使用し」に対応する VO immutability の仕様。
     * 同等の共通 VO である Email / PositiveIntegerId は readonly になっているため、Uuid のみ readonly が抜けている regression を検知する。
     */
    public function test_uuid_base_class_is_declared_readonly(): void
    {
        $reflection = new ReflectionClass(Uuid::class);

        $this->assertTrue(
            $reflection->isReadOnly(),
            'Uuid abstract class must be declared readonly to enforce VO immutability.'
        );
    }

    /**
     * Uuid を継承する具象 VO の class 名を列挙する data provider。
     *
     * @return iterable<string, array{class-string}>
     */
    public static function uuidSubclassProvider(): iterable
    {
        yield 'AuthenticatedUserUuid' => [AuthenticatedUserUuid::class];
        yield 'CustomTableUuid' => [CustomTableUuid::class];
        yield 'CustomColumnUuid' => [CustomColumnUuid::class];
        yield 'CustomColumnOptionUuid' => [CustomColumnOptionUuid::class];
        yield 'CustomRowUuid' => [CustomRowUuid::class];
    }

    /**
     * 何をテストしているか: Uuid を継承する全ての具象 UUID VO が readonly modifier 付きで宣言されていることを確認する。
     * どの仕様をテストしているか: VO は readonly を必須とする ARGENTS.md の規約。base class を readonly にしても、継承先で readonly が外れていれば VO immutability が破られるため、継承先まで含めて regression を検知する。
     *
     * @param  class-string  $class
     */
    #[DataProvider('uuidSubclassProvider')]
    public function test_uuid_subclass_is_declared_readonly(string $class): void
    {
        $reflection = new ReflectionClass($class);

        $this->assertTrue(
            $reflection->isReadOnly(),
            sprintf('%s must be declared readonly.', $class)
        );
    }

    /**
     * 何をテストしているか: readonly 化された UUID VO は construct 完了後に value property を再代入できないことを確認する。
     * どの仕様をテストしているか: VO は construct 後に状態が変わらないという不変条件。readonly modifier の effect を runtime レベルでも regression 検知する。
     */
    public function test_uuid_property_is_immutable_after_construction(): void
    {
        $uuid = new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70');

        $this->expectException(Error::class);

        // @phpstan-ignore-next-line readonly property への代入が runtime error となることを検証する。
        $uuid->value = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
    }
}

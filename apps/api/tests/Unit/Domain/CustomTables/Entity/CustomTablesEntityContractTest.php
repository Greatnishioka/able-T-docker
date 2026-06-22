<?php

namespace Tests\Unit\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\Entity\CustomColumnOptionEntity;
use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Domain\CustomTables\Entity\PaginationEntity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class CustomTablesEntityContractTest extends TestCase
{
    /**
     * CustomTables feature の全 Domain Entity class を列挙する data provider。
     *
     * @return iterable<string, array{class-string}>
     */
    public static function entityClassProvider(): iterable
    {
        yield 'CustomTableEntity' => [CustomTableEntity::class];
        yield 'CustomColumnEntity' => [CustomColumnEntity::class];
        yield 'CustomColumnOptionEntity' => [CustomColumnOptionEntity::class];
        yield 'CustomColumnTypeEntity' => [CustomColumnTypeEntity::class];
        yield 'CustomRowEntity' => [CustomRowEntity::class];
        yield 'CustomRowSearchResultEntity' => [CustomRowSearchResultEntity::class];
        yield 'PaginationEntity' => [PaginationEntity::class];
    }

    /**
     * 何をテストしているか: CustomTables feature の各 Domain Entity class が `*Entity` suffix で存在することを確認する。
     * どの仕様をテストしているか: 命名規約に従い、Domain Entity は `*Data` ではなく `*Entity` suffix で命名されている regression を検知する。
     * Auth feature の `AuthenticatedUserEntity` と同じ命名規則を CustomTables feature にも適用していることを担保する。
     *
     * @param  class-string  $class
     */
    #[DataProvider('entityClassProvider')]
    public function test_entity_class_exists(string $class): void
    {
        $this->assertTrue(
            class_exists($class),
            sprintf('%s must exist.', $class)
        );
    }

    /**
     * 何をテストしているか: 各 CustomTables Domain Entity が `App\Domain\Common\Entity\Entity` interface を実装していることを確認する。
     * どの仕様をテストしているか: ARGENTS.md「Domain Entity は `App\Domain\Common\Entity\Entity` を実装し、identity や不変条件を Entity / VO の constructor または factory method で保証してください」規約の regression を検知する。
     * Auth feature の `AuthenticatedUserEntity` のみが Entity interface を実装している現状から、CustomTables feature でも一貫した契約に揃っていることを担保する。
     *
     * @param  class-string  $class
     */
    #[DataProvider('entityClassProvider')]
    public function test_entity_implements_entity_interface(string $class): void
    {
        $reflection = new ReflectionClass($class);

        $this->assertContains(
            Entity::class,
            $reflection->getInterfaceNames(),
            sprintf('%s must implement %s.', $class, Entity::class)
        );
    }
}

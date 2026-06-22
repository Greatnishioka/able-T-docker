<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Class_>
 */
final class SingleSchemaCreatePerMigrationRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), '/database/migrations/')) {
            return [];
        }

        $createCalls = (new NodeFinder)->find($node->getMethods(), static fn (Node $innerNode): bool => self::isSchemaCreateCall($innerNode));
        if (count($createCalls) <= 1) {
            return [];
        }

        return [
            // backfill は正直なところ Application 側に書いてほしい。
            // ①user テーブルに紐づくテーブルを新規作成し、②そのテーブルに 既存のデータを元に特定のデータを入れる、となった場合は、①②を一つの migration に書くのではなく、①は migration に書き、②は アクセスが発生した時に既存テーブルから新規テーブルにデータを移す Application サービスに書いてほしい。
            RuleErrorBuilder::message('migration は 1 ファイルにつき 1 つの Schema::create のみにしてください。これは migration 時に backfill などを行うロジックを排除し、migration をシンプルに保つためのルールです。')
                ->identifier('architecture.singleSchemaCreatePerMigration')
                ->build(),
        ];
    }

    private static function isSchemaCreateCall(Node $node): bool
    {
        if (! $node instanceof StaticCall || ! $node->class instanceof Node\Name || ! $node->name instanceof Node\Identifier) {
            return false;
        }

        return (string) $node->class === 'Schema' && $node->name->toString() === 'create';
    }
}

<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * migration で enum column を定義しないことを強制する rule。
 *
 * @implements Rule<MethodCall>
 */
final class NoEnumColumnInMigrationRule implements Rule
{
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), '/database/migrations/')
            && ! str_contains($scope->getFile(), '/phpstan/Fixtures/')) {
            return [];
        }

        if (! $node->name instanceof Node\Identifier || $node->name->toString() !== 'enum') {
            return [];
        }

        return [
            RuleErrorBuilder::message('DB column に enum を使用しないでください。文字列や参照テーブルなど、変更に強い表現を使ってください。')
                ->identifier('architecture.noEnumColumnInMigration')
                ->build(),
        ];
    }
}

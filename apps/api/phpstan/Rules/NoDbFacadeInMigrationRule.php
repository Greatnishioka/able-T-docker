<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<StaticCall>
 */
final class NoDbFacadeInMigrationRule implements Rule
{
    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), '/database/migrations/')) {
            return [];
        }

        if (! $node->class instanceof Node\Name) {
            return [];
        }

        if ($scope->resolveName($node->class) !== 'Illuminate\Support\Facades\DB') {
            return [];
        }

        return [
            RuleErrorBuilder::message('migration で DB Facade を使ってデータ投入しないでください。Seeder を使ってください。')
                ->identifier('architecture.noDbFacadeInMigration')
                ->build(),
        ];
    }
}

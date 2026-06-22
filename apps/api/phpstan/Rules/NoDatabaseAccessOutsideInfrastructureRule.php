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
final class NoDatabaseAccessOutsideInfrastructureRule implements Rule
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
        $file = $scope->getFile();
        if (! str_contains($file, '/app/') || str_contains($file, '/app/Infrastructure/') || str_contains($file, '/app/Models/')) {
            return [];
        }

        if (! $node->class instanceof Node\Name) {
            return [];
        }

        $className = $scope->resolveName($node->class);
        if ($className === 'Illuminate\Support\Facades\DB' || str_starts_with($className, 'App\Models\\')) {
            return [
                RuleErrorBuilder::message('Infrastructure 以外で DB Facade や Eloquent model の static query を呼ばないでください。Port を経由してください。')
                    ->identifier('architecture.noDatabaseAccessOutsideInfrastructure')
                    ->build(),
            ];
        }

        return [];
    }
}

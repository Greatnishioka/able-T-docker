<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Class_>
 */
final class InvokableActionOnlyRule implements Rule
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
        if (! str_contains($scope->getFile(), '/app/Http/Actions/')) {
            return [];
        }

        $publicMethodNames = [];
        foreach ($node->getMethods() as $method) {
            if ($method->isPublic()) {
                $publicMethodNames[] = $method->name->toString();
            }
        }

        $invalidMethodNames = array_values(array_diff($publicMethodNames, ['__construct', '__invoke']));
        if ($invalidMethodNames === [] && in_array('__invoke', $publicMethodNames, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Action は 1 API 1 Action とし、エントリポイントは __invoke のみにしてください。')
                ->identifier('architecture.invokableActionOnly')
                ->build(),
        ];
    }
}

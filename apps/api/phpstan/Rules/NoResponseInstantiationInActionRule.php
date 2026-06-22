<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * @implements Rule<New_>
 */
final class NoResponseInstantiationInActionRule implements Rule
{
    /**
     * 検査対象 node type を返す。
     */
    public function getNodeType(): string
    {
        return New_::class;
    }

    /**
     * Action 内で response object を直接 new していないか検査する。
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), '/app/Http/Actions/')) {
            return [];
        }

        if (! $this->isResponseType($scope->getType($node))) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Action で response object を直接生成しないでください。Responder を経由してください。')
                ->identifier('architecture.noResponseInstantiationInAction')
                ->build(),
        ];
    }

    private function isResponseType(Type $type): bool
    {
        foreach ($this->responseClassNames() as $className) {
            if ((new ObjectType($className))->isSuperTypeOf($type)->yes()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<class-string>
     */
    private function responseClassNames(): array
    {
        return [
            'Illuminate\Http\Response',
            'Illuminate\Http\JsonResponse',
            'Symfony\Component\HttpFoundation\Response',
            'Symfony\Component\HttpFoundation\JsonResponse',
        ];
    }
}

<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FuncCall>
 */
final class NoResponseHelperInActionRule implements Rule
{
    /**
     * 検査対象 node type を返す。
     */
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * Action 内で response helper を直接呼んでいないか検査する。
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), '/app/Http/Actions/')) {
            return [];
        }

        if (! $node->name instanceof Node\Name) {
            return [];
        }

        if ((string) $node->name !== 'response') {
            return [];
        }

        return [
            RuleErrorBuilder::message('Action で response() helper を直接呼ばないでください。Responder を経由してください。')
                ->identifier('architecture.noResponseHelperInAction')
                ->build(),
        ];
    }
}

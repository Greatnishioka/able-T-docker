<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Domain ValueObject の class が readonly modifier を持つことを強制する rule。
 *
 * @implements Rule<Class_>
 */
final class DomainValueObjectMustBeReadonlyRule implements Rule
{
    /**
     * 検査対象 node type を返す。
     */
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /**
     * `App\Domain\{Feature}\ValueObject\` namespace の concrete / abstract class が
     * readonly modifier を持つことを検査する。interface / trait / enum は Class_ node ではないため対象外。
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $className = $node->namespacedName?->toString();
        if ($className === null) {
            return [];
        }

        if (preg_match('#^App\\\\Domain\\\\[^\\\\]+\\\\ValueObject\\\\#', $className) !== 1) {
            return [];
        }

        if ($node->isReadonly()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Domain ValueObject %s には readonly modifier を付与してください。VO は不変性を保つ必要があります。',
                $className,
            ))
                ->identifier('architecture.domainValueObjectMustBeReadonly')
                ->build(),
        ];
    }
}

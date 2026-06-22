<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Application Port namespace の class-like が Repository suffix を持つことを強制する rule。
 *
 * @implements Rule<ClassLike>
 */
final class ApplicationPortMustHaveRepositorySuffixRule implements Rule
{
    public function getNodeType(): string
    {
        return ClassLike::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $className = $node->namespacedName?->toString();
        if ($className === null) {
            return [];
        }

        if (preg_match('#^App\\\\Application\\\\[^\\\\]+\\\\Port\\\\#', $className) !== 1) {
            return [];
        }

        $shortName = $node->name?->toString();
        if ($shortName === null || str_ends_with($shortName, 'Repository')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Application Port %s は Repository suffix を付けてください。',
                $className,
            ))
                ->identifier('architecture.applicationPortMustHaveRepositorySuffix')
                ->build(),
        ];
    }
}

<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Application Dto namespace の class-like が Dto suffix を持つことを強制する rule。
 *
 * @implements Rule<ClassLike>
 */
final class ApplicationDtoMustHaveDtoSuffixRule implements Rule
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

        if (preg_match('#^App\\\\Application\\\\[^\\\\]+\\\\Dto\\\\#', $className) !== 1) {
            return [];
        }

        $shortName = $node->name?->toString();
        if ($shortName === null || str_ends_with($shortName, 'Dto')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Application Dto %s は Dto suffix を付けてください。',
                $className,
            ))
                ->identifier('architecture.applicationDtoMustHaveDtoSuffix')
                ->build(),
        ];
    }
}

<?php

namespace App\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Domain Entity の class が App\Domain\Common\Entity\Entity interface を実装していることを強制する rule。
 *
 * @implements Rule<Class_>
 */
final class DomainEntityMustImplementEntityInterfaceRule implements Rule
{
    private const ENTITY_INTERFACE = 'App\\Domain\\Common\\Entity\\Entity';

    /**
     * Class reflection 解決に使用する PHPStan の reflection provider を注入する。
     */
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {}

    /**
     * 検査対象 node type を返す。
     */
    public function getNodeType(): string
    {
        return Class_::class;
    }

    /**
     * `App\Domain\{Feature}\Entity\` namespace の class が Entity interface を実装することを検査する。
     * 親 class 経由の実装も accept する。Entity interface 自身は対象外。
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $className = $node->namespacedName?->toString();
        if ($className === null) {
            return [];
        }

        if (preg_match('#^App\\\\Domain\\\\[^\\\\]+\\\\Entity\\\\#', $className) !== 1) {
            return [];
        }

        if ($className === self::ENTITY_INTERFACE) {
            return [];
        }

        if (! $this->reflectionProvider->hasClass($className)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getClass($className);
        foreach ($reflection->getInterfaces() as $interface) {
            if ($interface->getName() === self::ENTITY_INTERFACE) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Domain Entity %s は %s interface を implements してください。identity / 不変条件を持つ Entity の契約を明示する必要があります。',
                $className,
                self::ENTITY_INTERFACE,
            ))
                ->identifier('architecture.domainEntityMustImplementEntityInterface')
                ->build(),
        ];
    }
}

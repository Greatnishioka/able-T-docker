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
 * Responder の class が App\Http\Responders\BaseResponder を継承していることを強制する rule。
 *
 * @implements Rule<Class_>
 */
final class ResponderMustExtendBaseResponderRule implements Rule
{
    private const BASE_RESPONDER = 'App\\Http\\Responders\\BaseResponder';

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
     * `App\Http\Responders\` namespace の `*Responder` という class が BaseResponder を継承することを検査する。
     * BaseResponder 自身は対象外。間接継承も accept する。
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $className = $node->namespacedName?->toString();
        if ($className === null) {
            return [];
        }

        if (! str_starts_with($className, 'App\\Http\\Responders\\')) {
            return [];
        }

        if (! str_ends_with($className, 'Responder')) {
            return [];
        }

        if ($className === self::BASE_RESPONDER) {
            return [];
        }

        if (! $this->reflectionProvider->hasClass($className)) {
            return [];
        }

        $reflection = $this->reflectionProvider->getClass($className);
        foreach ($reflection->getParents() as $parent) {
            if ($parent->getName() === self::BASE_RESPONDER) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Responder %s は %s を extends してください。HttpResponseCode を実際の HTTP status code に反映する共通 path を BaseResponder::jsonResponse() で担保するためです。',
                $className,
                self::BASE_RESPONDER,
            ))
                ->identifier('architecture.responderMustExtendBaseResponder')
                ->build(),
        ];
    }
}

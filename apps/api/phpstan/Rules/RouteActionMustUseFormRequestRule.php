<?php

namespace App\PHPStan\Rules;

use Illuminate\Foundation\Http\FormRequest;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<StaticCall>
 */
final class RouteActionMustUseFormRequestRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_ends_with($scope->getFile(), '/routes/api.php') || ! $this->isRouteDefinition($node)) {
            return [];
        }

        $actionArgument = $node->getArgs()[1]->value ?? null;
        if (! $actionArgument instanceof ClassConstFetch || ! $actionArgument->class instanceof Node\Name) {
            return [$this->error()];
        }

        $actionClassName = $scope->resolveName($actionArgument->class);
        if (! $this->reflectionProvider->hasClass($actionClassName)) {
            return [$this->error()];
        }

        $actionClass = $this->reflectionProvider->getClass($actionClassName);
        if (! $actionClass->hasNativeMethod('__invoke')) {
            return [$this->error()];
        }

        foreach ($actionClass->getNativeMethod('__invoke')->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                if ((new ObjectType(FormRequest::class))->isSuperTypeOf($parameter->getType())->yes()) {
                    return [];
                }
            }
        }

        return [$this->error()];
    }

    private function isRouteDefinition(StaticCall $node): bool
    {
        if (! $node->class instanceof Node\Name || ! $node->name instanceof Node\Identifier) {
            return false;
        }

        if ((string) $node->class !== 'Route') {
            return false;
        }

        return in_array($node->name->toString(), ['get', 'post', 'put', 'patch', 'delete'], true);
    }

    private function error(): IdentifierRuleError
    {
        return RuleErrorBuilder::message('routes/api.php の Route 定義は、__invoke で FormRequest を受け取る Action class を指定してください。')
            ->identifier('architecture.routeActionMustUseFormRequest')
            ->build();
    }
}

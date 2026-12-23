<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\ReturnTypes;

use Livewire\Features\SupportTesting\Testable;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Several Testable assertions (assertDispatched, assertHasNoErrors, ...) return $this
 * without declaring it, which turns every call chained after them into mixed.
 */
final class TestableAssertionReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function getClass(): string
    {
        return Testable::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        $name = $methodReflection->getName();

        if (! str_starts_with($name, 'assert') && ! in_array($name, ['dispatch', 'fireEvent'], true)) {
            return false;
        }

        if (! $methodReflection->isPublic() || $methodReflection->isStatic()) {
            return false;
        }

        $declaringClass = $methodReflection->getDeclaringClass();

        if ($declaringClass->getName() !== Testable::class || ! $declaringClass->hasNativeMethod($name)) {
            return false;
        }

        foreach ($methodReflection->getVariants() as $variant) {
            $returnType = $variant->getReturnType();

            if (! $returnType instanceof MixedType || $returnType->isExplicitMixed()) {
                return false;
            }
        }

        return true;
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): Type {
        return TypeCombinator::removeNull($scope->getType($methodCall->var));
    }
}

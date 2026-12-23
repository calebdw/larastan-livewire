<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\Methods;

use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\FunctionVariant;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\ShouldNotHappenException;
use PHPStan\Type\ThisType;

/**
 * `Testable::__call()` passes a method it does not declare, unless it is a
 * Testable macro, to the last `TestResponse` and then returns the Testable
 * itself. Its `@mixin TestResponse` gives PHPStan the response method's return
 * type instead, so a chain such as `->assertOk()->assertSet(...)` continues on
 * a `TestResponse` and the Livewire assertion after it is reported undefined.
 *
 * @see https://github.com/livewire/livewire/blob/main/src/Features/SupportTesting/Testable.php
 */
final class TestableResponseMethodExtension implements MethodsClassReflectionExtension
{
    /** @var array<string, MethodReflection|false> */
    private array $methods = [];

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        if (! $classReflection->is(Testable::class) || $classReflection->hasNativeMethod($methodName) || Testable::hasMacro($methodName)) {
            return false;
        }

        $key = $classReflection->getCacheKey().'-'.$methodName;

        return ($this->methods[$key] ??= $this->findMethod($classReflection, $methodName)) !== false;
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        return $this->methods[$classReflection->getCacheKey().'-'.$methodName]
            ?: throw new ShouldNotHappenException();
    }

    private function findMethod(ClassReflection $classReflection, string $methodName): MethodReflection|false
    {
        if (! $this->reflectionProvider->hasClass(TestResponse::class)) {
            return false;
        }

        $response = $this->reflectionProvider->getClass(TestResponse::class);

        if (! $response->hasMethod($methodName)) {
            return false;
        }

        $responseMethod = $response->getMethod($methodName, new OutOfClassScope());

        if (! $responseMethod->isPublic()) {
            return false;
        }

        return new SyntheticMethod($classReflection, $responseMethod->getName(), true, array_map(
            static fn (ParametersAcceptor $variant): ParametersAcceptor => new FunctionVariant(
                $variant->getTemplateTypeMap(),
                $variant->getResolvedTemplateTypeMap(),
                $variant->getParameters(),
                $variant->isVariadic(),
                new ThisType($classReflection),
            ),
            $responseMethod->getVariants(),
        ));
    }
}

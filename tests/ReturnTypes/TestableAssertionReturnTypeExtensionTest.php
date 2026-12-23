<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\Tests\ReturnTypes;

use CalebDW\LarastanLivewire\ReturnTypes\TestableAssertionReturnTypeExtension;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\MutatingScope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\FunctionVariant;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\TemplateTypeMap;
use PHPStan\Type\MixedType;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

final class TestableAssertionReturnTypeExtensionTest extends PHPStanTestCase
{
    private ClassReflection $classReflection;
    private TestableAssertionReturnTypeExtension $extension;

    public function setUp(): void
    {
        parent::setUp();

        $this->classReflection = $this->createReflectionProvider()->getClass(Testable::class);
        $this->extension = new TestableAssertionReturnTypeExtension();
    }

    #[Test]
    #[TestWith(['assertDispatched'])]
    #[TestWith(['assertNotDispatched'])]
    #[TestWith(['assertDispatchedTo'])]
    #[TestWith(['assertHasErrors'])]
    #[TestWith(['assertHasNoErrors'])]
    #[TestWith(['assertRedirect'])]
    #[TestWith(['assertRedirectContains'])]
    #[TestWith(['assertRedirectToRoute'])]
    #[TestWith(['assertNoRedirect'])]
    #[TestWith(['assertFileDownloaded'])]
    #[TestWith(['assertNoFileDownloaded'])]
    #[TestWith(['dispatch'])]
    #[TestWith(['fireEvent'])]
    public function itSupportsLivewiresUntypedFluentMethods(string $name): void
    {
        $this->assertTrue($this->extension->isMethodSupported($this->classReflection->getNativeMethod($name)));
    }

    #[Test]
    #[TestWith(['assertOnlyHasErrors'])]
    #[TestWith(['assertJs'])]
    #[TestWith(['assertNoJs'])]
    public function itSupportsLivewireFourAssertionsWhenAvailable(string $name): void
    {
        if (! $this->classReflection->hasNativeMethod($name)) {
            $this->markTestSkipped('This assertion is not available in the installed Livewire version.');
        }

        $this->assertTrue($this->extension->isMethodSupported($this->classReflection->getNativeMethod($name)));
    }

    #[Test]
    #[TestWith(['call'])]
    #[TestWith(['get'])]
    #[TestWith(['assertErrorMatchesRuleOrMessage'])]
    public function itLeavesOtherNativeMethodsAlone(string $name): void
    {
        $this->assertFalse($this->extension->isMethodSupported($this->classReflection->getNativeMethod($name)));
    }

    #[Test]
    public function itLeavesCustomAssertionMacrosAlone(): void
    {
        $this->assertFalse($this->extension->isMethodSupported(
            $this->methodReflection('assertCustom', new MixedType()),
        ));
    }

    #[Test]
    public function itLeavesMethodsDeclaredOutsideTestableAlone(): void
    {
        $this->assertFalse($this->extension->isMethodSupported(
            $this->methodReflection(
                'assertDispatched',
                new MixedType(),
                $this->createReflectionProvider()->getClass(Component::class),
            ),
        ));
    }

    #[Test]
    public function itPreservesDeclaredReturnTypes(): void
    {
        foreach ([new MixedType(true), new StringType()] as $returnType) {
            foreach (['assertDispatched', 'assertSee', 'assertSet'] as $name) {
                $this->assertFalse($this->extension->isMethodSupported(
                    $this->methodReflection($name, $returnType),
                ));
            }
        }
    }

    #[Test]
    public function itPreservesReceiverTypesWithoutNull(): void
    {
        foreach ([
            new ObjectType(Testable::class),
            new GenericObjectType(Testable::class, [new ObjectType(Component::class)]),
        ] as $type) {
            $receiver = new Variable('testable');
            $scope = $this->createMock(MutatingScope::class);
            $scope->expects($this->once())->method('getType')->with($receiver)
                ->willReturn(new UnionType([$type, new NullType()]));

            $this->assertTrue($type->equals($this->extension->getTypeFromMethodCall(
                $this->classReflection->getNativeMethod('assertDispatched'),
                new MethodCall($receiver, 'assertDispatched'),
                $scope,
            )));
        }
    }

    private function methodReflection(string $name, Type $returnType, ?ClassReflection $declaringClass = null): MethodReflection
    {
        $method = $this->createStub(MethodReflection::class);
        $method->method('getName')->willReturn($name);
        $method->method('isPublic')->willReturn(true);
        $method->method('isStatic')->willReturn(false);
        $method->method('getDeclaringClass')->willReturn($declaringClass ?? $this->classReflection);
        $method->method('getVariants')->willReturn([
            new FunctionVariant(TemplateTypeMap::createEmpty(), null, [], false, $returnType),
        ]);

        return $method;
    }
}

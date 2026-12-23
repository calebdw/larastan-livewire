<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\Tests\Methods;

use CalebDW\LarastanLivewire\Methods\TestableResponseMethodExtension;
use CalebDW\LarastanLivewire\Tests\Fixtures\TestComponentWithComputedProperties;
use Illuminate\Testing\TestResponse;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\ObjectType;
use PHPStan\Type\ThisType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

final class TestableResponseMethodExtensionTest extends PHPStanTestCase
{
    private ClassReflection $classReflection;
    private TestableResponseMethodExtension $extension;

    public function setUp(): void
    {
        parent::setUp();

        $provider = $this->createReflectionProvider();
        $this->classReflection = $provider->getClass(Testable::class);
        $this->extension = new TestableResponseMethodExtension($provider);
    }

    public function tearDown(): void
    {
        Testable::flushMacros();

        parent::tearDown();
    }

    #[Test]
    #[TestWith(['assertHeader'])]
    #[TestWith(['assertStatus'])]
    #[TestWith(['json'])]
    #[TestWith(['getStatusCode'])]
    public function itSupportsForwardedResponseMethods(string $name): void
    {
        $this->assertTrue($this->extension->hasMethod($this->classReflection, $name));
    }

    #[Test]
    public function itLeavesTestableMacrosAlone(): void
    {
        Testable::macro('assertHeader', fn () => $this);

        $this->assertFalse($this->extension->hasMethod($this->classReflection, 'assertHeader'));
    }

    #[Test]
    #[TestWith(['assertRedirect'])]
    #[TestWith(['assertSet'])]
    #[TestWith(['assertDispatched'])]
    #[TestWith(['instance'])]
    #[TestWith(['missingAssertion'])]
    #[TestWith(['statusMessageWithDetails'])]
    public function itLeavesOtherMethodsAlone(string $name): void
    {
        $this->assertFalse($this->extension->hasMethod($this->classReflection, $name));
    }

    #[Test]
    public function itOnlyExtendsTestable(): void
    {
        $response = $this->createReflectionProvider()->getClass(TestResponse::class);

        $this->assertFalse($this->extension->hasMethod($response, 'assertHeader'));
    }

    #[Test]
    public function itDoesNotRequireTestingClassesToBeInstalled(): void
    {
        $provider = $this->createStub(ReflectionProvider::class);
        $provider->method('hasClass')->willReturn(false);
        $extension = new TestableResponseMethodExtension($provider);

        $this->assertFalse($extension->hasMethod($this->classReflection, 'assertHeader'));
    }

    #[Test]
    public function itKeepsParametersAndDeclaresAnInstanceMethod(): void
    {
        $this->assertTrue($this->extension->hasMethod($this->classReflection, 'assertHeader'));
        $method = $this->extension->getMethod($this->classReflection, 'assertHeader');
        $parameters = $method->getVariants()[0]->getParameters();

        $this->assertFalse($method->isStatic());
        $this->assertTrue($method->isPublic());
        $this->assertTrue($parameters[0]->getType()->isString()->yes());
        $this->assertFalse($parameters[0]->isOptional());
        $this->assertTrue($parameters[1]->isOptional());
    }

    #[Test]
    public function itPreservesTheComponentType(): void
    {
        $methods = [];

        foreach ([Component::class, TestComponentWithComputedProperties::class] as $component) {
            $class = $this->classReflection->withTypes([new ObjectType($component)]);
            $this->assertTrue($this->extension->hasMethod($class, 'assertHeader'));
            $method = $this->extension->getMethod($class, 'assertHeader');
            $returnType = $method->getVariants()[0]->getReturnType();

            $this->assertInstanceOf(ThisType::class, $returnType);
            $this->assertTrue($class->getObjectType()->equals($returnType->getStaticObjectType()));
            $methods[] = $method;
        }

        if ($this->classReflection->isGeneric()) {
            $this->assertNotSame($methods[0], $methods[1]);
        } else {
            $this->assertSame($methods[0], $methods[1]);
        }
    }

    #[Test]
    public function itCachesSuccessfulLookups(): void
    {
        $response = $this->createReflectionProvider()->getClass(TestResponse::class);
        $provider = $this->createMock(ReflectionProvider::class);
        $provider->expects($this->once())->method('hasClass')->with(TestResponse::class)->willReturn(true);
        $provider->expects($this->once())->method('getClass')->with(TestResponse::class)->willReturn($response);
        $extension = new TestableResponseMethodExtension($provider);

        $this->assertTrue($extension->hasMethod($this->classReflection, 'assertHeader'));
        $method = $extension->getMethod($this->classReflection, 'assertHeader');
        $this->assertTrue($extension->hasMethod($this->classReflection, 'assertHeader'));
        $this->assertSame($method, $extension->getMethod($this->classReflection, 'assertHeader'));
    }

    #[Test]
    public function itCachesMissingMethods(): void
    {
        $response = $this->createReflectionProvider()->getClass(TestResponse::class);
        $provider = $this->createMock(ReflectionProvider::class);
        $provider->expects($this->once())->method('hasClass')->with(TestResponse::class)->willReturn(true);
        $provider->expects($this->once())->method('getClass')->with(TestResponse::class)->willReturn($response);
        $extension = new TestableResponseMethodExtension($provider);

        $this->assertFalse($extension->hasMethod($this->classReflection, 'missingAssertion'));
        $this->assertFalse($extension->hasMethod($this->classReflection, 'missingAssertion'));
    }

    #[Test]
    public function itChecksMacroPrecedenceBeforeReturningACachedMethod(): void
    {
        $this->assertTrue($this->extension->hasMethod($this->classReflection, 'assertHeader'));

        Testable::macro('assertHeader', fn () => $this);

        $this->assertFalse($this->extension->hasMethod($this->classReflection, 'assertHeader'));
    }
}

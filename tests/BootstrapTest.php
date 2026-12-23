<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\Tests;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Testing\TestResponse;
use Illuminate\Testing\TestView;
use Livewire\Features\SupportTesting\SupportTesting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionFunction;
use ReflectionProperty;

final class BootstrapTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        TestResponse::flushMacros();
        TestView::flushMacros();
    }

    public function tearDown(): void
    {
        TestResponse::flushMacros();
        TestView::flushMacros();

        parent::tearDown();
    }

    #[Test]
    public function itRegistersLivewiresOwnMacrosWithoutChangingTheEnvironment(): void
    {
        $container = Container::getInstance();
        $hadEnvironment = $container->bound('env');
        $environment = $hadEnvironment ? $container->make('env') : null;
        $container->instance('env', 'local');

        try {
            require __DIR__.'/../bootstrap.php';

            $this->assertSame('local', $container->make('env'));

            foreach ([TestResponse::class, TestView::class] as $class) {
                $macros = (new ReflectionProperty($class, 'macros'))->getValue();

                $this->assertIsArray($macros);

                foreach (['assertSeeLivewire', 'assertDontSeeLivewire'] as $method) {
                    $this->assertTrue($class::hasMacro($method));
                    $this->assertInstanceOf(Closure::class, $macros[$method]);
                    $this->assertSame(
                        (new ReflectionClass(SupportTesting::class))->getFileName(),
                        (new ReflectionFunction($macros[$method]))->getFileName(),
                    );
                }
            }
        } finally {
            if ($hadEnvironment) {
                $container->instance('env', $environment);
            } else {
                $container->forgetInstance('env');
            }
        }
    }

    #[Test]
    public function itDoesNotReplaceMacrosThatAreAlreadyRegistered(): void
    {
        require __DIR__.'/../bootstrap.php';

        $macro = static fn () => 'custom';

        TestResponse::macro('assertSeeLivewire', $macro);
        TestView::macro('assertSeeLivewire', $macro);

        require __DIR__.'/../bootstrap.php';

        foreach ([TestResponse::class, TestView::class] as $class) {
            $macros = (new ReflectionProperty($class, 'macros'))->getValue();

            $this->assertIsArray($macros);
            $this->assertSame($macro, $macros['assertSeeLivewire']);
        }
    }
}

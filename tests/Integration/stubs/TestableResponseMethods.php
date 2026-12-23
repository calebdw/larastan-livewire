<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\Tests\Integration\stubs;

use Livewire\Component;
use Livewire\Livewire;

final class TestableResponseMethods extends Component
{
    public function keepsTheTestableAfterAResponseAssertion(): void
    {
        $this->assertThis(
            Livewire::test(self::class)
                ->assertOk()
                ->assertHeader('X-Livewire')
                ->json('name')
                ->getStatusCode()
                ->assertStatus(200)
                ->assertHasNoErrors()
                ->assertDispatched('saved')
                ->assertSet('name', 'Ada')
                ->instance(),
        );
    }

    private function assertThis(self $component): void
    {
    }
}

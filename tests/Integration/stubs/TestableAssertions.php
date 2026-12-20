<?php

declare(strict_types=1);

namespace CalebDW\LarastanLivewire\Tests\Integration\stubs;

use Livewire\Component;
use Livewire\Livewire;

final class TestableAssertions extends Component
{
    public function chainsUntypedAssertions(): void
    {
        $this->assertThis(
            Livewire::test(self::class)
                ->call('save')
                ->assertHasNoErrors()
                ->assertHasErrors(['name'])
                ->assertDispatched('saved')
                ->assertNotDispatched('deleted')
                ->assertDispatchedTo(self::class, 'saved')
                ->assertRedirect('/saved')
                ->assertRedirectContains('saved')
                ->assertRedirectToRoute('saved')
                ->assertNoRedirect()
                ->assertFileDownloaded()
                ->assertNoFileDownloaded()
                ->dispatch('refresh')
                ->fireEvent('refresh')
                ->assertSee('saved')
                ->assertSet('name', 'Ada')
                ->instance(),
        );
    }

    private function assertThis(self $component): void
    {
    }
}

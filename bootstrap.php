<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\SupportTesting;

if (! class_exists(TestResponse::class) || TestResponse::hasMacro('assertSeeLivewire')) {
    return;
}

Closure::bind(static function (): void {
    SupportTesting::registerTestingMacros();
}, null, SupportTesting::class)();

<div align="center">
  <p>
    <img src="/art/larastan_livewire.jpg" alt="Larastan Livewire" width="60%">
  </p>
  <p>A <a href="https://github.com/larastan/larastan">Larastan</a> / <a href="https://phpstan.org">PHPStan</a> extension for <a href="https://livewire.laravel.com/">Laravel Livewire</a>.</p>
  <p>
    <a href="https://packagist.org/packages/calebdw/larastan-livewire"><img src="https://badge.laravel.cloud/badge/calebdw/larastan-livewire" alt="Laravel Compatibility"></a>
    <a href="https://github.com/calebdw/larastan-livewire/actions/workflows/tests.yml"><img src="https://github.com/calebdw/larastan-livewire/actions/workflows/tests.yml/badge.svg" alt="Test Results"></a>
    <a href="https://github.com/calebdw/larastan-livewire"><img src="https://img.shields.io/github/license/calebdw/larastan-livewire" alt="License"></a>
    <a href="https://packagist.org/packages/calebdw/larastan-livewire"><img src="https://img.shields.io/packagist/v/calebdw/larastan-livewire.svg" alt="Packagist Version"></a>
    <a href="https://packagist.org/packages/calebdw/larastan-livewire"><img src="https://img.shields.io/packagist/dt/calebdw/larastan-livewire.svg" alt="Total Downloads"></a>
  </p>
</div>

## Install

```bash
composer require calebdw/larastan-livewire --dev
```

If you have the [PHPStan extension installer](https://phpstan.org/user-guide/extension-library#installing-extensions) installed then nothing more is needed, otherwise you will need to manually include the extension in the `phpstan.neon(.dist)` configuration file:

```neon
includes:
    - ./vendor/calebdw/larastan-livewire/extension.neon
```

## Features

### Computed Properties

[Computed properties](https://livewire.laravel.com/docs/computed-properties) are properly resolved from methods that have the `Computed` attribute applied.

```php
<?php

use Livewire\Attributes\Computed;
use Livewire\Component;

class ShowPost extends Component
{
    #[Computed]
    public function post()
    {
        return Post::find($this->postId);
    }
}
```

#### Getter Style

The older, ["getter" style attributes](https://laravel-livewire.com/docs/2.x/properties#computed-properties) are supported as well:

```php
<?php

use Livewire\Component;

class ShowPost extends Component
{
    // Computed Property
    public function getPostProperty()
    {
        return Post::find($this->postId);
    }
}
```

### Testing generics

`Livewire::test()` and the fluent testing helpers (`actingAs()`, `withQueryParams()`, …) resolve the component generic, so `instance()` is the component you passed instead of a bare `Component`:

```php
/** @var \App\Livewire\Index $component */
$component = Livewire::actingAs($user)->test(Index::class)->instance();
```

### Testing macros

Livewire's `assertSeeLivewire()` and `assertDontSeeLivewire()` macros are automatically registered for analysis, even outside the `testing` environment. Larastan or `phpstan-laravel` can discover the original macros without changing your application's environment.

### Testing assertions

Livewire's untyped native assertions on `Testable` (`assertDispatched()`, `assertHasNoErrors()`, `assertNoRedirect()`, …), along with `dispatch()` and `fireEvent()`, preserve the receiver's component type. Existing return annotations, custom methods and macros are left alone:

```php
Livewire::test(Index::class)
    ->call('save')
    ->assertHasNoErrors()
    ->assertDispatched('saved')
    ->assertSet('name', 'Ada'); // no longer a call on mixed
```

Response methods forwarded through `Testable`, such as `assertHeader()`, also preserve the component type and their original parameter signatures:

```php
$component = Livewire::test(Index::class)
    ->assertHeader('X-Livewire')
    ->assertSet('name', 'Ada')
    ->instance();
```

## Contributing

Thank you for considering contributing! You can read the contribution guide [here](CONTRIBUTING.md).

## License

Larastan-Livewire is open-sourced software licensed under the [MIT license](LICENSE).

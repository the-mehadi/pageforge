# PageForge — Laravel Page Builder

A visual, drag-and-drop page builder package for Laravel. Build pages as an admin without writing code, and extend it with custom PHP widgets.

> Status: skeleton / early development. Not ready for production use yet.

## Requirements

- PHP 8.2+
- Laravel 11 or 12

## Installation

```bash
composer require pageforge/laravel-page-builder
php artisan pagebuilder:install
php artisan migrate
php artisan storage:link
```

## Configuration

Publish the config file (done by `pagebuilder:install`):

```bash
php artisan vendor:publish --tag=pagebuilder-config
```

See `config/pagebuilder.php` for editor URL prefix, middleware, public route settings, media disk and cache options.

## Authorization

The editor is closed by default. Point `permissions.edit` at a Gate ability (or use a closure):

```php
// config/pagebuilder.php
'permissions' => [
    'edit' => 'pagebuilder.edit',
    'publish' => 'pagebuilder.publish',
],
```

```php
// AppServiceProvider::boot()
Gate::define('pagebuilder.edit', fn ($user) => $user->is_admin);
```

## Widgets

Built-in blocks: `Container`, `Heading`, `Text`, `Image`, `Button`, `Video`, `Divider`, `Icon`, `IconBox`, `Gallery`, `Spacer`.

All blocks support shared Style (spacing, size, typography, color, background, border, tablet/mobile overrides) and Advanced (element ID, CSS class, z-index, hide per device) settings. Published content is rendered separately from drafts at `/pages/{slug}` and cached until the next publish.

## Custom widgets

See [doc/custom-widgets.md](doc/custom-widgets.md) for the PHP + Blade widget API.

## Development

```bash
composer install
composer test
```

## License

MIT

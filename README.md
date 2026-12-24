# PageForge — Laravel Page Builder

A visual, drag-and-drop page builder package for Laravel. Build pages as an admin without writing code, publish them separately from drafts, and extend it with custom PHP widgets.

## Requirements

- PHP 8.2+
- Laravel 11, 12 or 13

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

See `config/pagebuilder.php` for editor URL prefix, middleware, public route settings, media disk, cache options, permissions, and custom widgets.

## Authorization

The editor is closed by default. Point `permissions.edit` / `permissions.publish` at Gate abilities (or use closures):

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
Gate::define('pagebuilder.publish', fn ($user) => $user->is_admin);
```

## Editor workflow

Open the editor at `/admin/pagebuilder` (or your configured prefix):

- Toolbar: page selector, title, New page, Save draft, Publish (now or scheduled), Unpublish, Preview, Revisions, Media, Design, Templates, SEO.
- Drafts are saved to `pb_pages.data`; live content is rendered from `pb_pages.published_data`. Editing a published page does not change the live page until you publish again.
- Published content is cached and invalidated on publish/unpublish/design changes. Pages containing a Form block render fresh for CSRF/validation support.
- Revisions are created when draft content changes and can be restored from the Revisions modal.
- Concurrent edits are protected with an optimistic `expected_updated_at` check (409 conflict).

## Widgets

Built-in blocks: `Container`, `Columns`, `Heading`, `Text`, `Image`, `Button`, `Video`, `Divider`, `Icon`, `IconBox`, `Gallery`, `Accordion`, `Tabs`, `Testimonial`, `Pricing Table`, `Slider`, `Form`, `Spacer`.

All blocks support shared Style (spacing, size, typography, color, background, border, tablet/mobile overrides) and Advanced (element ID, CSS class, z-index, hide per device) settings. Rich text in the Text block is sanitized on the server; URLs and video embeds are validated.

## Public rendering

- `GET /pages/{slug}` renders the published version for a page (prefix configurable; scheduled pages become visible at their `published_at` time).
- Layout is `pagebuilder::layout`; styles use CSS variables from the Design settings (`--pb-color-primary`, `--pb-color-text`, `--pb-font-base`).
- SEO meta (title, description, social image) comes from the published page meta and emits meta description, Open Graph, and Twitter card tags.
- Design variables and page CSS are generated from the same style rules used in the editor.

## Forms

- The Form block renders a native HTML form posting to `POST /pages/forms/{slug}/{blockId}` (CSRF protected).
- Submissions are validated server-side, stored in `pb_form_submissions`, protected by a honeypot field and 10/minute per-IP rate limit, and optionally emailed to the configured address.
- Form pages bypass the public cache so validation errors and success messages work.

## Templates & design

- Templates modal: save current page as a template, apply starter or saved templates, delete, and export/import page JSON.
- STARTER templates live in `resources/templates/*.json` and are served by `GET /admin/pagebuilder/api/starter-templates`.
- Design modal edits global primary/text colors and base font family.

## Custom widgets

See [doc/custom-widgets.md](doc/custom-widgets.md) for the PHP + Blade widget API, server preview, and events.

## Development

```bash
cd pageforge
composer install
npm install
npm run build

vendor/bin/pest
```

After changing editor assets in the package, republish them in a host app:

```bash
php artisan pagebuilder:publish-assets
```

## License

MIT

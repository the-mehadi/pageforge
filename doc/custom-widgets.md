# Custom Widgets

You can add your own PageForge widget with a PHP class and a Blade view — no package code changes and no npm build required.

## 1. Create a widget class

Extend `Pageforge\PageBuilder\Widgets\Widget` and implement its methods:

```php
<?php

namespace App\PageBuilder\Widgets;

use Pageforge\PageBuilder\Widgets\Widget;

class PricingBadge extends Widget
{
    public function type(): string
    {
        return 'PricingBadge';
    }

    public function label(): string
    {
        return 'Pricing Badge';
    }

    public function category(): string
    {
        return 'My Widgets';
    }

    public function fields(): array
    {
        // These are Puck field definitions, passed to the editor as-is.
        return [
            'title' => [
                'type' => 'text',
                'label' => 'Title',
            ],
            'price' => [
                'type' => 'text',
                'label' => 'Price',
            ],
            'featured' => [
                'type' => 'radio',
                'label' => 'Featured',
                'options' => [
                    ['label' => 'No', 'value' => 'no'],
                    ['label' => 'Yes', 'value' => 'yes'],
                ],
            ],
        ];
    }

    public function defaultProps(): array
    {
        return [
            'title' => 'Starter',
            'price' => '$9',
            'featured' => 'no',
        ];
    }

    public function render(array $props)
    {
        return view('pagebuilder-custom.pricing-badge', ['props' => $props]);
    }

    // Optional: return different HTML for the editor canvas preview.
    public function preview(array $props)
    {
        return view('pagebuilder-custom.pricing-badge', ['props' => $props]);
    }
}
```

## 2. Create the Blade view

```blade
{{-- resources/views/pagebuilder-custom/pricing-badge.blade.php --}}
<div class="pricing-badge {{ ($props['featured'] ?? 'no') === 'yes' ? 'is-featured' : '' }}">
    <h3>{{ $props['title'] ?? '' }}</h3>
    <strong>{{ $props['price'] ?? '' }}</strong>
</div>
```

Content props are escaped by Blade; validate any URLs or HTML in your widget before outputting them.

## 3. Register the widget

Either add the class to `config/pagebuilder.php`:

```php
'widgets' => [
    \App\PageBuilder\Widgets\PricingBadge::class,
],
```

or register it at runtime from `AppServiceProvider::boot()`:

```php
use Pageforge\PageBuilder\Facades\PageBuilder;

PageBuilder::widget(\App\PageBuilder\Widgets\PricingBadge::class);
```

Refresh the editor. The widget appears in the `My Widgets` category; its fields feed the Puck settings panel, and the editor canvas renders the server preview endpoint (`POST /api/widgets/{type}/preview`).

Common `style` and `advanced` fields are added automatically to custom widgets in the editor, and the public renderer wraps them with the same element ID / CSS generation as built-in blocks.

## Events

Listen for lifecycle events if you need to clear your own caches or notify external systems:

- `Pageforge\PageBuilder\Events\PageSaved`
- `Pageforge\PageBuilder\Events\PagePublished`
- `Pageforge\PageBuilder\Events\PageUnpublished`

## Notes

- Field definitions use the same shape as Puck fields (`text`, `textarea`, `number`, `select`, `radio`, `checkbox`, `array`, `object`, `slot`, `external`, `custom`).
- `render()` receives the stored props including `id`, `style`, and `advanced`.
- Unknown block types in old page data are skipped on the public page instead of breaking the page.

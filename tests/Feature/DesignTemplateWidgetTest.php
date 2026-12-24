<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Facades\PageBuilder;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Template;
use Pageforge\PageBuilder\Widgets\Widget;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = (new User)->forceFill([
        'id' => 1,
        'name' => 'Admin',
        'email' => 'admin@example.com',
    ]);

    config()->set('pagebuilder.permissions.edit', fn () => true);
    config()->set('pagebuilder.permissions.publish', fn () => true);

    $this->actingAs($this->user);
});

it('creates, lists and deletes templates', function () {
    $data = [
        'root' => ['props' => []],
        'content' => [['type' => 'Heading', 'props' => ['id' => 'h1', 'text' => 'Hero']]],
    ];

    $this->postJson('/admin/pagebuilder/api/templates', ['name' => 'Landing', 'data' => $data])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Landing')
        ->assertJsonPath('data.slug', 'landing')
        ->assertJsonPath('data.data.content.0.type', 'Heading');

    $template = Template::query()->firstOrFail();

    $this->getJson('/admin/pagebuilder/api/templates')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Landing');

    $this->deleteJson("/admin/pagebuilder/api/templates/{$template->id}")->assertNoContent();

    expect(Template::query()->count())->toBe(0);
});

it('registers custom widgets, exposes definitions, previews and renders them publicly', function () {
    $widget = new class extends Widget
    {
        public function type(): string
        {
            return 'TestWidget';
        }

        public function label(): string
        {
            return 'Test Widget';
        }

        public function category(): string
        {
            return 'Custom Tools';
        }

        public function fields(): array
        {
            return [
                'text' => ['type' => 'text', 'label' => 'Text'],
            ];
        }

        public function defaultProps(): array
        {
            return ['text' => 'Hello'];
        }

        public function render(array $props): string
        {
            return '<div class="custom-widget">'.e($props['text'] ?? '').'</div>';
        }
    };

    PageBuilder::widget($widget);

    $this->getJson('/admin/pagebuilder/api/widgets')
        ->assertOk()
        ->assertJsonPath('data.0.type', 'TestWidget')
        ->assertJsonPath('data.0.label', 'Test Widget')
        ->assertJsonPath('data.0.category', 'Custom Tools')
        ->assertJsonPath('data.0.fields.text.type', 'text')
        ->assertJsonPath('data.0.defaultProps.text', 'Hello');

    $this->postJson('/admin/pagebuilder/api/widgets/TestWidget/preview', [
        'props' => ['text' => 'Preview text'],
    ])
        ->assertOk()
        ->assertJsonPath('html', '<div class="custom-widget">Preview text</div>');

    $data = [
        'root' => ['props' => []],
        'content' => [
            [
                'type' => 'TestWidget',
                'props' => ['id' => 'custom-1', 'text' => 'From public'],
            ],
        ],
    ];

    Page::create([
        'title' => 'Custom',
        'slug' => 'custom',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);

    $this->get('/pages/custom')
        ->assertOk()
        ->assertSee('custom-widget', false)
        ->assertSee('From public', false);
});

<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;

uses(RefreshDatabase::class);

it('runs the full editor api flow from create to publish and unpublish', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com']);
    config()->set('pagebuilder.permissions.edit', fn () => true);
    config()->set('pagebuilder.permissions.publish', fn () => true);
    $this->actingAs($user);

    $created = $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'E2E Page',
        'meta' => ['seo_title' => 'E2E SEO'],
    ])->assertCreated();

    $id = $created->json('data.id');
    $slug = $created->json('data.slug');

    expect($slug)->toBe('e2e-page');

    $this->putJson("/admin/pagebuilder/api/pages/{$id}", [
        'title' => 'E2E Page',
        'meta' => ['seo_title' => 'E2E SEO'],
        'data' => [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Container',
                    'props' => [
                        'id' => 'e2e-container',
                        'direction' => 'row',
                        'gap' => 12,
                        'items' => [
                            [
                                'type' => 'Text',
                                'props' => [
                                    'id' => 'e2e-text',
                                    'content' => '<p>End to end <strong>content</strong></p>',
                                    'alignment' => 'left',
                                    'style' => ['spacing' => ['padding' => '8px']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ])->assertOk();

    $this->postJson("/admin/pagebuilder/api/pages/{$id}/publish")->assertOk();

    $this->get("/pages/{$slug}")
        ->assertOk()
        ->assertSee('End to end', false)
        ->assertSee('<strong>content</strong>', false)
        ->assertSee('#pb-e2e-text{', false)
        ->assertSee('<title>E2E SEO</title>', false);

    $this->postJson("/admin/pagebuilder/api/pages/{$id}/unpublish")->assertOk();

    $this->get("/pages/{$slug}")->assertNotFound();
});

it('still renders old schema v1 page data without style or advanced props', function () {
    $oldData = [
        'root' => ['props' => []],
        'content' => [
            [
                'type' => 'Heading',
                'props' => ['id' => 'old-heading', 'text' => 'Legacy Heading', 'tag' => 'h2', 'color' => 'green', 'alignment' => 'left'],
            ],
            [
                'type' => 'Image',
                'props' => ['id' => 'old-image', 'src' => null, 'alt' => null, 'width' => 100, 'alignment' => 'center'],
            ],
        ],
    ];

    Page::create([
        'title' => 'Legacy',
        'slug' => 'legacy',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'schema_version' => 1,
        'data' => $oldData,
        'published_data' => $oldData,
    ]);

    $this->get('/pages/legacy')
        ->assertOk()
        ->assertSee('Legacy Heading', false)
        ->assertSee('No image', false);
});

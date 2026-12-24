<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Pageforge\PageBuilder\Models\Page;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = (new User)->forceFill([
        'id' => 1,
        'name' => 'Admin',
        'email' => 'admin@example.com',
    ]);

    config()->set('pagebuilder.permissions.edit', 'pagebuilder.edit');
    Gate::define('pagebuilder.edit', fn () => true);

    $this->actingAs($this->user);
});

it('blocks the editor when no permission is configured', function () {
    config()->set('pagebuilder.permissions.edit', null);

    $this->get('/admin/pagebuilder')->assertForbidden();
    $this->getJson('/admin/pagebuilder/api/pages')->assertForbidden();
});

it('serves the editor shell with edit permission', function () {
    $this->get('/admin/pagebuilder')->assertOk();
});

it('supports closure based permissions', function () {
    config()->set('pagebuilder.permissions.edit', fn ($user) => $user->id === 1);
    $this->getJson('/admin/pagebuilder/api/pages')->assertOk();

    config()->set('pagebuilder.permissions.edit', fn ($user) => false);
    $this->getJson('/admin/pagebuilder/api/pages')->assertForbidden();
});

it('lists pages', function () {
    Page::create(['title' => 'About Us', 'slug' => 'about-us']);

    $this->getJson('/admin/pagebuilder/api/pages')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'About Us');
});

it('creates a draft page with a generated slug', function () {
    $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'About Us',
    ])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'about-us')
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.schema_version', 1);

    $this->assertDatabaseHas('pb_pages', [
        'slug' => 'about-us',
        'status' => 'draft',
        'created_by' => 1,
    ]);
});

it('generates a unique slug when the title is already taken', function () {
    Page::create(['title' => 'About Us', 'slug' => 'about-us']);

    $this->postJson('/admin/pagebuilder/api/pages', ['title' => 'About Us'])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'about-us-2');
});

it('stores puck data and metadata', function () {
    $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'Home',
        'slug' => 'home',
        'data' => [
            'root' => ['props' => ['title' => 'Hello']],
            'content' => [
                ['type' => 'Heading', 'props' => ['id' => 'heading-1', 'text' => 'Hello']],
            ],
        ],
        'meta' => ['description' => 'Landing page'],
    ])
        ->assertCreated()
        ->assertJsonPath('data.puck.content.0.type', 'Heading')
        ->assertJsonPath('data.meta.description', 'Landing page');
});

it('stores nested container items', function () {
    $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'Nested',
        'data' => [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Container',
                    'props' => [
                        'id' => 'container-1',
                        'items' => [
                            ['type' => 'Heading', 'props' => ['id' => 'heading-1', 'text' => 'Inside']],
                            ['type' => 'Button', 'props' => ['id' => 'button-1', 'text' => 'Go']],
                        ],
                    ],
                ],
            ],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.puck.content.0.type', 'Container')
        ->assertJsonPath('data.puck.content.0.props.items.1.type', 'Button');

    $page = Page::where('slug', 'nested')->firstOrFail();

    expect($page->data['content'][0]['props']['items'])->toHaveCount(2);
});

it('validates the request payload', function () {
    $this->postJson('/admin/pagebuilder/api/pages', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('title');

    $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'Home',
        'slug' => 'invalid slug!',
    ])->assertUnprocessable()->assertJsonValidationErrors('slug');

    $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'Home',
        'data' => ['content' => [['props' => []]]],
    ])->assertUnprocessable()->assertJsonValidationErrors('data.content.0.type');
});

it('rejects duplicate slugs', function () {
    Page::create(['title' => 'About', 'slug' => 'about']);

    $this->postJson('/admin/pagebuilder/api/pages', [
        'title' => 'Another',
        'slug' => 'about',
    ])->assertUnprocessable()->assertJsonValidationErrors('slug');
});

it('shows a page', function () {
    $page = Page::create(['title' => 'About', 'slug' => 'about']);

    $this->getJson("/admin/pagebuilder/api/pages/{$page->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $page->id);
});

it('updates a page', function () {
    $page = Page::create(['title' => 'About', 'slug' => 'about']);

    $this->putJson("/admin/pagebuilder/api/pages/{$page->id}", [
        'title' => 'About Us',
        'data' => ['content' => []],
    ])
        ->assertOk()
        ->assertJsonPath('data.title', 'About Us')
        ->assertJsonPath('data.slug', 'about');

    $this->assertDatabaseHas('pb_pages', [
        'id' => $page->id,
        'title' => 'About Us',
        'updated_by' => 1,
    ]);
});

it('ignores its own slug when updating', function () {
    $page = Page::create(['title' => 'About', 'slug' => 'about']);

    $this->putJson("/admin/pagebuilder/api/pages/{$page->id}", [
        'title' => 'About',
        'slug' => 'about',
    ])
        ->assertOk()
        ->assertJsonPath('data.slug', 'about');
});

it('deletes a page', function () {
    $page = Page::create(['title' => 'About', 'slug' => 'about']);

    $this->deleteJson("/admin/pagebuilder/api/pages/{$page->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('pb_pages', ['id' => $page->id]);
});

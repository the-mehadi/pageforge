<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Models\Page;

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

it('publishes and unpublishes a page', function () {
    $data = [
        'root' => ['props' => []],
        'content' => [['type' => 'Heading', 'props' => ['id' => 'h1', 'text' => 'Published']]],
    ];

    $page = Page::create(['title' => 'Home', 'slug' => 'home', 'data' => $data]);

    $this->postJson("/admin/pagebuilder/api/pages/{$page->id}/publish")
        ->assertOk()
        ->assertJsonPath('data.status', 'published')
        ->assertJsonPath('data.public_url', url('/pages/home'));

    $page->refresh();

    expect($page->isPublished())->toBeTrue()
        ->and($page->published_data)->toBe($data);

    $this->postJson("/admin/pagebuilder/api/pages/{$page->id}/unpublish")
        ->assertOk()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.public_url', null);

    $page->refresh();

    expect($page->published_data)->toBeNull()
        ->and($page->published_at)->toBeNull();
});

it('schedules a page for a future time', function () {
    $page = Page::create([
        'title' => 'Soon',
        'slug' => 'soon',
        'data' => ['root' => ['props' => []], 'content' => [
            ['type' => 'Heading', 'props' => ['id' => 'soon-heading', 'text' => 'Scheduled content']],
        ]],
    ]);
    $future = now()->addDay()->startOfSecond();

    $this->postJson("/admin/pagebuilder/api/pages/{$page->id}/publish", [
        'scheduled_at' => $future->toIso8601String(),
    ])->assertOk()
        ->assertJsonPath('data.public_url', null);

    $page->refresh();

    expect($page->isScheduled())->toBeTrue()
        ->and($page->isPublished())->toBeFalse();

    $this->get('/pages/soon')->assertNotFound();

    $this->travelTo($future->addSecond());

    $this->get('/pages/soon')
        ->assertOk()
        ->assertSee('Scheduled content', false);
});

it('blocks publishing without publish permission', function () {
    config()->set('pagebuilder.permissions.publish', null);

    $page = Page::create(['title' => 'Home', 'slug' => 'home', 'data' => ['content' => []]]);

    $this->postJson("/admin/pagebuilder/api/pages/{$page->id}/publish")->assertForbidden();
});

it('creates revisions on data changes and restores them', function () {
    $page = Page::create(['title' => 'Home', 'slug' => 'home', 'data' => ['content' => []]]);

    $this->putJson("/admin/pagebuilder/api/pages/{$page->id}", [
        'title' => 'Home',
        'data' => ['content' => [['type' => 'Heading', 'props' => ['id' => 'h1', 'text' => 'Version 1']]]],
    ])->assertOk();

    $revision = $page->refresh()->revisions()->first();
    expect($revision)->not->toBeNull();

    $this->putJson("/admin/pagebuilder/api/pages/{$page->id}", [
        'title' => 'Home',
        'data' => ['content' => [['type' => 'Heading', 'props' => ['id' => 'h1', 'text' => 'Version 2']]]],
    ])->assertOk();

    $this->getJson("/admin/pagebuilder/api/pages/{$page->id}/revisions")
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'label', 'created_at']]]);

    $this->postJson("/admin/pagebuilder/api/pages/{$page->id}/revisions/{$revision->id}/restore")
        ->assertOk()
        ->assertJsonPath('data.puck.content.0.props.text', 'Version 1');
});

it('rejects stale updates with a conflict response', function () {
    $page = Page::create(['title' => 'Home', 'slug' => 'home', 'data' => ['content' => []]]);

    $stale = now()->subMinutes(5)->toIso8601String();

    $this->putJson("/admin/pagebuilder/api/pages/{$page->id}", [
        'title' => 'Home',
        'data' => ['content' => []],
        'expected_updated_at' => $stale,
    ])->assertStatus(409);

    $this->putJson("/admin/pagebuilder/api/pages/{$page->id}", [
        'title' => 'Home',
        'data' => ['content' => []],
        'expected_updated_at' => $page->updated_at->toIso8601String(),
    ])->assertOk();
});

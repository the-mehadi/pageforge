<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Models\Page;

uses(RefreshDatabase::class);

it('requires edit permission for the editor, its api and widget preview endpoint', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com']);
    config()->set('pagebuilder.permissions.edit', null);

    $this->actingAs($user);

    $this->get('/admin/pagebuilder')->assertForbidden();
    $this->get('/admin/pagebuilder?page=1')->assertForbidden();
    $this->getJson('/admin/pagebuilder/api/pages')->assertForbidden();
    $this->postJson('/admin/pagebuilder/api/widgets/TestWidget/preview', ['props' => []])->assertForbidden();
});

it('does not expose drafts or scheduled pages on their public urls', function () {
    Page::create([
        'title' => 'Draft',
        'slug' => 'draft',
        'data' => ['root' => ['props' => []], 'content' => [
            ['type' => 'Heading', 'props' => ['id' => 'draft-heading', 'text' => 'Secret draft']],
        ]],
    ]);

    $scheduled = Page::create([
        'title' => 'Scheduled',
        'slug' => 'scheduled',
        'data' => ['root' => ['props' => []], 'content' => [
            ['type' => 'Heading', 'props' => ['id' => 'scheduled-heading', 'text' => 'Scheduled secret']],
        ]],
    ]);
    $scheduled->publish(now()->addDay());

    $this->get('/pages/draft')
        ->assertNotFound()
        ->assertDontSee('Secret draft');

    $this->get('/pages/scheduled')
        ->assertNotFound()
        ->assertDontSee('Scheduled secret');
});

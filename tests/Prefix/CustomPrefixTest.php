<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Tests\CustomPrefixTestCase;

uses(CustomPrefixTestCase::class, RefreshDatabase::class);

it('registers public routes under the configured prefix', function () {
    expect(Route::has('pagebuilder.public.show'))->toBeTrue()
        ->and(route('pagebuilder.public.show', 'about'))->toEndWith('/site/about')
        ->and(route('pagebuilder.public.forms.submit', ['slug' => 'contact', 'blockId' => 'form-1']))
        ->toEndWith('/site/forms/contact/form-1');
});

it('serves pages, archive and form actions under the custom prefix', function () {
    $data = [
        'root' => ['props' => []],
        'content' => [
            ['type' => 'Heading', 'props' => ['id' => 'cp-heading', 'text' => 'Custom prefix heading']],
            [
                'type' => 'Form',
                'props' => [
                    'id' => 'cp-form',
                    'fields' => [['label' => 'Name', 'type' => 'text', 'required' => 'yes']],
                    'submitLabel' => 'Send',
                ],
            ],
        ],
    ];

    Page::create([
        'title' => 'About',
        'slug' => 'about',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);

    $this->get('/site/about')
        ->assertOk()
        ->assertSee('Custom prefix heading', false)
        ->assertSee(route('pagebuilder.public.forms.submit', ['slug' => 'about', 'blockId' => 'cp-form']), false);

    $this->get('/site')->assertOk();

    $this->get('/pages')->assertNotFound();
    $this->get('/pages/about')->assertNotFound();
});

it('uses the custom prefix in the editor public url', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com']);
    config()->set('pagebuilder.permissions.edit', 'pagebuilder.edit');
    config()->set('pagebuilder.permissions.publish', 'pagebuilder.publish');
    Gate::define('pagebuilder.edit', fn () => true);
    Gate::define('pagebuilder.publish', fn () => true);
    $this->actingAs($user);

    $page = Page::create(['title' => 'About', 'slug' => 'about', 'data' => ['content' => []]]);

    $this->postJson("/admin/pagebuilder/api/pages/{$page->id}/publish")
        ->assertOk()
        ->assertJsonPath('data.public_url', route('pagebuilder.public.show', 'about'));
});

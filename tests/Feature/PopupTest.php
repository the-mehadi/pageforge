<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Popup;

uses(RefreshDatabase::class);

function makePopupPage(string $slug): Page
{
    $data = ['root' => ['props' => []], 'content' => [[
        'type' => 'Heading',
        'props' => ['id' => 'popup-page-'.$slug, 'text' => 'Popup test page', 'tag' => 'h1', 'alignment' => 'left'],
    ]]];

    return Page::create([
        'title' => ucfirst($slug),
        'slug' => $slug,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);
}

it('renders matching popups on public pages with trigger data and script', function () {
    makePopupPage('promo');
    makePopupPage('other');

    Popup::create([
        'name' => 'Promo popup',
        'slug' => 'promo-popup',
        'data' => ['content' => [[
            'type' => 'Heading',
            'props' => ['id' => 'popup-h', 'text' => 'Special Offer', 'tag' => 'h2', 'alignment' => 'center'],
        ]]],
        'conditions' => ['match' => 'all', 'rules' => [['type' => 'page', 'value' => 'promo']]],
        'trigger_type' => 'delay',
        'trigger_value' => '1500',
        'priority' => 10,
        'is_active' => true,
    ]);

    $promo = $this->get('/pages/promo');

    $promo->assertOk()
        ->assertSee('data-pb-popup=', false)
        ->assertSee('data-trigger="delay"', false)
        ->assertSee('data-trigger-value="1500"', false)
        ->assertSee('Special Offer', false)
        ->assertSee('vendor/pagebuilder/pagebuilder-popups.js', false)
        ->assertSee('pb-popup__close', false);

    $this->get('/pages/other')
        ->assertOk()
        ->assertDontSee('data-pb-popup=', false)
        ->assertDontSee('Special Offer', false)
        ->assertDontSee('pagebuilder-popups.js', false);
});

it('ignores inactive popups and matches prefix conditions', function () {
    makePopupPage('docs-guide');
    makePopupPage('contact');

    Popup::create([
        'name' => 'Docs popup',
        'slug' => 'docs-popup',
        'data' => ['content' => [[
            'type' => 'Heading',
            'props' => ['id' => 'popup-docs', 'text' => 'Docs Tip', 'tag' => 'h2', 'alignment' => 'left'],
        ]]],
        'conditions' => ['match' => 'all', 'rules' => [['type' => 'prefix', 'value' => 'docs']]],
        'trigger_type' => 'scroll',
        'trigger_value' => '60',
        'is_active' => true,
    ]);

    Popup::create([
        'name' => 'Inactive popup',
        'slug' => 'inactive-popup',
        'data' => ['content' => [[
            'type' => 'Heading',
            'props' => ['id' => 'popup-inactive', 'text' => 'Never shown', 'tag' => 'h2', 'alignment' => 'left'],
        ]]],
        'conditions' => ['match' => 'all', 'rules' => [['type' => 'all', 'value' => '']]],
        'trigger_type' => 'page_load',
        'is_active' => false,
    ]);

    $this->get('/pages/docs-guide')->assertOk()->assertSee('Docs Tip', false)->assertSee('data-trigger="scroll"', false);
    $this->get('/pages/contact')->assertOk()->assertDontSee('Docs Tip', false)->assertDontSee('Never shown', false);
});

it('manages popups through the api and invalidates page cache', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com']);
    config()->set('pagebuilder.permissions.edit', fn () => true);
    $this->actingAs($user);

    makePopupPage('cached-popup');
    $this->get('/pages/cached-popup')->assertOk()->assertDontSee('API Popup Offer', false);

    $response = $this->postJson('/admin/pagebuilder/api/popups', [
        'name' => 'API Popup',
        'data' => ['content' => [[
            'type' => 'Heading',
            'props' => ['id' => 'api-popup-h', 'text' => 'API Popup Offer', 'tag' => 'h2', 'alignment' => 'center'],
        ]]],
        'conditions' => ['match' => 'all', 'rules' => []],
        'trigger_type' => 'exit_intent',
        'trigger_value' => null,
        'priority' => 15,
        'is_active' => true,
    ])->assertCreated()
        ->assertJsonPath('data.name', 'API Popup')
        ->assertJsonPath('data.slug', 'api-popup')
        ->assertJsonPath('data.trigger_type', 'exit_intent');

    $id = $response->json('data.id');

    $this->get('/pages/cached-popup')
        ->assertOk()
        ->assertSee('API Popup Offer', false)
        ->assertSee('data-trigger="exit_intent"', false);

    $this->putJson("/admin/pagebuilder/api/popups/{$id}", [
        'name' => 'API Popup Updated',
        'data' => ['content' => [[
            'type' => 'Heading',
            'props' => ['id' => 'api-popup-h', 'text' => 'API Popup Updated', 'tag' => 'h2', 'alignment' => 'center'],
        ]]],
        'conditions' => ['match' => 'all', 'rules' => []],
        'trigger_type' => 'click',
        'trigger_value' => '.open-button',
        'priority' => 15,
        'is_active' => true,
    ])->assertOk()->assertJsonPath('data.trigger_type', 'click');

    $this->get('/pages/cached-popup')
        ->assertOk()
        ->assertSee('API Popup Updated', false)
        ->assertSee('data-trigger="click"', false)
        ->assertSee('data-trigger-value=".open-button"', false)
        ->assertDontSee('API Popup Offer', false);

    $this->getJson('/admin/pagebuilder/api/popups')->assertOk()->assertJsonCount(1, 'data');

    $this->deleteJson("/admin/pagebuilder/api/popups/{$id}")->assertNoContent();

    $this->get('/pages/cached-popup')->assertOk()->assertDontSee('API Popup Updated', false);
});

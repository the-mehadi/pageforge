<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Facades\PageBuilder;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\ThemeTemplate;

uses(RefreshDatabase::class);

function headingBlock(string $id, string $text): array
{
    return [
        'type' => 'Heading',
        'props' => ['id' => $id, 'text' => $text, 'tag' => 'h2', 'alignment' => 'left'],
    ];
}

function makeThemePage(string $slug, string $text): Page
{
    $data = ['root' => ['props' => []], 'content' => [headingBlock('page-'.$slug, $text)]];

    return Page::create([
        'title' => ucfirst($slug),
        'slug' => $slug,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);
}

it('wraps pages with matching header, footer and single templates', function () {
    makeThemePage('home', 'Page body content');

    ThemeTemplate::create([
        'name' => 'Header',
        'type' => 'header',
        'data' => ['content' => [headingBlock('header-1', 'Site Header')]],
        'conditions' => ['match' => 'all', 'rules' => []],
        'priority' => 10,
        'is_active' => true,
    ]);

    ThemeTemplate::create([
        'name' => 'Footer',
        'type' => 'footer',
        'data' => ['content' => [headingBlock('footer-1', 'Site Footer')]],
        'priority' => 10,
        'is_active' => true,
    ]);

    ThemeTemplate::create([
        'name' => 'Single',
        'type' => 'single',
        'data' => ['content' => [
            headingBlock('single-title', 'Single Template Title'),
            ['type' => 'PageContent', 'props' => ['id' => 'content-slot']],
        ]],
        'priority' => 10,
        'is_active' => true,
    ]);

    $response = $this->get('/pages/home');

    $response->assertOk()
        ->assertSee('Site Header', false)
        ->assertSee('Single Template Title', false)
        ->assertSee('Page body content', false)
        ->assertSee('Site Footer', false);

    $html = $response->getContent();
    expect(strpos($html, 'Site Header'))->toBeLessThan(strpos($html, 'Page body content'))
        ->and(strpos($html, 'Page body content'))->toBeLessThan(strpos($html, 'Site Footer'));
});

it('resolves theme conditions by priority, page slug and prefix', function () {
    makeThemePage('about-us', 'About body');
    makeThemePage('blog-post', 'Blog body');
    makeThemePage('contact', 'Contact body');

    ThemeTemplate::create([
        'name' => 'Default header',
        'type' => 'header',
        'data' => ['content' => [headingBlock('h-default', 'DEFAULT HEADER')]],
        'conditions' => ['match' => 'all', 'rules' => []],
        'priority' => 10,
        'is_active' => true,
    ]);

    ThemeTemplate::create([
        'name' => 'About header',
        'type' => 'header',
        'data' => ['content' => [headingBlock('h-about', 'ABOUT HEADER')]],
        'conditions' => ['match' => 'all', 'rules' => [['type' => 'page', 'value' => 'about-us']]],
        'priority' => 20,
        'is_active' => true,
    ]);

    ThemeTemplate::create([
        'name' => 'Blog header',
        'type' => 'header',
        'data' => ['content' => [headingBlock('h-blog', 'BLOG HEADER')]],
        'conditions' => ['match' => 'all', 'rules' => [['type' => 'prefix', 'value' => 'blog']]],
        'priority' => 30,
        'is_active' => true,
    ]);

    ThemeTemplate::create([
        'name' => 'Inactive header',
        'type' => 'header',
        'data' => ['content' => [headingBlock('h-off', 'INACTIVE HEADER')]],
        'priority' => 100,
        'is_active' => false,
    ]);

    $this->get('/pages/about-us')->assertOk()->assertSee('ABOUT HEADER', false)->assertDontSee('DEFAULT HEADER', false);
    $this->get('/pages/blog-post')->assertOk()->assertSee('BLOG HEADER', false)->assertDontSee('ABOUT HEADER', false);
    $this->get('/pages/contact')->assertOk()->assertSee('DEFAULT HEADER', false)->assertDontSee('INACTIVE HEADER', false);
});

it('renders a custom 404 template with 404 status', function () {
    ThemeTemplate::create([
        'name' => 'Not found',
        'type' => 'not_found',
        'data' => ['content' => [headingBlock('nf-1', 'Custom missing page')]],
        'priority' => 10,
        'is_active' => true,
    ]);

    $this->get('/pages/does-not-exist')
        ->assertNotFound()
        ->assertSee('Custom missing page', false);
});

it('renders the archive route with a loop of published pages', function () {
    makeThemePage('first-post', 'First');
    makeThemePage('second-post', 'Second');
    Page::create([
        'title' => 'Draft Post',
        'slug' => 'draft-post',
        'status' => PageStatus::Draft,
        'data' => ['content' => []],
    ]);

    ThemeTemplate::create([
        'name' => 'Archive',
        'type' => 'archive',
        'data' => ['content' => [
            headingBlock('archive-title', 'All Pages'),
            ['type' => 'Loop', 'props' => ['id' => 'archive-loop', 'source' => 'pages', 'columns' => '2', 'showImage' => 'no', 'showExcerpt' => 'yes']],
        ]],
        'priority' => 10,
        'is_active' => true,
    ]);

    $this->get('/pages')
        ->assertOk()
        ->assertSee('All Pages', false)
        ->assertSee('First', false)
        ->assertSee('Second', false)
        ->assertDontSee('Draft Post', false);
});

it('supports custom dynamic data sources in loop blocks', function () {
    PageBuilder::dynamicData('news', 'Latest news', function (array $context = []) {
        return [
            ['title' => 'Custom News Item', 'url' => 'https://example.com/news', 'excerpt' => 'Custom excerpt', 'image' => ''],
        ];
    });

    makeThemePage('news-page', 'Body');

    $template = ThemeTemplate::create([
        'name' => 'News loop',
        'type' => 'single',
        'data' => ['content' => [
            ['type' => 'Loop', 'props' => ['id' => 'news-loop', 'source' => 'news', 'columns' => '1', 'showImage' => 'no', 'showExcerpt' => 'yes']],
            ['type' => 'PageContent', 'props' => ['id' => 'pc']],
        ]],
        'priority' => 10,
        'is_active' => true,
    ]);

    expect($template->type)->toBe('single');

    $this->get('/pages/news-page')
        ->assertOk()
        ->assertSee('Custom News Item', false)
        ->assertSee('Custom excerpt', false)
        ->assertSee('https://example.com/news', false)
        ->assertSee('Body', false);
});

it('manages theme templates through the api and invalidates page cache', function () {
    $user = (new User)->forceFill(['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com']);
    config()->set('pagebuilder.permissions.edit', fn () => true);
    $this->actingAs($user);

    makeThemePage('cached-page', 'Cached body');

    $this->get('/pages/cached-page')->assertOk()->assertDontSee('API Header', false);

    $response = $this->postJson('/admin/pagebuilder/api/theme-templates', [
        'name' => 'API Header',
        'type' => 'header',
        'priority' => 25,
        'is_active' => true,
        'data' => ['content' => [headingBlock('api-h', 'API Header')]],
        'conditions' => ['match' => 'all', 'rules' => []],
    ])->assertCreated()
        ->assertJsonPath('data.type', 'header')
        ->assertJsonPath('data.priority', 25);

    $id = $response->json('data.id');

    $this->get('/pages/cached-page')->assertOk()->assertSee('API Header', false);

    $this->putJson("/admin/pagebuilder/api/theme-templates/{$id}", [
        'name' => 'API Header Updated',
        'type' => 'header',
        'priority' => 25,
        'is_active' => true,
        'data' => ['content' => [headingBlock('api-h', 'API Header Updated')]],
        'conditions' => ['match' => 'all', 'rules' => []],
    ])->assertOk()->assertJsonPath('data.name', 'API Header Updated');

    $this->get('/pages/cached-page')->assertOk()->assertSee('API Header Updated', false);

    $this->getJson('/admin/pagebuilder/api/theme-templates')->assertOk()->assertJsonCount(1, 'data');

    $this->deleteJson("/admin/pagebuilder/api/theme-templates/{$id}")->assertNoContent();

    $this->get('/pages/cached-page')->assertOk()->assertDontSee('API Header Updated', false);
});

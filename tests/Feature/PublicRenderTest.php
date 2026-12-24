<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\Setting;
use Pageforge\PageBuilder\Support\BlockStyle;
use Pageforge\PageBuilder\Support\HtmlSanitizer;

uses(RefreshDatabase::class);

it('renders published pages with nested containers and generated style css', function () {
    $data = [
        'root' => ['props' => []],
        'content' => [
            [
                'type' => 'Heading',
                'props' => [
                    'id' => 'heading-1',
                    'text' => 'Hello <script>alert(1)</script>',
                    'tag' => 'h1',
                    'alignment' => 'center',
                    'color' => 'red',
                    'style' => [
                        'spacing' => ['margin' => '8px 0'],
                        'tablet' => ['typography' => ['fontSize' => '28px']],
                    ],
                    'advanced' => ['elementId' => 'hero-title', 'cssClass' => 'custom-title'],
                ],
            ],
            [
                'type' => 'Container',
                'props' => [
                    'id' => 'container-1',
                    'direction' => 'row',
                    'gap' => 20,
                    'items' => [
                        [
                            'type' => 'Text',
                            'props' => ['id' => 'text-1', 'content' => 'Inside container', 'alignment' => 'left'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'Video',
                'props' => [
                    'id' => 'video-1',
                    'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                    'ratio' => '16:9',
                    'lazy' => 'yes',
                ],
            ],
            [
                'type' => 'Image',
                'props' => [
                    'id' => 'image-1',
                    'src' => 'javascript:alert(1)',
                    'alt' => 'Bad image',
                    'width' => 50,
                    'link' => 'javascript:alert(1)',
                ],
            ],
        ],
    ];

    $page = Page::create([
        'title' => 'Landing',
        'slug' => 'landing',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);

    $response = $this->get('/pages/landing');

    $response->assertOk()
        ->assertSee('id="hero-title"', false)
        ->assertSee('custom-title', false)
        ->assertSee('#hero-title{', false)
        ->assertSee('#hero-title{margin:8px 0;}', false)
        ->assertSee('@media (max-width: 1024px){#hero-title{font-size:28px;}}', false)
        ->assertSee('Inside container', false)
        ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false)
        ->assertDontSee('javascript:alert', false)
        ->assertSee('No image', false);

    expect($page->isPublished())->toBeTrue();
});

it('returns 404 for draft and scheduled pages', function () {
    $draft = Page::create([
        'title' => 'Draft',
        'slug' => 'draft',
        'status' => PageStatus::Draft,
        'data' => ['content' => []],
    ]);

    $scheduled = Page::create([
        'title' => 'Soon',
        'slug' => 'soon',
        'data' => ['content' => []],
    ]);
    $scheduled->publish(now()->addDay());

    $this->get('/pages/draft')->assertNotFound();
    $this->get('/pages/soon')->assertNotFound();
    expect($scheduled->refresh()->isPublished())->toBeFalse();
    expect($scheduled->isScheduled())->toBeTrue();
});

it('keeps live content separate from draft edits until published again', function () {
    $old = ['root' => ['props' => []], 'content' => [['type' => 'Heading', 'props' => ['id' => 'h1', 'text' => 'Old title']]]];
    $new = ['root' => ['props' => []], 'content' => [['type' => 'Heading', 'props' => ['id' => 'h1', 'text' => 'New title']]]];

    $page = Page::create([
        'title' => 'Live',
        'slug' => 'live',
        'data' => $old,
        'status' => PageStatus::Draft,
    ]);
    $page->publish();

    $this->get('/pages/live')->assertOk()->assertSee('Old title')->assertDontSee('New title');

    $page->update(['data' => $new]);

    $this->get('/pages/live')->assertOk()->assertSee('Old title')->assertDontSee('New title');

    $page->refresh()->publish();

    $this->get('/pages/live')->assertOk()->assertSee('New title')->assertDontSee('Old title');

    $page->unpublish();

    $this->get('/pages/live')->assertNotFound();
});

it('generates sanitized responsive css and design variables', function () {
    $css = BlockStyle::css([
        'id' => 'block-1',
        'style' => [
            'spacing' => ['margin' => "8px;} body{display:none"],
            'color' => ['text' => 'red', 'link' => '#00f', 'hover' => '#00a'],
            'background' => ['gradient' => 'linear-gradient(90deg, #fff, #000)'],
            'border' => ['radius' => '8px'],
            'tablet' => ['size' => ['width' => '50%']],
            'mobile' => ['size' => ['width' => '100%']],
        ],
        'advanced' => [
            'elementId' => 'hero-1',
            'zIndex' => '5',
            'cssClass' => 'my-class extra',
            'hideMobile' => 'yes',
        ],
    ], 'Heading');

    expect($css)
        ->toContain('#hero-1{')
        ->toContain('margin:8px')
        ->toContain('color:red')
        ->toContain('#hero-1 a{color:#00f;}')
        ->toContain('#hero-1 a:hover{color:#00a;}')
        ->toContain('#hero-1{z-index:5;}')
        ->toContain('@media (max-width: 1024px){#hero-1{width:50%;}}')
        ->toContain('@media (max-width: 640px){#hero-1{width:100%;}}')
        ->toContain('@media (max-width: 640px){#hero-1{display:none !important;}}')
        ->not->toContain('body{display:none');

    expect(BlockStyle::elementId(['id' => 'abc', 'advanced' => ['elementId' => 'bad id;']], 'Heading'))->toBe('pb-abc')
        ->and(BlockStyle::elementId(['id' => 'abc', 'advanced' => ['elementId' => 'my-hero']], 'Heading'))->toBe('my-hero')
        ->and(BlockStyle::cssClass(['advanced' => ['cssClass' => 'foo bar! <script>']]))->toBe('foo bar script')
        ->and(BlockStyle::designCss(['colors' => ['primary' => '#ff0000', 'text' => '#111111'], 'fonts' => ['base' => 'Inter, sans-serif']]))
        ->toBe(':root{--pb-color-primary:#ff0000;--pb-color-text:#111111;--pb-font-base:Inter, sans-serif;}');
});

it('sanitizes rich text content and keeps safe links', function () {
    $content = '<p>Hello <strong>world</strong><script>alert(1)</script> <a href="javascript:alert(1)" onclick="x()">bad</a> <a href="https://example.com" target="_blank">good</a></p><iframe src="https://evil.test"></iframe><img src="x" onerror="alert(1)">';

    $data = [
        'root' => ['props' => []],
        'content' => [
            [
                'type' => 'Text',
                'props' => ['id' => 'text-rich', 'content' => $content, 'alignment' => 'left'],
            ],
        ],
    ];

    Page::create([
        'title' => 'Rich',
        'slug' => 'rich',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);

    $this->get('/pages/rich')
        ->assertOk()
        ->assertSee('<p>Hello <strong>world</strong>', false)
        ->assertSee('<a href="https://example.com" target="_blank" rel="noopener noreferrer">good</a>', false)
        ->assertSee('bad', false)
        ->assertDontSee('<script', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('onclick', false)
        ->assertDontSee('<iframe', false)
        ->assertDontSee('<img', false);

    expect(HtmlSanitizer::sanitize('<p>A</p><script>x</script><a href="/ok" onclick="bad">Link</a>'))
        ->toBe('<p>A</p><a href="/ok">Link</a>')
        ->and(HtmlSanitizer::sanitize('Plain & simple'))
        ->toBe('Plain &amp; simple');
});

it('emits design system variables in public pages and forgets cache on design save', function () {
    \Pageforge\PageBuilder\Models\Page::create([
        'title' => 'Styled',
        'slug' => 'styled',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => ['content' => []],
        'published_data' => ['content' => []],
    ]);

    $this->withoutMiddleware()
        ->putJson('/admin/pagebuilder/api/design', [
            'colors' => ['primary' => '#ff0000', 'text' => '#222222'],
            'fonts' => ['base' => 'Inter, sans-serif'],
        ])
        ->assertOk()
        ->assertJsonPath('data.colors.primary', '#ff0000');

    expect(Setting::getValue('design')['colors']['primary'])->toBe('#ff0000');

    $this->get('/pages/styled')
        ->assertOk()
        ->assertSee('--pb-color-primary:#ff0000', false)
        ->assertSee('--pb-font-base:Inter, sans-serif', false);
});

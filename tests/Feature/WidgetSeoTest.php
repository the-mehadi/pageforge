<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;

uses(RefreshDatabase::class);

it('renders the remaining widgets and nested columns', function () {
    $data = [
        'root' => ['props' => []],
        'content' => [
            [
                'type' => 'Columns',
                'props' => [
                    'id' => 'cols-1',
                    'count' => '2',
                    'gap' => 16,
                    'col1' => [
                        [
                            'type' => 'Heading',
                            'props' => [
                                'id' => 'col-heading',
                                'text' => 'Left column heading',
                                'tag' => 'h2',
                                'alignment' => 'left',
                                'style' => ['color' => ['text' => 'blue']],
                            ],
                        ],
                    ],
                    'col2' => [
                        [
                            'type' => 'Text',
                            'props' => ['id' => 'col-text', 'content' => '<p>Right column text</p>', 'alignment' => 'left'],
                        ],
                    ],
                    'col3' => [],
                    'col4' => [],
                    'style' => [],
                    'advanced' => [],
                ],
            ],
            [
                'type' => 'Accordion',
                'props' => [
                    'id' => 'accordion-1',
                    'items' => [
                        ['title' => 'First question', 'content' => 'First answer'],
                        ['title' => 'Second question', 'content' => 'Second answer'],
                    ],
                    'openFirst' => 'yes',
                ],
            ],
            [
                'type' => 'Tabs',
                'props' => [
                    'id' => 'tabs-1',
                    'items' => [
                        ['label' => 'Details', 'content' => 'Details content'],
                        ['label' => 'Shipping', 'content' => 'Shipping content'],
                    ],
                ],
            ],
            [
                'type' => 'Testimonial',
                'props' => [
                    'id' => 'testimonial-1',
                    'quote' => 'Great product!',
                    'author' => 'Jane Doe',
                    'role' => 'Designer',
                    'avatar' => 'https://example.com/avatar.jpg',
                ],
            ],
            [
                'type' => 'PricingTable',
                'props' => [
                    'id' => 'pricing-1',
                    'title' => 'Pro',
                    'price' => '$29',
                    'period' => 'month',
                    'features' => [['text' => 'Unlimited pages'], ['text' => 'Priority support']],
                    'buttonText' => 'Buy Pro',
                    'buttonLink' => 'https://example.com/buy',
                    'featured' => 'yes',
                ],
            ],
            [
                'type' => 'Slider',
                'props' => [
                    'id' => 'slider-1',
                    'items' => [
                        ['image' => 'https://example.com/slide.jpg', 'caption' => 'First slide'],
                    ],
                    'height' => 320,
                ],
            ],
        ],
    ];

    Page::create([
        'title' => 'Widgets',
        'slug' => 'widgets',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);

    $response = $this->get('/pages/widgets');

    $response->assertOk()
        ->assertSee('pb-columns--2', false)
        ->assertSee('pb-columns__col', false)
        ->assertSee('Left column heading', false)
        ->assertSee('Right column text', false)
        ->assertSee('#pb-col-heading{color:blue;}', false)
        ->assertSee('First question', false)
        ->assertSee('Second answer', false)
        ->assertSee('<summary class="pb-accordion__summary">First question</summary>', false)
        ->assertSee('Details content', false)
        ->assertSee('Shipping content', false)
        ->assertSee('Great product!', false)
        ->assertSee('Jane Doe', false)
        ->assertSee('https://example.com/avatar.jpg', false)
        ->assertSee('Unlimited pages', false)
        ->assertSee('https://example.com/buy', false)
        ->assertSee('pb-pricing--featured', false)
        ->assertSee('https://example.com/slide.jpg', false)
        ->assertSee('First slide', false)
        ->assertSee('--pb-slider-height: 320px', false);
});

it('uses published seo metadata and keeps draft meta changes separate', function () {
    $data = ['root' => ['props' => []], 'content' => []];

    $page = Page::create([
        'title' => 'Draft Title',
        'slug' => 'seo-page',
        'data' => $data,
        'meta' => [
            'seo_title' => 'Live SEO Title',
            'description' => 'Live description',
            'og_image' => 'https://example.com/share.jpg',
        ],
    ]);

    $page->publish();

    $this->get('/pages/seo-page')
        ->assertOk()
        ->assertSee('<title>Live SEO Title</title>', false)
        ->assertSee('<meta name="description" content="Live description">', false)
        ->assertSee('<meta property="og:title" content="Live SEO Title">', false)
        ->assertSee('<meta property="og:description" content="Live description">', false)
        ->assertSee('<meta property="og:image" content="https://example.com/share.jpg">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    $page->update(['meta' => ['seo_title' => 'Draft SEO Title', 'description' => 'Draft description']]);

    $this->get('/pages/seo-page')
        ->assertOk()
        ->assertSee('<title>Live SEO Title</title>', false)
        ->assertDontSee('Draft SEO Title', false);

    $page->refresh()->publish();
    $page->refresh()->update(['meta' => ['seo_title' => 'Next SEO', 'og_image' => 'javascript:alert(1)']]);
    $page->refresh()->publish();

    $this->get('/pages/seo-page')
        ->assertOk()
        ->assertSee('<title>Next SEO</title>', false)
        ->assertDontSee('javascript:alert', false);
});

it('lists starter templates from package files', function () {
    $this->user = (new User)->forceFill([
        'id' => 1,
        'name' => 'Admin',
        'email' => 'admin@example.com',
    ]);
    config()->set('pagebuilder.permissions.edit', fn () => true);
    $this->actingAs($this->user);

    $response = $this->getJson('/admin/pagebuilder/api/starter-templates')->assertOk();

    $templates = $response->json('data');

    expect(count($templates))->toBeGreaterThanOrEqual(2);

    $slugs = array_column($templates, 'slug');
    expect($slugs)->toContain('landing-page', 'about-page');

    foreach ($templates as $template) {
        expect($template['data'])->toBeArray()
            ->and($template['data']['content'] ?? null)->toBeArray();
    }
});

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;

uses(RefreshDatabase::class);

it('wraps public content in the same page container used by the editor preview', function () {
    Page::create([
        'title' => 'Parity',
        'slug' => 'parity',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Heading',
                    'props' => ['id' => 'parity-heading', 'text' => 'Parity heading', 'tag' => 'h1'],
                ],
            ],
        ],
        'published_data' => [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Heading',
                    'props' => ['id' => 'parity-heading', 'text' => 'Parity heading', 'tag' => 'h1'],
                ],
            ],
        ],
    ]);

    $this->get('/pages/parity')
        ->assertOk()
        ->assertSee('<div class="pb-page">', false)
        ->assertSee('Parity heading', false);
});

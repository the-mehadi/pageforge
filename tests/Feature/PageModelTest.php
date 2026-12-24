<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Models\PageRevision;

uses(RefreshDatabase::class);

it('casts page attributes', function () {
    $page = Page::create([
        'title' => 'Home',
        'slug' => 'home',
        'status' => PageStatus::Draft,
        'data' => ['content' => []],
        'meta' => ['description' => 'Hello'],
    ])->refresh();

    expect($page->status)->toBe(PageStatus::Draft)
        ->and($page->data)->toBe(['content' => []])
        ->and($page->meta)->toBe(['description' => 'Hello'])
        ->and($page->schema_version)->toBe(1);
});

it('reports whether a page is published', function () {
    $draft = new Page(['status' => PageStatus::Draft]);
    $published = new Page([
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    expect($draft->isPublished())->toBeFalse()
        ->and($published->isPublished())->toBeTrue();
});

it('scopes to published pages', function () {
    Page::create(['title' => 'Draft', 'slug' => 'draft']);
    Page::create([
        'title' => 'Live',
        'slug' => 'live',
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    expect(Page::published()->pluck('slug')->all())->toBe(['live']);
});

it('has revisions', function () {
    $page = Page::create(['title' => 'Home', 'slug' => 'home']);

    $page->revisions()->create([
        'data' => ['content' => []],
        'schema_version' => 1,
        'created_by' => 1,
    ]);

    expect($page->revisions)->toHaveCount(1)
        ->and($page->revisions->first())->toBeInstanceOf(PageRevision::class);
});

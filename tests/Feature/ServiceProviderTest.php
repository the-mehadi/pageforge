<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('merges the package configuration', function () {
    expect(config('pagebuilder.editor.prefix'))->toBe('admin/pagebuilder')
        ->and(config('pagebuilder.public.prefix'))->toBe('pages')
        ->and(config('pagebuilder.schema_version'))->toBe(1);
});

it('registers the pagebuilder view namespace', function () {
    expect(view()->getFinder()->getHints())->toHaveKey('pagebuilder');
});

it('runs the package migrations', function () {
    expect(Schema::hasTable('pb_pages'))->toBeTrue()
        ->and(Schema::hasTable('pb_page_revisions'))->toBeTrue()
        ->and(Schema::hasTable('pb_templates'))->toBeTrue()
        ->and(Schema::hasTable('pb_media'))->toBeTrue();
});

it('serves the editor shell route', function () {
    $this->withoutMiddleware()
        ->get('/admin/pagebuilder')
        ->assertOk()
        ->assertSee('id="pagebuilder-editor"', false)
        ->assertSee('vendor/pagebuilder/pagebuilder-editor.js', false)
        ->assertSee('vendor/pagebuilder/pagebuilder-editor.css', false);
});

it('registers the artisan commands', function () {
    $this->artisan('pagebuilder:install', ['--force' => false])
        ->expectsOutput('PageForge installed. Run `php artisan migrate` to create the tables.')
        ->assertSuccessful();
});

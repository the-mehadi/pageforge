<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pageforge\PageBuilder\Models\Media;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');

    $this->user = (new User)->forceFill([
        'id' => 1,
        'name' => 'Admin',
        'email' => 'admin@example.com',
    ]);

    config()->set('pagebuilder.permissions.edit', fn () => true);

    $this->actingAs($this->user);
});

it('uploads, lists, searches, updates and deletes media', function () {
    $file = UploadedFile::fake()->image('photo.png', 200, 100)->size(50);

    $response = $this->post('/admin/pagebuilder/api/media', [
        'file' => $file,
        'alt' => 'A sample image',
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.filename', 'photo.png')
        ->assertJsonPath('data.alt', 'A sample image')
        ->assertJsonPath('data.width', 200)
        ->assertJsonPath('data.height', 100);

    $media = Media::query()->firstOrFail();

    expect(Storage::disk('public')->exists($media->path))->toBeTrue();

    $this->getJson('/admin/pagebuilder/api/media?q=sample')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/admin/pagebuilder/api/media?q=missing')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->putJson("/admin/pagebuilder/api/media/{$media->id}", ['alt' => 'Updated alt'])
        ->assertOk()
        ->assertJsonPath('data.alt', 'Updated alt');

    $this->deleteJson("/admin/pagebuilder/api/media/{$media->id}")->assertNoContent();

    expect(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->exists($media->path))->toBeFalse();
});

it('rejects disallowed file types', function () {
    $file = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');

    $this->post('/admin/pagebuilder/api/media', [
        'file' => $file,
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    expect(Media::query()->count())->toBe(0);
});

it('rejects oversized files', function () {
    config()->set('pagebuilder.media.max_size', 1);
    $file = UploadedFile::fake()->image('large.png', 100, 100)->size(2048);

    $this->post('/admin/pagebuilder/api/media', [
        'file' => $file,
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');
});

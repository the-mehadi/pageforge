<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Pageforge\PageBuilder\Enums\PageStatus;
use Pageforge\PageBuilder\Models\FormSubmission;
use Pageforge\PageBuilder\Models\Page;

uses(RefreshDatabase::class);

function makeFormPage(array $overrides = []): Page
{
    $data = [
        'root' => ['props' => []],
        'content' => [
            [
                'type' => 'Form',
                'props' => array_replace([
                    'id' => 'form-1',
                    'fields' => [
                        ['label' => 'Name', 'type' => 'text', 'required' => 'yes'],
                        ['label' => 'Email', 'type' => 'email', 'required' => 'yes'],
                        ['label' => 'Message', 'type' => 'textarea', 'required' => 'no'],
                    ],
                    'submitLabel' => 'Send',
                    'emailTo' => 'owner@example.com',
                    'successMessage' => 'Thanks!',
                ], $overrides),
            ],
        ],
    ];

    return Page::create([
        'title' => 'Contact',
        'slug' => 'contact',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'data' => $data,
        'published_data' => $data,
    ]);
}

it('stores valid form submissions and sends email', function () {
    Mail::fake();
    $page = makeFormPage();

    $this->from('/pages/contact')
        ->post('/pages/forms/contact/form-1', [
            'website' => '',
            'fields' => [
                'field_0' => 'Jane Doe',
                'field_1' => 'jane@example.com',
                'field_2' => 'Hello there',
            ],
        ])
        ->assertRedirect('/pages/contact')
        ->assertSessionHas('pagebuilder_form_success', 'Thanks!');

    $submission = FormSubmission::query()->firstOrFail();

    expect($submission->page_id)->toBe($page->id)
        ->and($submission->block_id)->toBe('form-1')
        ->and($submission->data['fields'][0])->toBe(['label' => 'Name', 'value' => 'Jane Doe'])
        ->and($submission->data['fields'][1])->toBe(['label' => 'Email', 'value' => 'jane@example.com']);
});

it('silently discards honeypot spam', function () {
    Mail::fake();
    makeFormPage();

    $this->from('/pages/contact')
        ->post('/pages/forms/contact/form-1', [
            'website' => 'http://spam.example',
            'fields' => [
                'field_0' => 'Bot',
                'field_1' => 'bot@example.com',
            ],
        ])
        ->assertRedirect('/pages/contact')
        ->assertSessionHas('pagebuilder_form_success');

    expect(FormSubmission::query()->count())->toBe(0);
});

it('validates required fields and unknown forms', function () {
    Mail::fake();
    makeFormPage();

    $this->from('/pages/contact')
        ->post('/pages/forms/contact/form-1', [
            'fields' => ['field_1' => 'jane@example.com'],
        ])
        ->assertSessionHasErrors('fields.field_0');

    $this->post('/pages/forms/contact/form-1', [
        'fields' => ['field_0' => 'Jane', 'field_1' => 'not-an-email'],
    ])->assertSessionHasErrors('fields.field_1');

    expect(FormSubmission::query()->count())->toBe(0);

    $this->post('/pages/forms/contact/missing-form', [
        'fields' => ['field_0' => 'Jane', 'field_1' => 'jane@example.com'],
    ])->assertNotFound();

    $this->post('/pages/forms/missing-page/form-1', [
        'fields' => ['field_0' => 'Jane', 'field_1' => 'jane@example.com'],
    ])->assertNotFound();
});

it('renders form pages fresh instead of caching them', function () {
    $page = makeFormPage();

    $this->get('/pages/contact')
        ->assertOk()
        ->assertSee('action="'.route('pagebuilder.public.forms.submit', ['slug' => 'contact', 'blockId' => 'form-1']).'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="website"', false);

    expect(Cache::store(config('pagebuilder.cache.store'))->get($page->refresh()->cacheKey()))->toBeNull();
});

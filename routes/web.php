<?php

use Illuminate\Support\Facades\Route;
use Pageforge\PageBuilder\Http\Controllers\Admin\DesignController;
use Pageforge\PageBuilder\Http\Controllers\Admin\MediaController;
use Pageforge\PageBuilder\Http\Controllers\Admin\PageController;
use Pageforge\PageBuilder\Http\Controllers\Admin\PopupController;
use Pageforge\PageBuilder\Http\Controllers\Admin\RevisionController;
use Pageforge\PageBuilder\Http\Controllers\Admin\TemplateController;
use Pageforge\PageBuilder\Http\Controllers\Admin\ThemeController;
use Pageforge\PageBuilder\Http\Controllers\Admin\WidgetController;
use Pageforge\PageBuilder\Http\Controllers\PublicArchiveController;
use Pageforge\PageBuilder\Http\Controllers\PublicFormController;
use Pageforge\PageBuilder\Http\Controllers\PublicPageController;

Route::domain(config('pagebuilder.editor.domain'))
    ->prefix(config('pagebuilder.editor.prefix'))
    ->middleware(config('pagebuilder.editor.middleware'))
    ->name('pagebuilder.')
    ->group(function () {
        Route::middleware('pagebuilder.authorize:edit')->group(function () {
            Route::get('/', fn () => view('pagebuilder::editor'))->name('editor');

            Route::prefix('api')->name('api.')->group(function () {
                Route::apiResource('pages', PageController::class);

                Route::get('pages/{page}/revisions', [RevisionController::class, 'index'])
                    ->name('pages.revisions.index');
                Route::post('pages/{page}/revisions/{revision}/restore', [RevisionController::class, 'restore'])
                    ->name('pages.revisions.restore');

                Route::middleware('pagebuilder.authorize:publish')->group(function () {
                    Route::post('pages/{page}/publish', [PageController::class, 'publish'])
                        ->name('pages.publish');
                    Route::post('pages/{page}/unpublish', [PageController::class, 'unpublish'])
                        ->name('pages.unpublish');
                });

                Route::apiResource('media', MediaController::class)
                    ->except(['show'])
                    ->parameters(['media' => 'media']);
                Route::get('design', [DesignController::class, 'show'])->name('design.show');
                Route::put('design', [DesignController::class, 'update'])->name('design.update');
                Route::apiResource('templates', TemplateController::class)->except(['show']);
                Route::get('starter-templates', [TemplateController::class, 'starters'])
                    ->name('starter-templates.index');

                Route::apiResource('theme-templates', ThemeController::class)
                    ->parameters(['theme-templates' => 'themeTemplate']);
                Route::apiResource('popups', PopupController::class);

                Route::get('widgets', [WidgetController::class, 'index'])->name('widgets.index');
                Route::post('widgets/{type}/preview', [WidgetController::class, 'preview'])->name('widgets.preview');
            });
        });
    });

if (config('pagebuilder.public.enabled')) {
    Route::domain(config('pagebuilder.public.domain'))
        ->prefix(config('pagebuilder.public.prefix'))
        ->middleware(config('pagebuilder.public.middleware'))
        ->name('pagebuilder.public.')
        ->group(function () {
            Route::get('/', [PublicArchiveController::class, 'show'])->name('archive');
            Route::get('/{slug}', [PublicPageController::class, 'show'])->name('show');
            Route::post('/forms/{slug}/{blockId}', [PublicFormController::class, 'submit'])
                ->name('forms.submit');
        });
}

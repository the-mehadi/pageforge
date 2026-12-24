<?php

use Illuminate\Support\Facades\Route;
use Pageforge\PageBuilder\Http\Controllers\Admin\PageController;

Route::domain(config('pagebuilder.editor.domain'))
    ->prefix(config('pagebuilder.editor.prefix'))
    ->middleware(config('pagebuilder.editor.middleware'))
    ->name('pagebuilder.')
    ->group(function () {
        Route::middleware('pagebuilder.authorize:edit')->group(function () {
            Route::get('/', fn () => view('pagebuilder::editor'))->name('editor');

            Route::prefix('api')->name('api.')->group(function () {
                Route::apiResource('pages', PageController::class);
            });
        });
    });

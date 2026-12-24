<?php

namespace Pageforge\PageBuilder;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pageforge\PageBuilder\Console\InstallCommand;
use Pageforge\PageBuilder\Console\PublishAssetsCommand;
use Pageforge\PageBuilder\Http\Middleware\AuthorizePageBuilder;
use Pageforge\PageBuilder\Models\Page;
use Pageforge\PageBuilder\Support\BlockData;
use Pageforge\PageBuilder\Support\DynamicDataRegistry;
use Pageforge\PageBuilder\Widgets\WidgetRegistry;

class PageBuilderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pagebuilder.php', 'pagebuilder');

        $this->app->singleton(PageBuilder::class);
        $this->app->singleton(WidgetRegistry::class);
        $this->app->singleton(DynamicDataRegistry::class);
    }

    public function boot(): void
    {
        $this->app['router']->aliasMiddleware('pagebuilder.authorize', AuthorizePageBuilder::class);

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'pagebuilder');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $registry = $this->app->make(WidgetRegistry::class);

        foreach ((array) config('pagebuilder.widgets', []) as $widget) {
            $registry->register($widget);
        }

        $dynamic = $this->app->make(DynamicDataRegistry::class);
        $dynamic->register('pages', 'Published pages', function (array $context = []): array {
            return Page::query()
                ->published()
                ->latest('published_at')
                ->limit(24)
                ->get()
                ->map(function (Page $page): array {
                    $meta = $page->publishedMeta();
                    $url = Route::has('pagebuilder.public.show')
                        ? route('pagebuilder.public.show', $page->slug)
                        : url(config('pagebuilder.public.prefix', 'pages').'/'.$page->slug);

                    return [
                        'title' => $page->title,
                        'url' => $url,
                        'excerpt' => (string) ($meta['description'] ?? ''),
                        'image' => BlockData::mediaUrl($meta['og_image'] ?? null) ?? '',
                    ];
                })
                ->all();
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/pagebuilder.php' => config_path('pagebuilder.php'),
            ], 'pagebuilder-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/pagebuilder'),
            ], 'pagebuilder-views');

            if (is_dir(__DIR__.'/../public')) {
                $this->publishes([
                    __DIR__.'/../public' => public_path('vendor/pagebuilder'),
                ], 'pagebuilder-assets');
            }

            $this->commands([
                InstallCommand::class,
                PublishAssetsCommand::class,
            ]);
        }
    }
}

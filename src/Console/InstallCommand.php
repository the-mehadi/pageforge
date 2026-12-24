<?php

namespace Pageforge\PageBuilder\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'pagebuilder:install {--force : Overwrite existing files}';

    protected $description = 'Install PageForge: publish the config and editor assets';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->call('vendor:publish', [
            '--tag' => 'pagebuilder-config',
            '--force' => $force,
        ]);

        if (is_dir(__DIR__.'/../../public')) {
            $this->call('vendor:publish', [
                '--tag' => 'pagebuilder-assets',
                '--force' => true,
            ]);
        }

        $this->info('PageForge installed. Run `php artisan migrate` to create the tables.');

        return self::SUCCESS;
    }
}

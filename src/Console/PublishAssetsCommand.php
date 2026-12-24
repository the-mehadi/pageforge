<?php

namespace Pageforge\PageBuilder\Console;

use Illuminate\Console\Command;

class PublishAssetsCommand extends Command
{
    protected $signature = 'pagebuilder:publish-assets';

    protected $description = 'Publish the built PageForge editor assets';

    public function handle(): int
    {
        if (! is_dir(__DIR__.'/../../public')) {
            $this->error('No built editor assets found in the package.');

            return self::FAILURE;
        }

        $this->call('vendor:publish', [
            '--tag' => 'pagebuilder-assets',
            '--force' => true,
        ]);

        $this->info('PageForge editor assets published.');

        return self::SUCCESS;
    }
}

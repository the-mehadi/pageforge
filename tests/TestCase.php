<?php

namespace Pageforge\PageBuilder\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Pageforge\PageBuilder\PageBuilderServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            PageBuilderServiceProvider::class,
        ];
    }
}

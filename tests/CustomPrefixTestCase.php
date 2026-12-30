<?php

namespace Pageforge\PageBuilder\Tests;

class CustomPrefixTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('pagebuilder.public.prefix', 'site');
    }
}

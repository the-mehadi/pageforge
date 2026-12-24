<?php

namespace Pageforge\PageBuilder\Facades;

use Illuminate\Support\Facades\Facade;

class PageBuilder extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Pageforge\PageBuilder\PageBuilder::class;
    }
}

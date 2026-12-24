<?php

namespace Pageforge\PageBuilder\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pageforge\PageBuilder\Models\Page;

class PageUnpublished
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Page $page) {}
}

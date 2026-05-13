<?php

namespace App\Traits;

use App\Scopes\LatestFirstScope;

trait OrderByLatest
{
    /**
     * Boot the OrderByLatest trait.
     */
    protected static function bootOrderByLatest(): void
    {
        static::addGlobalScope(new LatestFirstScope());
    }
}
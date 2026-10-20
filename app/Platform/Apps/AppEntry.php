<?php

namespace App\Platform\Apps;

/**
 * What every app's entry class implements. The platform calls register() once per request after boot,
 * and the app uses the context to plug into events and other seams. It must not touch core classes
 * directly: everything an app needs is on the context.
 */
interface AppEntry
{
    public function register(AppContext $app): void;
}

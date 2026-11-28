<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Knuckles\Scribe\Scribe;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Scribe::normalizeEndpointUrlUsing(fn (string $url): string => $url);
        Scribe::instantiateFormRequestUsing(
            fn (string $class) => (new $class)->setUserResolver(
                fn () => (new User)->forceFill(['id' => 1])
            )
        );
    }
}

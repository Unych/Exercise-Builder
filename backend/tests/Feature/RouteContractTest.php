<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class RouteContractTest extends TestCase
{
    public function test_public_route_and_middleware_inventory_has_not_changed(): void
    {
        Artisan::call('route:list', ['--json' => true]);
        $actual = collect(json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR))
            ->filter(fn ($route) => str_starts_with($route['uri'], 'api/'))
            ->map(fn ($route) => array_intersect_key($route, array_flip(['method', 'uri', 'action', 'middleware'])))
            ->values()->all();
        $expected = json_decode(file_get_contents(__DIR__.'/../Fixtures/api-routes.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(50, $actual);
        $this->assertEquals($expected, $actual);
    }
}

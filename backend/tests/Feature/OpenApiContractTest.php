<?php

namespace Tests\Feature;

use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class OpenApiContractTest extends TestCase
{
    public function test_documentation_covers_routes_access_and_current_request_contracts(): void
    {
        $schema = Yaml::parseFile(public_path('docs/openapi.yaml'));
        $routes = json_decode(file_get_contents(base_path('tests/Fixtures/api-routes.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([['url' => '/', 'description' => 'Current API origin']], $schema['servers']);
        $ids = [];
        foreach ($routes as $route) {
            $method = strtolower(explode('|', $route['method'])[0]);
            $path = $schema['paths']['/'.$route['uri']] ?? [];
            $operation = $path[$method] ?? null;
            $this->assertNotNull($operation, $method.' '.$route['uri']);
            $protected = in_array('Illuminate\Auth\Middleware\Authenticate:sanctum', $route['middleware'], true);
            $this->assertSame($protected, ($operation['security'] ?? $schema['security']) !== []);
            $ids[] = $operation['operationId'];
            preg_match_all('/\{([^}]+)\}/', $route['uri'], $matches);
            $parameters = array_merge($path['parameters'] ?? [], $operation['parameters'] ?? []);
            foreach ($matches[1] as $name) {
                $this->assertCount(1, array_filter($parameters, fn ($p) => $p['in'] === 'path' && $p['name'] === $name && $p['required']));
            }
        }
        $this->assertCount(50, array_unique($ids));
        $this->assertArrayHasKey(403, $schema['paths']['/api/login']['post']['responses']);
        $this->assertArrayNotHasKey(401, $schema['paths']['/api/login']['post']['responses']);
        $chain = $schema['paths']['/api/admin/trainer-chains']['post']['requestBody']['content']['application/json']['schema'];
        $this->assertEqualsCanonicalizing(['name', 'trainers', 'grade_range_id', 'recommendation_ids'], $chain['required']);
        $this->assertSame('object', $chain['properties']['recommendation_ids']['type']);
        $this->assertArrayHasKey('multipart/form-data', $schema['paths']['/api/user/photo']['post']['requestBody']['content']);
        $export = $schema['paths']['/api/admin/statistics/trainer-chains/export']['get']['responses'][200]['content'];
        $this->assertArrayHasKey('text/csv', $export);
        $this->assertArrayHasKey('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $export);
        foreach ($schema['paths'] as $path) {
            if (isset($path['get'])) {
                $this->assertArrayNotHasKey('requestBody', $path['get']);
            }
        }
    }

    public function test_postman_and_html_include_all_documented_operations(): void
    {
        $collection = json_decode(file_get_contents(public_path('docs/collection.json')), true, flags: JSON_THROW_ON_ERROR);
        $html = file_get_contents(public_path('docs/index.html'));
        $requests = [];
        $walk = function (array $items) use (&$walk, &$requests): void {
            foreach ($items as $item) {
                if (isset($item['request'])) {
                    $requests[] = $item['request'];
                } else {
                    $walk($item['item']);
                }
            }
        };
        $walk($collection['item']);
        $this->assertCount(50, $requests);
        $this->assertStringContainsString('Exercise Builder API', $html);
        $this->assertStringContainsString('tryItOutBaseUrl = ""', $html);
        foreach (json_decode(file_get_contents(base_path('tests/Fixtures/api-routes.json')), true) as $route) {
            $this->assertStringContainsString($route['uri'], $html);
        }
    }
}

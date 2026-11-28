<?php

use Knuckles\Scribe\Config\Defaults;
use Knuckles\Scribe\Extracting\Strategies;

// Scribe does not retain numeric object keys or array size constraints.
$chainInputOverrides = [];
foreach (['post' => '/api/admin/trainer-chains', 'put' => '/api/admin/trainer-chains/{trainerChain}'] as $method => $path) {
    $prefix = 'paths.'.$path.'.'.$method.'.requestBody.content.application/json.schema.properties.';
    $chainInputOverrides[$prefix.'trainers.minItems'] = 1;
    $chainInputOverrides[$prefix.'recommendation_ids.minProperties'] = 3;
    $chainInputOverrides[$prefix.'recommendation_ids.maxProperties'] = 3;
    foreach (['1', '2', '3'] as $attempt) {
        $chainInputOverrides[$prefix.'recommendation_ids.properties.'.$attempt.'.minItems'] = 1;
    }
}

return [
    'title' => 'Exercise Builder API',
    'description' => 'Тренажёры, учебные цепочки, результаты и администрирование.',
    'intro_text' => <<<'HTML'
        Получите token через POST /api/login и передавайте его как Bearer token.
        Для admin-маршрутов нужна роль admin. Все примеры используют демонстрационные данные.
        <script src="/js/api-docs.js"></script>
        HTML,
    'base_url' => 'http://localhost:8091',
    'routes' => [[
        'match' => ['prefixes' => ['api/*'], 'domains' => ['*']],
        'include' => [],
        'exclude' => [],
    ]],
    'type' => 'static',
    'theme' => 'default',
    'static' => ['output_path' => 'public/docs'],
    'laravel' => ['add_routes' => false],
    'try_it_out' => ['enabled' => true, 'base_url' => '', 'use_csrf' => false],
    'auth' => [
        'enabled' => true,
        'default' => true,
        'in' => 'bearer',
        'name' => 'Authorization',
        'use_value' => null,
        'placeholder' => '{YOUR_AUTH_TOKEN}',
        'extra_info' => 'Используйте поле token из ответа POST /api/login.',
    ],
    'example_languages' => ['bash', 'javascript'],
    'postman' => [
        'enabled' => true,
        'overrides' => ['info._postman_id' => 'ba92afaf-4033-4a5f-bb98-51d92a4979d8'],
    ],
    'openapi' => [
        'enabled' => true,
        'version' => '3.0.3',
        'overrides' => [
            'servers' => [['url' => '/', 'description' => 'Current API origin']],
            ...$chainInputOverrides,
            // Scribe infers a generic binary download; this route supports two file formats.
            'paths./api/admin/statistics/trainer-chains/export.get.responses.200.content' => [
                'text/csv' => ['schema' => ['type' => 'string', 'format' => 'binary']],
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => [
                    'schema' => ['type' => 'string', 'format' => 'binary'],
                ],
            ],
        ],
    ],
    'groups' => ['default' => 'API', 'order' => []],
    'logo' => false,
    'last_updated' => '',
    'examples' => ['faker_seed' => 1234, 'models_source' => ['factoryMake']],
    'strategies' => [
        'metadata' => Defaults::METADATA_STRATEGIES,
        'headers' => [
            ...Defaults::HEADERS_STRATEGIES,
            Strategies\StaticData::withSettings(data: ['Accept' => 'application/json']),
        ],
        'urlParameters' => [Strategies\UrlParameters\GetFromUrlParamTag::class],
        'queryParameters' => Defaults::QUERY_PARAMETERS_STRATEGIES,
        'bodyParameters' => Defaults::BODY_PARAMETERS_STRATEGIES,
        // Документация не вызывает API и не создаёт записи в БД.
        'responses' => [
            Strategies\Responses\UseResponseTag::class,
            Strategies\Responses\UseResponseFileTag::class,
        ],
        'responseFields' => Defaults::RESPONSE_FIELDS_STRATEGIES,
    ],
    'database_connections_to_transact' => [],
];

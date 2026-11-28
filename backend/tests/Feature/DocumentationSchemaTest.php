<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Container\Container;
use Knuckles\Camel\Output\OutputEndpointData;
use Knuckles\Scribe\Tools\DocumentationConfig;
use Knuckles\Scribe\Writing\OpenApiSpecGenerators\BaseGenerator;
use Knuckles\Scribe\Writing\OpenAPISpecWriter;
use PHPUnit\Framework\TestCase;

class DocumentationSchemaTest extends TestCase
{
    public function test_native_generator_preserves_security_and_export_overrides(): void
    {
        $container = new Container;
        (new AppServiceProvider($container))->register();

        $this->assertSame(BaseGenerator::class, $container->makeWith(BaseGenerator::class, [
            'config' => new DocumentationConfig,
        ])::class);

        $endpoint = $this->endpoint([
            ['status' => 200, 'content' => '<<binary>> Export'],
        ]);
        $endpoint->uri = 'api/admin/statistics/trainer-chains/export';
        $endpoint->httpMethods = ['GET'];
        $endpoint->metadata->authenticated = true;
        $spec = $this->spec($endpoint);
        $this->assertSame('bearer', $spec['components']['securitySchemes']['default']['scheme']);
        $this->assertSame([['default' => []]], $spec['security']);
        $operation = $spec['paths']['/'.$endpoint->uri]['get'];
        $this->assertArrayNotHasKey('security', $operation);
        $content = $operation['responses'][200]['content'];
        $this->assertSame(['type' => 'string', 'format' => 'binary'], $content['text/csv']['schema']);
        $this->assertSame(['type' => 'string', 'format' => 'binary'], $content['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']['schema']);
    }

    private function endpoint(array $responses): OutputEndpointData
    {
        return new OutputEndpointData([
            'uri' => 'api/example',
            'httpMethods' => ['POST'],
            'metadata' => ['title' => 'Example', 'description' => ''],
            'responses' => $responses,
        ]);
    }

    private function spec(OutputEndpointData $endpoint): array
    {
        $previousContainer = Container::getInstance();
        $container = new Container;
        (new AppServiceProvider($container))->register();
        Container::setInstance($container);

        try {
            $config = new DocumentationConfig(require __DIR__.'/../../config/scribe.php');

            return (new OpenAPISpecWriter($config))->generateSpecContent([
                ['name' => 'Example', 'description' => '', 'endpoints' => [$endpoint]],
            ]);
        } finally {
            Container::setInstance($previousContainer);
        }
    }
}

<?php

namespace Fedale\AccessControlBundle\Tests\Bridge\Api\Provider;

use Fedale\AccessControlBundle\Bridge\Api\Exception\ApiRuleProviderException;
use Fedale\AccessControlBundle\Bridge\Api\Mapper\AccessRuleMapper;
use Fedale\AccessControlBundle\Bridge\Api\Provider\ApiRuleProvider;
use Fedale\AccessControlBundle\Dto\AccessRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[CoversClass(ApiRuleProvider::class)]
final class ApiRuleProviderTest extends TestCase
{
    public function testMapsSuccessfulResponseToAccessRules(): void
    {
        $provider = $this->makeProvider(new MockResponse(json_encode([
            $this->ruleData(id: 1, sort: 0),
            $this->ruleData(id: 2, sort: 1),
        ]), ['http_code' => 200]));

        $rules = iterator_to_array($provider->getRules());

        self::assertCount(2, $rules);
        self::assertContainsOnlyInstancesOf(AccessRule::class, $rules);
        self::assertSame(1, $rules[0]->id);
        self::assertSame(2, $rules[1]->id);
    }

    public function testFiltersOutInactiveRules(): void
    {
        $provider = $this->makeProvider(new MockResponse(json_encode([
            $this->ruleData(id: 1, active: true),
            $this->ruleData(id: 2, active: false),
        ]), ['http_code' => 200]));

        $rules = iterator_to_array($provider->getRules());

        self::assertCount(1, $rules);
        self::assertSame(1, $rules[0]->id);
    }

    public function testSortsRulesBySortAscending(): void
    {
        $provider = $this->makeProvider(new MockResponse(json_encode([
            $this->ruleData(id: 1, sort: 5),
            $this->ruleData(id: 2, sort: 1),
            $this->ruleData(id: 3, sort: 3),
        ]), ['http_code' => 200]));

        $rules = array_values(iterator_to_array($provider->getRules()));

        self::assertSame([2, 3, 1], array_map(static fn (AccessRule $r) => $r->id, $rules));
    }

    public function testThrowsOnNetworkFailure(): void
    {
        $provider = $this->makeProvider(new MockResponse('', ['error' => 'Could not resolve host.']));

        $this->expectException(ApiRuleProviderException::class);

        iterator_to_array($provider->getRules());
    }

    public function testThrowsOnNon2xxStatus(): void
    {
        $provider = $this->makeProvider(new MockResponse('Internal error', ['http_code' => 500]));

        $this->expectException(ApiRuleProviderException::class);
        $this->expectExceptionMessageMatches('/500/');

        iterator_to_array($provider->getRules());
    }

    public function testThrowsOnMalformedJsonBody(): void
    {
        $provider = $this->makeProvider(new MockResponse('not json{', ['http_code' => 200]));

        $this->expectException(ApiRuleProviderException::class);

        iterator_to_array($provider->getRules());
    }

    public function testThrowsOnUnexpectedPayloadShape(): void
    {
        $provider = $this->makeProvider(new MockResponse(json_encode(['foo' => 'bar']), ['http_code' => 200]));

        $this->expectException(ApiRuleProviderException::class);

        iterator_to_array($provider->getRules());
    }

    public function testThrowsOnMissingRequiredField(): void
    {
        $item = $this->ruleData();
        unset($item['path']);

        $provider = $this->makeProvider(new MockResponse(json_encode([$item]), ['http_code' => 200]));

        $this->expectException(ApiRuleProviderException::class);
        $this->expectExceptionMessageMatches('/path/');

        iterator_to_array($provider->getRules());
    }

    public function testInvalidRegexFromApiBubblesAsApiRuleProviderException(): void
    {
        $provider = $this->makeProvider(new MockResponse(json_encode([
            $this->ruleData(path: '('),
        ]), ['http_code' => 200]));

        try {
            iterator_to_array($provider->getRules());
            self::fail('Expected ApiRuleProviderException to be thrown.');
        } catch (ApiRuleProviderException $e) {
            self::assertInstanceOf(\InvalidArgumentException::class, $e->getPrevious());
        }
    }

    public function testSendsConfiguredAuthHeaderAndRequestsEndpointUnderBaseUri(): void
    {
        $seenUrl = null;
        $seenHeaders = null;

        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$seenUrl, &$seenHeaders) {
            $seenUrl = $url;
            $seenHeaders = $options['normalized_headers'] ?? [];

            return new MockResponse(json_encode([]), ['http_code' => 200]);
        });

        $provider = new ApiRuleProvider(
            httpClient: $client,
            mapper: new AccessRuleMapper(),
            baseUri: 'https://rules.example.test',
            endpoint: '/access-rules',
            authHeaderName: 'X-Api-Key',
            authHeaderValue: 'secret-token',
        );

        iterator_to_array($provider->getRules());

        self::assertSame('https://rules.example.test/access-rules', $seenUrl);
        self::assertArrayHasKey('x-api-key', $seenHeaders);
        self::assertStringContainsString('secret-token', $seenHeaders['x-api-key'][0]);
    }

    private function makeProvider(MockResponse $response): ApiRuleProvider
    {
        return new ApiRuleProvider(
            httpClient: new MockHttpClient($response),
            mapper: new AccessRuleMapper(),
            baseUri: 'https://rules.example.test',
            endpoint: '/access-rules',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function ruleData(
        int $id = 1,
        string $path = '^/',
        bool $active = true,
        int $sort = 0,
    ): array {
        return [
            'id' => $id,
            'name' => 'rule-' . $id,
            'reason' => null,
            'path' => $path,
            'host' => null,
            'roles' => [],
            'methods' => [],
            'ips' => [],
            'allow' => true,
            'sort' => $sort,
            'active' => $active,
        ];
    }
}

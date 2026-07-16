<?php

namespace Fedale\AccessControlBundle\Bridge\Api\Provider;

use Fedale\AccessControlBundle\Bridge\Api\Exception\ApiRuleProviderException;
use Fedale\AccessControlBundle\Bridge\Api\Mapper\AccessRuleMapper;
use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ApiRuleProvider implements RuleProviderInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly AccessRuleMapper $mapper,
        private readonly string $baseUri,
        private readonly string $endpoint = '/access-rules',
        private readonly ?string $authHeaderName = null,
        private readonly ?string $authHeaderValue = null,
        private readonly float $timeout = 5.0,
    ) {
    }

    /**
     * @return iterable<AccessRule>
     */
    public function getRules(): iterable
    {
        $url = $this->baseUri . $this->endpoint;
        $payload = $this->fetch($url);

        $rules = [];
        foreach ($payload as $item) {
            $rule = $this->mapper->map((array) $item);

            if ($rule->active) {
                $rules[] = $rule;
            }
        }

        // La sorgente non e' assunta pre-filtrata/ordinata come la query
        // Doctrine (WHERE active = true ORDER BY sort ASC): applichiamo lo
        // stesso comportamento lato client per non dipendere da un'API che
        // potrebbe ignorare parametri di filtro/ordinamento sconosciuti.
        usort($rules, static fn (AccessRule $a, AccessRule $b): int => $a->sort <=> $b->sort);

        yield from $rules;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetch(string $url): array
    {
        $headers = [];
        if (null !== $this->authHeaderName) {
            $headers[$this->authHeaderName] = $this->authHeaderValue;
        }

        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => $headers,
                'timeout' => $this->timeout,
            ]);

            $statusCode = $response->getStatusCode();
        } catch (TransportExceptionInterface $e) {
            throw ApiRuleProviderException::requestFailed($url, $e);
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            throw ApiRuleProviderException::unexpectedStatusCode($statusCode, $url);
        }

        try {
            $data = $response->toArray(false);
        } catch (DecodingExceptionInterface $e) {
            throw ApiRuleProviderException::malformedJson($url, $e);
        } catch (TransportExceptionInterface $e) {
            throw ApiRuleProviderException::requestFailed($url, $e);
        }

        if (!array_is_list($data)) {
            throw ApiRuleProviderException::unexpectedPayloadShape($url);
        }

        return $data;
    }
}

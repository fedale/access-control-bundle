<?php

namespace Fedale\AccessControlBundle\Bridge\Api\Exception;

/**
 * Single exception type for every failure mode of the API rule provider
 * (network error, unexpected status, malformed JSON, unexpected payload
 * shape, missing field, invalid rule), so callers can catch one class
 * regardless of where the failure originated. The original exception, when
 * any, stays available via getPrevious().
 */
final class ApiRuleProviderException extends \RuntimeException
{
    public static function requestFailed(string $endpoint, \Throwable $previous): self
    {
        return new self(sprintf('Access rule API request to "%s" failed: %s', $endpoint, $previous->getMessage()), previous: $previous);
    }

    public static function unexpectedStatusCode(int $statusCode, string $endpoint): self
    {
        return new self(sprintf('Access rule API request to "%s" returned unexpected status code %d.', $endpoint, $statusCode));
    }

    public static function malformedJson(string $endpoint, \Throwable $previous): self
    {
        return new self(sprintf('Access rule API response from "%s" is not valid JSON: %s', $endpoint, $previous->getMessage()), previous: $previous);
    }

    public static function unexpectedPayloadShape(string $endpoint): self
    {
        return new self(sprintf('Access rule API response from "%s" is not a list of rules.', $endpoint));
    }

    public static function missingField(string $field, mixed $id): self
    {
        return new self(sprintf('Access rule%s is missing required field "%s".', null !== $id ? sprintf(' "%s"', $id) : '', $field));
    }

    public static function invalidRule(\InvalidArgumentException $previous, mixed $id): self
    {
        return new self(sprintf('Access rule%s is invalid: %s', null !== $id ? sprintf(' "%s"', $id) : '', $previous->getMessage()), previous: $previous);
    }
}

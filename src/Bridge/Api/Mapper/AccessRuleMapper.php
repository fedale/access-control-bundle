<?php

namespace Fedale\AccessControlBundle\Bridge\Api\Mapper;

use Fedale\AccessControlBundle\Bridge\Api\Exception\ApiRuleProviderException;
use Fedale\AccessControlBundle\Dto\AccessRule;

final class AccessRuleMapper
{
    private const REQUIRED_FIELDS = ['id', 'name', 'path', 'roles', 'methods', 'ips', 'allow', 'sort', 'active'];

    /**
     * @param array<string, mixed> $item
     *
     * @throws ApiRuleProviderException when a required field is missing, or
     *                                   when the DTO rejects an invalid path/host regex
     */
    public function map(array $item): AccessRule
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            if (!array_key_exists($field, $item)) {
                throw ApiRuleProviderException::missingField($field, $item['id'] ?? null);
            }
        }

        try {
            return new AccessRule(
                id: (int) $item['id'],
                name: (string) $item['name'],
                reason: isset($item['reason']) ? (string) $item['reason'] : null,
                path: (string) $item['path'],
                host: isset($item['host']) ? (string) $item['host'] : null,
                roles: (array) $item['roles'],
                methods: (array) $item['methods'],
                ips: (array) $item['ips'],
                allow: (bool) $item['allow'],
                sort: (int) $item['sort'],
                active: (bool) $item['active'],
            );
        } catch (\InvalidArgumentException $e) {
            throw ApiRuleProviderException::invalidRule($e, $item['id'] ?? null);
        }
    }
}

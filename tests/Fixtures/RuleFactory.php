<?php

namespace Fedale\AccessControlBundle\Tests\Fixtures;

use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Dto\AccessRule;

trait RuleFactory
{
    private function makeRule(
        string $path = '^/',
        bool $allow = true,
        array $roles = [],
        array $methods = [],
        array $ips = [],
        ?string $host = null,
        int $sort = 0,
        int $id = 1,
    ): AccessRule {
        return new AccessRule(
            id: $id,
            name: 'rule-' . $id,
            reason: '',
            path: $path,
            host: $host,
            roles: $roles,
            methods: $methods,
            ips: $ips,
            allow: $allow,
            sort: $sort,
            active: true,
        );
    }

    private function makeConfig(
        bool $enabled = true,
        bool $anonymousAccess = true,
        string $superAdminRole = 'ROLE_SUPER_ADMIN',
        bool $defaultAllow = false,
        bool $cacheEnabled = false,
    ): AccessControlConfig {
        return new AccessControlConfig(
            enabled: $enabled,
            anonymousAccess: $anonymousAccess,
            superAdminRole: $superAdminRole,
            defaultAllow: $defaultAllow,
            cacheEnabled: $cacheEnabled,
        );
    }
}

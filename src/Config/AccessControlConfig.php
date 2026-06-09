<?php

final readonly class AccessControlConfig
{
    public function __construct(
        public bool $enabled,
        public bool $anonymousAccess,
        public string $superAdminRole,
        public bool $defaultAllow,
    ) {
    }
}

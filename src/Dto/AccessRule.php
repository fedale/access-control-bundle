<?php

namespace Fedale\AccessControlBundle\Dto;

final readonly class AccessRule
{
    public function __construct(
        public int $id,
        public string $name,
        public string $reason,
        public string $path,
        public ?string $host,
        public array $roles,
        public array $methods,
        public array $ips,
        public bool $allow,
        public int $sort,
        public bool $active,
    ) {
    }
}

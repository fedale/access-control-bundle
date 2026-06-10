<?php

namespace Fedale\AccessControlBundle\Dto;

final readonly class AccessRule
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $reason,
        public string $path,
        public ?string $host,
        public array $roles,
        public array $methods,
        public array $ips,
        public bool $allow,
        public int $sort,
        public bool $active,
    ) {
        // path e host sono espressioni regolari valutate dai RequestMatcher di
        // Symfony con delimitatore {}. Validiamo qui, al momento in cui la regola
        // nasce (qualunque sorgente: Doctrine, YAML, API), cosi un pattern
        // malformato fallisce subito con un messaggio chiaro invece di esplodere
        // con un warning preg oscuro a meta richiesta.
        self::assertValidPattern($path, $name, 'path');

        if (null !== $host) {
            self::assertValidPattern($host, $name, 'host');
        }
    }

    private static function assertValidPattern(
        string $pattern,
        string $rule,
        string $field,
    ): void {
        if (false === @preg_match('{' . $pattern . '}', '')) {
            throw new \InvalidArgumentException(sprintf(
                'Access rule "%s" has an invalid %s regular expression: %s',
                '' === $rule ? '(unnamed)' : $rule,
                $field,
                $pattern,
            ));
        }
    }
}

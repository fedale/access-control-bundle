<?php

namespace Fedale\AccessControlBundle\Cache;

use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Decorator PSR-6: memorizza l'elenco delle regole prodotte dal provider
 * sottostante in un pool di cache. Sorgente-agnostico (vale per Doctrine,
 * YAML, API, ...). Il pool e il TTL sono configurabili via YAML.
 */
final class CachedRuleProvider implements RuleProviderInterface
{
    public const CACHE_KEY = 'fedale_access_control.rules';

    public function __construct(
        private readonly RuleProviderInterface $inner,
        private readonly CacheItemPoolInterface $pool,
        private readonly ?int $ttl = null,
        private readonly string $key = self::CACHE_KEY,
    ) {
    }

    public function getRules(): iterable
    {
        $item = $this->pool->getItem($this->key);

        if ($item->isHit()) {
            return $item->get();
        }

        $rules = $this->materialize();

        $item->set($rules);

        if (null !== $this->ttl) {
            $item->expiresAfter($this->ttl);
        }

        $this->pool->save($item);

        return $rules;
    }

    /**
     * @return AccessRule[]
     */
    private function materialize(): array
    {
        $rules = [];

        foreach ($this->inner->getRules() as $rule) {
            $rules[] = $rule;
        }

        return $rules;
    }
}

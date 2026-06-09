<?php

namespace Fedale\AccessControlBundle\Tests\Cache;

use Fedale\AccessControlBundle\Cache\CachedRuleProvider;
use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[CoversClass(CachedRuleProvider::class)]
final class CachedRuleProviderTest extends TestCase
{
    use RuleFactory;

    public function testFetchesFromInnerOnMissThenServesFromCache(): void
    {
        $inner = $this->countingProvider($this->makeRule(path: '^/admin', id: 7));
        $cached = new CachedRuleProvider($inner, new ArrayAdapter());

        $first = $this->toArray($cached->getRules());
        $second = $this->toArray($cached->getRules());

        self::assertSame(1, $inner->calls, 'il provider sottostante va interrogato una sola volta');
        self::assertEquals($first, $second);
    }

    public function testPreservesRulesAcrossCacheRoundTrip(): void
    {
        $rule = $this->makeRule(path: '^/api', allow: false, roles: ['ROLE_X'], methods: ['GET'], id: 42);
        $cached = new CachedRuleProvider($this->countingProvider($rule), new ArrayAdapter());

        // primo accesso popola la cache, secondo legge il valore serializzato
        $cached->getRules();
        $fromCache = $this->toArray($cached->getRules());

        self::assertCount(1, $fromCache);
        $restored = $fromCache[0];
        self::assertSame(42, $restored->id);
        self::assertSame('^/api', $restored->path);
        self::assertFalse($restored->allow);
        self::assertSame(['ROLE_X'], $restored->roles);
        self::assertSame(['GET'], $restored->methods);
    }

    public function testStoresUnderTheConventionalKey(): void
    {
        $pool = new ArrayAdapter();
        $cached = new CachedRuleProvider($this->countingProvider($this->makeRule()), $pool);

        self::assertFalse($pool->hasItem(CachedRuleProvider::CACHE_KEY));

        $cached->getRules();

        self::assertTrue($pool->hasItem(CachedRuleProvider::CACHE_KEY));
    }

    private function countingProvider(AccessRule ...$rules): RuleProviderInterface
    {
        return new class($rules) implements RuleProviderInterface {
            public int $calls = 0;

            public function __construct(private readonly array $rules) {}

            public function getRules(): iterable
            {
                ++$this->calls;

                return $this->rules;
            }
        };
    }

    /** @return AccessRule[] */
    private function toArray(iterable $rules): array
    {
        return is_array($rules) ? $rules : iterator_to_array($rules);
    }
}

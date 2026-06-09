<?php

namespace Fedale\AccessControlBundle\Tests\Matcher;

use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Contract\RuleRequestMatcherInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Fedale\AccessControlBundle\Matcher\RuleMatcher;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(RuleMatcher::class)]
final class RuleMatcherTest extends TestCase
{
    use RuleFactory;

    public function testReturnsFirstMatchingRuleInProviderOrder(): void
    {
        $first = $this->makeRule(path: '^/a', id: 1);
        $second = $this->makeRule(path: '^/a', id: 2);

        // Il rule-matcher considera "match" qualunque regola: deve vincere la prima.
        $matcher = new RuleMatcher(
            $this->provider($first, $second),
            $this->alwaysMatches(),
        );

        self::assertSame($first, $matcher->match(Request::create('/a')));
    }

    public function testSkipsNonMatchingRules(): void
    {
        $skip = $this->makeRule(path: '^/skip', id: 1);
        $wanted = $this->makeRule(path: '^/wanted', id: 2);

        $ruleMatcher = $this->createMock(RuleRequestMatcherInterface::class);
        $ruleMatcher->method('matches')
            ->willReturnCallback(static fn(AccessRule $r): bool => $r->id === 2);

        $matcher = new RuleMatcher($this->provider($skip, $wanted), $ruleMatcher);

        self::assertSame($wanted, $matcher->match(Request::create('/wanted')));
    }

    public function testReturnsNullWhenNothingMatches(): void
    {
        $matcher = new RuleMatcher(
            $this->provider($this->makeRule()),
            $this->neverMatches(),
        );

        self::assertNull($matcher->match(Request::create('/whatever')));
    }

    private function provider(AccessRule ...$rules): RuleProviderInterface
    {
        return new class($rules) implements RuleProviderInterface {
            public function __construct(private readonly array $rules) {}
            public function getRules(): iterable { return $this->rules; }
        };
    }

    private function alwaysMatches(): RuleRequestMatcherInterface
    {
        $m = $this->createMock(RuleRequestMatcherInterface::class);
        $m->method('matches')->willReturn(true);

        return $m;
    }

    private function neverMatches(): RuleRequestMatcherInterface
    {
        $m = $this->createMock(RuleRequestMatcherInterface::class);
        $m->method('matches')->willReturn(false);

        return $m;
    }
}

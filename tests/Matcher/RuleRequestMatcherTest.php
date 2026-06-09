<?php

namespace Fedale\AccessControlBundle\Tests\Matcher;

use Fedale\AccessControlBundle\Matcher\RuleRequestMatcher;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(RuleRequestMatcher::class)]
final class RuleRequestMatcherTest extends TestCase
{
    use RuleFactory;

    private RuleRequestMatcher $matcher;

    protected function setUp(): void
    {
        $this->matcher = new RuleRequestMatcher();
    }

    public function testMatchesByPath(): void
    {
        $rule = $this->makeRule(path: '^/admin');

        self::assertTrue($this->matcher->matches($rule, Request::create('/admin/users')));
        self::assertFalse($this->matcher->matches($rule, Request::create('/public')));
    }

    public function testMethodIsAppliedOnlyWhenSet(): void
    {
        $getOnly = $this->makeRule(path: '^/x', methods: ['GET']);

        self::assertTrue($this->matcher->matches($getOnly, Request::create('/x', 'GET')));
        self::assertFalse($this->matcher->matches($getOnly, Request::create('/x', 'POST')));

        // methods vuoto => qualunque metodo passa
        $anyMethod = $this->makeRule(path: '^/x');
        self::assertTrue($this->matcher->matches($anyMethod, Request::create('/x', 'DELETE')));
    }

    public function testHostIsAppliedOnlyWhenSet(): void
    {
        $rule = $this->makeRule(path: '^/api', host: 'api\.example\.com');

        self::assertTrue($this->matcher->matches($rule, Request::create('http://api.example.com/api')));
        self::assertFalse($this->matcher->matches($rule, Request::create('http://other.com/api')));
    }

    public function testIpsAreAppliedOnlyWhenSet(): void
    {
        $rule = $this->makeRule(path: '^/', ips: ['10.0.0.0/8']);

        self::assertTrue($this->matcher->matches($rule, $this->requestFromIp('10.1.2.3')));
        self::assertFalse($this->matcher->matches($rule, $this->requestFromIp('192.168.0.1')));
    }

    public function testAllConditionsMustHold(): void
    {
        $rule = $this->makeRule(path: '^/api', methods: ['POST'], host: 'api\.example\.com');

        self::assertTrue($this->matcher->matches($rule, Request::create('http://api.example.com/api', 'POST')));
        // host ok ma metodo no
        self::assertFalse($this->matcher->matches($rule, Request::create('http://api.example.com/api', 'GET')));
    }

    private function requestFromIp(string $ip): Request
    {
        return Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => $ip]);
    }
}

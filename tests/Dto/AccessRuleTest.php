<?php

namespace Fedale\AccessControlBundle\Tests\Dto;

use Fedale\AccessControlBundle\Dto\AccessRule;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AccessRule::class)]
final class AccessRuleTest extends TestCase
{
    use RuleFactory;

    public function testAcceptsValidPatterns(): void
    {
        $rule = $this->makeRule(path: '^/admin', host: 'api\.example\.com');

        self::assertSame('^/admin', $rule->path);
        self::assertSame('api\.example\.com', $rule->host);
    }

    public function testRejectsMalformedPathRegex(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('invalid path regular expression');

        // parentesi non bilanciata
        $this->makeRule(path: '^/admin(');
    }

    public function testRejectsMalformedHostRegex(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('invalid host regular expression');

        $this->makeRule(path: '^/', host: '(unclosed');
    }

    public function testNullHostIsAllowed(): void
    {
        $rule = $this->makeRule(path: '^/', host: null);

        self::assertNull($rule->host);
    }

    public function testExceptionMessageNamesTheRule(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Access rule "rule-1"');

        $this->makeRule(path: '['); // classe di caratteri non chiusa
    }
}

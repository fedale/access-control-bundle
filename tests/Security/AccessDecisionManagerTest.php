<?php

namespace Fedale\AccessControlBundle\Tests\Security;

use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Contract\AccessMatcherInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Fedale\AccessControlBundle\Enum\AccessDecision;
use Fedale\AccessControlBundle\Security\AccessDecisionManager;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserInterface;

#[CoversClass(AccessDecisionManager::class)]
final class AccessDecisionManagerTest extends TestCase
{
    use RuleFactory;

    public function testDisabledAllowsEverythingWithoutMatching(): void
    {
        $matcher = $this->createMock(AccessMatcherInterface::class);
        $matcher->expects(self::never())->method('match');

        $manager = new AccessDecisionManager(
            $matcher,
            $this->security(),
            $this->makeConfig(enabled: false),
        );

        self::assertSame(AccessDecision::ALLOW, $manager->decide(Request::create('/')));
    }

    public function testSuperAdminBypassesRules(): void
    {
        $matcher = $this->createMock(AccessMatcherInterface::class);
        $matcher->expects(self::never())->method('match');

        $manager = new AccessDecisionManager(
            $matcher,
            $this->security(grantedRoles: ['ROLE_SUPER_ADMIN']),
            $this->makeConfig(),
        );

        self::assertSame(AccessDecision::ALLOW, $manager->decide(Request::create('/admin')));
    }

    public function testDenyRuleDenies(): void
    {
        $manager = $this->managerForRule($this->makeRule(allow: false));

        self::assertSame(AccessDecision::DENY, $manager->decide(Request::create('/')));
    }

    public function testAllowRuleWithoutRolesAllows(): void
    {
        $manager = $this->managerForRule($this->makeRule(allow: true, roles: []));

        self::assertSame(AccessDecision::ALLOW, $manager->decide(Request::create('/')));
    }

    public function testAllowRuleWithGrantedRoleAllows(): void
    {
        $manager = $this->managerForRule(
            $this->makeRule(allow: true, roles: ['ROLE_EDITOR']),
            grantedRoles: ['ROLE_EDITOR'],
        );

        self::assertSame(AccessDecision::ALLOW, $manager->decide(Request::create('/')));
    }

    public function testAllowRuleWithMissingRoleDenies(): void
    {
        $manager = $this->managerForRule(
            $this->makeRule(allow: true, roles: ['ROLE_EDITOR']),
            grantedRoles: [],
        );

        self::assertSame(AccessDecision::DENY, $manager->decide(Request::create('/')));
    }

    public function testNoRuleDeniesAnonymousWhenAnonymousAccessIsFalse(): void
    {
        $manager = $this->managerForRule(
            null,
            config: $this->makeConfig(anonymousAccess: false, defaultAllow: true),
            authenticated: false,
        );

        self::assertSame(AccessDecision::DENY, $manager->decide(Request::create('/')));
    }

    public function testNoRuleUsesDefaultAllowWhenAnonymousAccessIsTrue(): void
    {
        $allow = $this->managerForRule(null, config: $this->makeConfig(anonymousAccess: true, defaultAllow: true));
        self::assertSame(AccessDecision::ALLOW, $allow->decide(Request::create('/')));

        $deny = $this->managerForRule(null, config: $this->makeConfig(anonymousAccess: true, defaultAllow: false));
        self::assertSame(AccessDecision::DENY, $deny->decide(Request::create('/')));
    }

    public function testNoRuleAppliesDefaultPolicyForAuthenticatedUserEvenIfAnonymousAccessFalse(): void
    {
        $manager = $this->managerForRule(
            null,
            config: $this->makeConfig(anonymousAccess: false, defaultAllow: true),
            authenticated: true,
        );

        self::assertSame(AccessDecision::ALLOW, $manager->decide(Request::create('/')));
    }

    private function managerForRule(
        ?AccessRule $rule,
        array $grantedRoles = [],
        ?AccessControlConfig $config = null,
        bool $authenticated = false,
    ): AccessDecisionManager {
        $matcher = $this->createMock(AccessMatcherInterface::class);
        $matcher->method('match')->willReturn($rule);

        return new AccessDecisionManager(
            $matcher,
            $this->security($grantedRoles, $authenticated),
            $config ?? $this->makeConfig(),
        );
    }

    private function security(array $grantedRoles = [], bool $authenticated = false): Security
    {
        $security = $this->createMock(Security::class);
        $security->method('isGranted')
            ->willReturnCallback(static fn(mixed $attr): bool => in_array($attr, $grantedRoles, true));
        $security->method('getUser')
            ->willReturn($authenticated ? $this->createMock(UserInterface::class) : null);

        return $security;
    }
}

<?php

namespace Fedale\AccessControlBundle\Tests\DependencyInjection;

use Fedale\AccessControlBundle\Bridge\Api\Mapper\AccessRuleMapper;
use Fedale\AccessControlBundle\Bridge\Api\Provider\ApiRuleProvider;
use Fedale\AccessControlBundle\Bridge\Doctrine\Provider\DoctrineRuleProvider;
use Fedale\AccessControlBundle\Cache\CachedRuleProvider;
use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Contract\AccessDecisionManagerInterface;
use Fedale\AccessControlBundle\Contract\AccessMatcherInterface;
use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Contract\RuleRequestMatcherInterface;
use Fedale\AccessControlBundle\FedaleAccessControlBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[CoversClass(FedaleAccessControlBundle::class)]
final class BundleExtensionTest extends TestCase
{
    public function testConfigArgumentsFromDefaults(): void
    {
        $container = $this->load([]);

        // enabled, anonymousAccess, superAdminRole, defaultAllow(deny=false)
        self::assertSame(
            [true, false, 'ROLE_SUPER_ADMIN', false],
            $container->getDefinition(AccessControlConfig::class)->getArguments(),
        );
    }

    public function testDefaultPolicyAllowReflectedInConfig(): void
    {
        $container = $this->load(['default_policy' => 'allow']);

        $args = $container->getDefinition(AccessControlConfig::class)->getArguments();

        self::assertTrue($args[3], 'defaultAllow');
    }

    public function testDoctrineIsTheDefaultInnerProvider(): void
    {
        // cache off => l'alias punta direttamente al provider concreto
        $container = $this->load(['cache' => ['enabled' => false]]);

        self::assertSame(
            DoctrineRuleProvider::class,
            (string) $container->getAlias(RuleProviderInterface::class),
        );
    }

    public function testCustomProviderReplacesInnerAndSkipsDoctrine(): void
    {
        $container = $this->load(['provider' => 'app.my_rule_provider', 'cache' => ['enabled' => false]]);

        self::assertSame(
            'app.my_rule_provider',
            (string) $container->getAlias(RuleProviderInterface::class),
        );
        self::assertFalse($container->hasDefinition(DoctrineRuleProvider::class));
    }

    public function testCacheEnabledWrapsInnerProviderWithCachedDecorator(): void
    {
        $container = $this->load([]);

        self::assertSame(
            CachedRuleProvider::class,
            (string) $container->getAlias(RuleProviderInterface::class),
        );

        $args = $container->getDefinition(CachedRuleProvider::class)->getArguments();

        self::assertSame(DoctrineRuleProvider::class, (string) $args[0], 'inner provider');
        self::assertSame('cache.app', (string) $args[1], 'pool di default');
        self::assertNull($args[2], 'ttl di default');
    }

    public function testCachePoolAndTtlAreConfigurable(): void
    {
        $container = $this->load([
            'provider' => 'app.my_rule_provider',
            'cache' => ['enabled' => true, 'pool' => 'app.my_pool', 'ttl' => 3600],
        ]);

        $args = $container->getDefinition(CachedRuleProvider::class)->getArguments();

        self::assertSame('app.my_rule_provider', (string) $args[0], 'inner provider custom');
        self::assertSame('app.my_pool', (string) $args[1]);
        self::assertSame(3600, $args[2]);
    }

    public function testApiProviderWiresApiRuleProviderAndSkipsDoctrine(): void
    {
        $container = $this->load([
            'provider' => 'api',
            'api' => ['base_uri' => 'https://rules.example.test'],
            'cache' => ['enabled' => false],
        ]);

        self::assertSame(
            ApiRuleProvider::class,
            (string) $container->getAlias(RuleProviderInterface::class),
        );
        self::assertFalse($container->hasDefinition(DoctrineRuleProvider::class));
    }

    public function testApiProviderArgumentsAreConfigurable(): void
    {
        $container = $this->load([
            'provider' => 'api',
            'api' => [
                'base_uri' => 'https://rules.example.test',
                'endpoint' => '/custom-rules',
                'timeout' => 2.5,
                'auth' => ['header' => 'X-Api-Key', 'value' => 'secret'],
            ],
            'cache' => ['enabled' => false],
        ]);

        $args = $container->getDefinition(ApiRuleProvider::class)->getArguments();

        self::assertSame('fedale_access_control.api.http_client', (string) $args[0]);
        self::assertSame(AccessRuleMapper::class, (string) $args[1]);
        self::assertSame('https://rules.example.test', $args[2]);
        self::assertSame('/custom-rules', $args[3]);
        self::assertSame('X-Api-Key', $args[4]);
        self::assertSame('secret', $args[5]);
        self::assertSame(2.5, $args[6]);
    }

    public function testApiProviderDefaultsForEndpointAndTimeout(): void
    {
        $container = $this->load([
            'provider' => 'api',
            'api' => ['base_uri' => 'https://rules.example.test'],
            'cache' => ['enabled' => false],
        ]);

        $args = $container->getDefinition(ApiRuleProvider::class)->getArguments();

        self::assertSame('/access-rules', $args[3]);
        self::assertNull($args[4]);
        self::assertNull($args[5]);
        self::assertSame(5.0, $args[6]);
    }

    public function testApiProviderWithoutBaseUriThrows(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['provider' => 'api']);
    }

    public function testCoreServiceAliasesAreAlwaysWired(): void
    {
        $container = $this->load(['provider' => 'app.my_rule_provider']);

        foreach ([
            AccessMatcherInterface::class,
            AccessDecisionManagerInterface::class,
            RuleRequestMatcherInterface::class,
        ] as $id) {
            self::assertTrue($container->hasAlias($id), $id . ' alias mancante');
        }
    }

    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', false);
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        (new FedaleAccessControlBundle())
            ->getContainerExtension()
            ->load([$config], $container);

        return $container;
    }
}

<?php

namespace Fedale\AccessControlBundle\Tests\Functional;

use Fedale\AccessControlBundle\Cache\CachedRuleProvider;
use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Fedale\AccessControlBundle\EventListener\AccessControlListener;
use Fedale\AccessControlBundle\FedaleAccessControlBundle;
use Fedale\AccessControlBundle\Tests\Fixtures\InMemoryRuleProvider;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface as PsrContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ArgumentResolverInterface;
use Symfony\Component\HttpKernel\Controller\ControllerResolverInterface;
use Symfony\Component\HttpKernel\HttpKernel;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Test funzionale: vero HttpKernel + dispatch reale di kernel.request +
 * container DI compilato dal bundle + Security reale. Verifica end-to-end
 * che il listener neghi/consenta la richiesta.
 */
#[CoversNothing]
final class AccessControlKernelTest extends TestCase
{
    use RuleFactory;

    public function testMatchingDenyRuleReturns403(): void
    {
        $response = $this->handle(
            Request::create('/admin'),
            rules: [$this->makeRule(path: '^/admin', allow: false)],
        );

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertSame('Access denied', $response->getContent());
    }

    public function testDeniedJsonRequestReceivesJsonBody(): void
    {
        $response = $this->handle(
            Request::create('/admin', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']),
            rules: [$this->makeRule(path: '^/admin', allow: false)],
        );

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
        self::assertSame(['error' => 'Access denied'], json_decode((string) $response->getContent(), true));
    }

    public function testMatchingAllowRuleLetsControllerRun(): void
    {
        $response = $this->handle(
            Request::create('/public'),
            rules: [$this->makeRule(path: '^/public', allow: true)],
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('CONTROLLER_OK', $response->getContent());
    }

    public function testRoleRuleDeniesAnonymousButAllowsGrantedUser(): void
    {
        $rule = $this->makeRule(path: '^/admin', allow: true, roles: ['ROLE_ADMIN']);

        $denied = $this->handle(Request::create('/admin'), rules: [$rule]);
        self::assertSame(Response::HTTP_FORBIDDEN, $denied->getStatusCode());

        $allowed = $this->handle(
            Request::create('/admin'),
            rules: [$rule],
            security: $this->security(grantedRoles: ['ROLE_ADMIN'], user: $this->user()),
        );
        self::assertSame(Response::HTTP_OK, $allowed->getStatusCode());
    }

    public function testNoRuleDeniesAnonymousWhenAnonymousAccessDisabled(): void
    {
        $response = $this->handle(
            Request::create('/anything'),
            rules: [],
            config: $this->makeConfig(anonymousAccess: false, defaultAllow: true),
        );

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    }

    public function testSuperAdminBypassesDenyRule(): void
    {
        $response = $this->handle(
            Request::create('/admin'),
            rules: [$this->makeRule(path: '^/admin', allow: false)],
            security: $this->security(grantedRoles: ['ROLE_SUPER_ADMIN'], user: $this->user()),
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testDisabledBundleNeverDenies(): void
    {
        $response = $this->handle(
            Request::create('/admin'),
            rules: [$this->makeRule(path: '^/admin', allow: false)],
            config: $this->makeConfig(enabled: false),
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testCacheEnabledEnforcesRulesAndPopulatesPool(): void
    {
        $pool = new ArrayAdapter();

        $response = $this->handle(
            Request::create('/admin'),
            rules: [$this->makeRule(path: '^/admin', allow: false)],
            pool: $pool,
        );

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertTrue(
            $pool->hasItem(CachedRuleProvider::CACHE_KEY),
            'con cache attiva le regole devono finire nel pool',
        );
    }

    /**
     * @param AccessRule[] $rules
     */
    private function handle(
        Request $request,
        array $rules,
        ?AccessControlConfig $config = null,
        ?Security $security = null,
        ?CacheItemPoolInterface $pool = null,
    ): Response {
        $listener = $this->buildListener(
            $rules,
            $config ?? $this->makeConfig(),
            $security ?? $this->security(),
            $pool,
        );

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(KernelEvents::REQUEST, $listener, -10);

        $kernel = new HttpKernel(
            $dispatcher,
            $this->controllerResolver(),
            new RequestStack(),
            $this->argumentResolver(),
        );

        return $kernel->handle($request, HttpKernelInterface::MAIN_REQUEST, false);
    }

    /**
     * Compila il container reale del bundle e restituisce il listener cablato.
     *
     * @param AccessRule[] $rules
     */
    private function buildListener(
        array $rules,
        AccessControlConfig $config,
        Security $security,
        ?CacheItemPoolInterface $pool = null,
    ): AccessControlListener {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', false);
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        $container->register('app.rules', InMemoryRuleProvider::class)
            ->setArgument(0, $rules);

        // Security iniettato dopo la compilazione (servizio sintetico).
        $container->register(Security::class)
            ->setSynthetic(true)
            ->setPublic(true);

        // In un'app reale lo fornisce FrameworkBundle; qui lo registriamo a mano
        // perché il listener lo richiede per dispatchare AccessDeniedEvent.
        $container->register('event_dispatcher', EventDispatcher::class)->setPublic(true);
        $container->setAlias(PsrEventDispatcherInterface::class, 'event_dispatcher');

        $bundleConfig = $this->configToArray($config) + ['provider' => 'app.rules'];

        if (null !== $pool) {
            $container->register('app.cache_pool')->setSynthetic(true)->setPublic(true);
            $bundleConfig['cache'] = ['enabled' => true, 'pool' => 'app.cache_pool'];
        }

        (new FedaleAccessControlBundle())
            ->getContainerExtension()
            ->load([$bundleConfig], $container);

        $container->getDefinition(AccessControlListener::class)->setPublic(true);

        $container->compile();
        $container->set(Security::class, $security);

        if (null !== $pool) {
            $container->set('app.cache_pool', $pool);
        }

        return $container->get(AccessControlListener::class);
    }

    private function configToArray(AccessControlConfig $config): array
    {
        return [
            'enabled' => $config->enabled,
            'anonymous_access' => $config->anonymousAccess,
            'super_admin_role' => $config->superAdminRole,
            'default_policy' => $config->defaultAllow ? 'allow' : 'deny',
            // La cache nei test funzionali si attiva passando un pool (vedi
            // buildListener); di default resta spenta per non richiedere cache.app.
            'cache' => ['enabled' => false],
        ];
    }

    private function security(array $grantedRoles = [], ?UserInterface $user = null): Security
    {
        $tokenStorage = new TokenStorage();

        if (null !== $user) {
            $tokenStorage->setToken(
                new UsernamePasswordToken($user, 'main', $user->getRoles()),
            );
        }

        $authChecker = new class($grantedRoles) implements AuthorizationCheckerInterface {
            /** @param string[] $granted */
            public function __construct(private readonly array $granted) {}

            // Symfony 8 adds a ?AccessDecision third parameter; "mixed" stays compatible with
            // it and with 6.4/7.x, where AccessDecision does not exist.
            public function isGranted(mixed $attribute, mixed $subject = null, mixed $accessDecision = null): bool
            {
                return in_array($attribute, $this->granted, true);
            }
        };

        $psr = new class($tokenStorage, $authChecker) implements PsrContainerInterface {
            public function __construct(
                private readonly TokenStorage $tokenStorage,
                private readonly AuthorizationCheckerInterface $authChecker,
            ) {}

            public function get(string $id): mixed
            {
                return match ($id) {
                    'security.token_storage' => $this->tokenStorage,
                    'security.authorization_checker' => $this->authChecker,
                    default => throw new \RuntimeException("Servizio non previsto: $id"),
                };
            }

            public function has(string $id): bool
            {
                return in_array($id, ['security.token_storage', 'security.authorization_checker'], true);
            }
        };

        return new Security($psr);
    }

    private function user(): UserInterface
    {
        return new InMemoryUser('tester', null, ['ROLE_USER']);
    }

    private function controllerResolver(): ControllerResolverInterface
    {
        return new class implements ControllerResolverInterface {
            public function getController(Request $request): callable
            {
                return static fn(): Response => new Response('CONTROLLER_OK');
            }
        };
    }

    private function argumentResolver(): ArgumentResolverInterface
    {
        return new class implements ArgumentResolverInterface {
            public function getArguments(Request $request, callable $controller, ?\ReflectionFunctionAbstract $reflector = null): array
            {
                return [];
            }
        };
    }
}

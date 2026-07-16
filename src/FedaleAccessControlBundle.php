<?php

namespace Fedale\AccessControlBundle;

use Fedale\AccessControlBundle\Bridge\Api\Mapper\AccessRuleMapper;
use Fedale\AccessControlBundle\Bridge\Api\Provider\ApiRuleProvider;
use Fedale\AccessControlBundle\Bridge\Doctrine\Provider\DoctrineRuleProvider;
use Fedale\AccessControlBundle\Cache\CachedRuleProvider;
use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class FedaleAccessControlBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('enabled')->defaultTrue()->end()
                ->booleanNode('anonymous_access')->defaultFalse()->end()
                ->scalarNode('super_admin_role')
                    ->defaultValue('ROLE_SUPER_ADMIN')
                ->end()
                ->enumNode('default_policy')
                    ->values(['allow', 'deny'])
                    ->defaultValue('deny')
                ->end()
                ->arrayNode('cache')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->end()
                        // id del pool PSR-6 (default: il pool applicativo)
                        ->scalarNode('pool')->defaultValue('cache.app')->end()
                        // secondi di validita; null = nessuna scadenza
                        ->integerNode('ttl')->defaultNull()->end()
                    ->end()
                ->end()
                // Usata solo quando provider: api.
                ->arrayNode('api')
                    ->addDefaultsIfNotSet()
                    ->children()
                        // richiesto quando provider: api
                        ->scalarNode('base_uri')->defaultNull()->end()
                        ->scalarNode('endpoint')->defaultValue('/access-rules')->end()
                        ->floatNode('timeout')->defaultValue(5.0)->end()
                        ->arrayNode('auth')
                            ->addDefaultsIfNotSet()
                            ->children()
                                // nome dell'header HTTP da inviare (es. 'Authorization',
                                // 'X-Api-Key'); null = nessuna autenticazione
                                ->scalarNode('header')->defaultNull()->end()
                                // valore dell'header (es. 'Bearer <token>' o la api key grezza)
                                ->scalarNode('value')->defaultNull()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                // 'doctrine' | 'api' = provider built-in, oppure l'id di un
                // servizio custom che implementa RuleProviderInterface
                // (YAML, Mongo, ...).
                ->scalarNode('provider')
                    ->defaultValue('doctrine')
                ->end()
            ->end();
    }

    /**
     * Registra automaticamente il mapping ORM dell'entita del bundle quando si
     * usa il provider Doctrine, cosi l'app consumer non deve aggiungere una
     * voce doctrine.orm.mappings che punta dentro vendor/. Viene saltato se
     * DoctrineBundle non e' presente o se e' configurato un provider custom.
     */
    public function prependExtension(
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        if (!$builder->hasExtension('doctrine')) {
            return;
        }

        if (!$this->isDoctrineProvider($builder)) {
            return;
        }

        $container->extension('doctrine', [
            'orm' => [
                'mappings' => [
                    'FedaleAccessControl' => [
                        'is_bundle' => false,
                        'type' => 'attribute',
                        'dir' => dirname(__DIR__) . '/src/Bridge/Doctrine/Entity',
                        'prefix' => 'Fedale\AccessControlBundle\Bridge\Doctrine\Entity',
                        'alias' => 'FedaleAccessControl',
                    ],
                ],
            ],
        ]);
    }

    /**
     * Il provider e' Doctrine se non configurato (default) o se impostato
     * esplicitamente a 'doctrine'. Legge la config grezza perche'
     * prependExtension gira prima della risoluzione dell'estensione.
     */
    private function isDoctrineProvider(ContainerBuilder $builder): bool
    {
        $provider = 'doctrine';

        foreach ($builder->getExtensionConfig('fedale_access_control') as $config) {
            if (isset($config['provider'])) {
                $provider = $config['provider'];
            }
        }

        return 'doctrine' === $provider;
    }

    public function loadExtension(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {

        $container->import(dirname(__DIR__) . '/config/services.php');

        $container->services()
            ->set(AccessControlConfig::class)
            ->args([
                $config['enabled'],
                $config['anonymous_access'],
                $config['super_admin_role'],
                'allow' === $config['default_policy'],
            ]);

        // Provider concreto (sorgente delle regole).
        if ('doctrine' === $config['provider']) {
            $container->import(dirname(__DIR__) . '/config/doctrine.php');
            $innerId = DoctrineRuleProvider::class;
        } elseif ('api' === $config['provider']) {
            if (null === $config['api']['base_uri']) {
                throw new InvalidConfigurationException(
                    'fedale_access_control.api.base_uri e\' richiesto quando provider e\' "api".'
                );
            }

            $container->import(dirname(__DIR__) . '/config/api.php');

            $container->services()
                ->set(ApiRuleProvider::class)
                ->args([
                    service('fedale_access_control.api.http_client'),
                    service(AccessRuleMapper::class),
                    $config['api']['base_uri'],
                    $config['api']['endpoint'],
                    $config['api']['auth']['header'],
                    $config['api']['auth']['value'],
                    $config['api']['timeout'],
                ]);

            $innerId = ApiRuleProvider::class;
        } else {
            $innerId = $config['provider'];
        }

        $providerId = $innerId;

        // Cache opzionale: decoro il provider con un layer PSR-6.
        if ($config['cache']['enabled']) {
            $container->services()
                ->set(CachedRuleProvider::class)
                ->args([
                    service($innerId),
                    service($config['cache']['pool']),
                    $config['cache']['ttl'],
                ]);

            $providerId = CachedRuleProvider::class;
        }

        $container->services()
            ->alias(RuleProviderInterface::class, $providerId);
    }
}

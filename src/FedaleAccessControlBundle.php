<?php

namespace Fedale\AccessControlBundle;

use Fedale\AccessControlBundle\Bridge\Doctrine\Provider\DoctrineRuleProvider;
use Fedale\AccessControlBundle\Cache\CachedRuleProvider;
use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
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
                // 'doctrine' = provider built-in, oppure l'id di un
                // servizio custom che implementa RuleProviderInterface
                // (YAML, API, Mongo, ...).
                ->scalarNode('provider')
                    ->defaultValue('doctrine')
                ->end()
            ->end();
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
                $config['cache']['enabled'],
            ]);

        // Provider concreto (sorgente delle regole).
        if ('doctrine' === $config['provider']) {
            $container->import(dirname(__DIR__) . '/config/doctrine.php');
            $innerId = DoctrineRuleProvider::class;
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

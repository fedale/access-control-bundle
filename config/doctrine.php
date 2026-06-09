<?php

use Fedale\AccessControlBundle\Bridge\Doctrine\Provider\DoctrineRuleProvider;
use Fedale\AccessControlBundle\Bridge\Doctrine\Repository\AccessControlRepository;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/**
 * Wiring del provider Doctrine, importato solo quando `provider: doctrine`.
 * Richiede doctrine/orm e doctrine/doctrine-bundle nell'app consumer.
 * L'alias di RuleProviderInterface (con eventuale wrapper di cache) e'
 * gestito centralmente in FedaleAccessControlBundle::loadExtension().
 */
return static function (ContainerConfigurator $container): void {

    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    $services->set(AccessControlRepository::class);
    $services->set(DoctrineRuleProvider::class);
};

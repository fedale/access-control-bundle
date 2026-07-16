<?php

use Fedale\AccessControlBundle\Bridge\Api\Mapper\AccessRuleMapper;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Wiring del provider API, importato solo quando `provider: api`.
 * Richiede symfony/http-client nell'app consumer.
 *
 * ApiRuleProvider ha argomenti scalari (base_uri, endpoint, auth, timeout)
 * risolti solo dopo la lettura della config, quindi viene registrato con
 * ->args([...]) direttamente in FedaleAccessControlBundle::loadExtension(),
 * non qui. Questo file registra solo i servizi senza config scalare.
 * L'alias di RuleProviderInterface (con eventuale wrapper di cache) e'
 * gestito centralmente in FedaleAccessControlBundle::loadExtension().
 */
return static function (ContainerConfigurator $container): void {

    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    $services->set('fedale_access_control.api.http_client', HttpClientInterface::class)
        ->factory([HttpClient::class, 'create']);

    $services->set(AccessRuleMapper::class);
};

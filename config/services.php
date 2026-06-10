<?php

use Fedale\AccessControlBundle\Command\ListRulesCommand;
use Fedale\AccessControlBundle\Contract\AccessDecisionManagerInterface;
use Fedale\AccessControlBundle\Contract\AccessMatcherInterface;
use Fedale\AccessControlBundle\Contract\RuleRequestMatcherInterface;
use Fedale\AccessControlBundle\EventListener\AccessControlListener;
use Fedale\AccessControlBundle\Matcher\RuleMatcher;
use Fedale\AccessControlBundle\Matcher\RuleRequestMatcher;
use Fedale\AccessControlBundle\Security\AccessDecisionManager;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {

    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure();

    // Match della singola regola (unico punto che conosce HttpFoundation).
    $services->set(RuleRequestMatcher::class);
    $services->alias(RuleRequestMatcherInterface::class, RuleRequestMatcher::class);

    // Orchestratore: provider + first-wins.
    $services->set(RuleMatcher::class);
    $services->alias(AccessMatcherInterface::class, RuleMatcher::class);

    // Decisione di accesso.
    $services->set(AccessDecisionManager::class);
    $services->alias(AccessDecisionManagerInterface::class, AccessDecisionManager::class);

    // Listener kernel.request (registrato via attributo #[AsEventListener]).
    $services->set(AccessControlListener::class);

    // Comando console di sola lettura (tag console.command via autoconfigure).
    $services->set(ListRulesCommand::class);
};

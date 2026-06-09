<?php

namespace Fedale\AccessControlBundle\Matcher;

use Fedale\AccessControlBundle\Contract\AccessMatcherInterface;
use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Contract\RuleRequestMatcherInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Symfony\Component\HttpFoundation\Request;

/**
 * Orchestratore: recupera le regole dal provider (già ordinate per sort)
 * e ritorna la prima che matcha la richiesta. Non conosce i dettagli del
 * match: delega a RuleRequestMatcherInterface.
 */
final class RuleMatcher implements AccessMatcherInterface
{
    public function __construct(
        private readonly RuleProviderInterface $provider,
        private readonly RuleRequestMatcherInterface $ruleMatcher,
    ) {
    }

    public function match(Request $request): ?AccessRule
    {
        foreach ($this->provider->getRules() as $rule) {

            if ($this->ruleMatcher->matches($rule, $request)) {
                return $rule;
            }
        }

        return null;
    }
}

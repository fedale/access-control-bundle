<?php

namespace Fedale\AccessControlBundle\Matcher;

use Fedale\AccessControlBundle\Contract\RuleRequestMatcherInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\HostRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\IpsRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;

/**
 * Traduce una singola AccessRule in un ChainRequestMatcher di Symfony
 * e ne valuta il match sulla richiesta. È l'unico punto che conosce
 * Symfony HttpFoundation: il resto della pipeline ragiona su AccessRule.
 */
final class RuleRequestMatcher implements RuleRequestMatcherInterface
{
    public function matches(
        AccessRule $rule,
        Request $request,
    ): bool {

        $matchers = [
            new PathRequestMatcher($rule->path),
        ];

        if ($rule->host) {
            $matchers[] = new HostRequestMatcher($rule->host);
        }

        if ([] !== $rule->methods) {
            $matchers[] = new MethodRequestMatcher($rule->methods);
        }

        if ([] !== $rule->ips) {
            $matchers[] = new IpsRequestMatcher($rule->ips);
        }

        return (new ChainRequestMatcher($matchers))
            ->matches($request);
    }
}

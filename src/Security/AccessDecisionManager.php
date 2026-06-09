<?php

namespace Fedale\AccessControlBundle\Security;

use Fedale\AccessControlBundle\Config\AccessControlConfig;
use Fedale\AccessControlBundle\Contract\AccessDecisionManagerInterface;
use Fedale\AccessControlBundle\Contract\AccessMatcherInterface;
use Fedale\AccessControlBundle\Enum\AccessDecision;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;

final class AccessDecisionManager
    implements AccessDecisionManagerInterface
{
    public function __construct(
        private readonly AccessMatcherInterface $matcher,
        private readonly Security $security,
        private readonly AccessControlConfig $config,
    ) {
    }

    public function decide(
        Request $request
    ): AccessDecision {

        if (!$this->config->enabled) {
            return AccessDecision::ALLOW;
        }

        if (
            $this->config->superAdminRole &&
            $this->security->isGranted(
                $this->config->superAdminRole
            )
        ) {
            return AccessDecision::ALLOW;
        }

        $rule = $this->matcher->match($request);

        if (!$rule) {

            return $this->config->defaultAllow
                ? AccessDecision::ALLOW
                : AccessDecision::DENY;
        }

        if (!$rule->allow) {
            return AccessDecision::DENY;
        }

        if ([] === $rule->roles) {
            return AccessDecision::ALLOW;
        }

        foreach ($rule->roles as $role) {

            if ($this->security->isGranted($role)) {
                return AccessDecision::ALLOW;
            }
        }

        return AccessDecision::DENY;
    }
}

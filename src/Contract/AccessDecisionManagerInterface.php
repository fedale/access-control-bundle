<?php

namespace Fedale\AccessControlBundle\Contract;

use Symfony\Component\HttpFoundation\Request;
use Fedale\AccessControlBundle\Enum\AccessDecision;

interface AccessDecisionManagerInterface
{
    public function decide(
        Request $request,
    ): AccessDecision;
}

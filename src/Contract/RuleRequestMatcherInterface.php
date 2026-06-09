<?php

namespace Fedale\AccessControlBundle\Contract;

use Fedale\AccessControlBundle\Dto\AccessRule;
use Symfony\Component\HttpFoundation\Request;

interface RuleRequestMatcherInterface
{
    public function matches(
        AccessRule $rule,
        Request $request,
    ): bool;
}

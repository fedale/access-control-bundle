<?php

namespace Fedale\AccessControlBundle\Contract;

use Fedale\AccessControlBundle\Dto\AccessRule;

interface RuleProviderInterface
{
    /**
     * @return iterable<AccessRule>
     */
    public function getRules(): iterable;
}

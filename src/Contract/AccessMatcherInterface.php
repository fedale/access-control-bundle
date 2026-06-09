<?php

namespace Fedale\AccessControlBundle\Contract;

use Symfony\Component\HttpFoundation\Request;
use Fedale\AccessControlBundle\Dto\AccessRule;

interface AccessMatcherInterface
{
    public function match(
        Request $request
    ): ?AccessRule;
}

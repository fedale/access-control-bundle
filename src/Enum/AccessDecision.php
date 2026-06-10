<?php

namespace Fedale\AccessControlBundle\Enum;

enum AccessDecision: string
{
    case ALLOW = 'allow';

    case DENY = 'deny';
}

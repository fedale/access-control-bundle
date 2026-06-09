<?php

namespace Fedale\AccessControlBundle\Bridge\Doctrine\Provider;

use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Bridge\Doctrine\Repository\AccessControlRepository;

final class DoctrineRuleProvider implements RuleProviderInterface
{
    public function __construct(
        private readonly AccessControlRepository $repository
    ) {
    }

    public function getRules(): iterable
    {
        foreach ($this->repository->findActive() as $entity) {
            yield $entity->toDto();
        }
    }
}

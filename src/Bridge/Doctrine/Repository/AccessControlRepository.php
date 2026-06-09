<?php

namespace Fedale\AccessControlBundle\Bridge\Doctrine\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Fedale\AccessControlBundle\Bridge\Doctrine\Entity\AccessControlEntity;

final class AccessControlRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry
    ) {
        parent::__construct(
            $registry,
            AccessControlEntity::class
        );
    }

    /**
     * @return AccessControlEntity[]
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('ac')
            ->andWhere('ac.active = true')
            ->orderBy('ac.sort', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

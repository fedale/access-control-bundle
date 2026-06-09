<?php

namespace Fedale\AccessControlBundle\Tests\Bridge\Doctrine;

use Fedale\AccessControlBundle\Bridge\Doctrine\Entity\AccessControlEntity;
use Fedale\AccessControlBundle\Dto\AccessRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AccessControlEntity::class)]
final class AccessControlEntityTest extends TestCase
{
    public function testSettersNormalizeValues(): void
    {
        $entity = (new AccessControlEntity())
            ->setName('  Admin  ')
            ->setPath('  ^/admin  ')
            ->setHost('  example.com  ')
            ->setReason('  bloccato  ')
            ->setRoles(['ROLE_A', 'ROLE_A', 'ROLE_B'])
            ->setIps(['10.0.0.1', '10.0.0.1'])
            ->setMethods(['get', 'post', 'get']);

        self::assertSame('Admin', $entity->getName());
        self::assertSame('^/admin', $entity->getPath());
        self::assertSame('example.com', $entity->getHost());
        self::assertSame('bloccato', $entity->getReason());
        self::assertSame(['ROLE_A', 'ROLE_B'], $entity->getRoles(), 'ruoli deduplicati');
        self::assertSame(['10.0.0.1'], $entity->getIps(), 'ip deduplicati');
        self::assertSame(['GET', 'POST'], $entity->getMethods(), 'metodi in maiuscolo e unici');
    }

    public function testEmptyHostBecomesNull(): void
    {
        self::assertNull((new AccessControlEntity())->setHost('')->getHost());
    }

    public function testToDtoMapsEveryFieldIncludingReason(): void
    {
        $entity = (new AccessControlEntity())
            ->setName('rule')
            ->setPath('^/x')
            ->setReason('bloccato')
            ->setRoles(['ROLE_X'])
            ->setMethods(['GET'])
            ->setIps(['1.2.3.4'])
            ->setAllow(false)
            ->setSort(5)
            ->setActive(true);

        $this->setId($entity, 99);

        $dto = $entity->toDto();

        self::assertInstanceOf(AccessRule::class, $dto);
        self::assertSame(99, $dto->id);
        self::assertSame('rule', $dto->name);
        self::assertSame('bloccato', $dto->reason);
        self::assertSame('^/x', $dto->path);
        self::assertSame(['ROLE_X'], $dto->roles);
        self::assertSame(['GET'], $dto->methods);
        self::assertSame(['1.2.3.4'], $dto->ips);
        self::assertFalse($dto->allow);
        self::assertSame(5, $dto->sort);
        self::assertTrue($dto->active);
    }

    public function testToDtoConvertsNullReasonToEmptyString(): void
    {
        $entity = (new AccessControlEntity())->setName('r')->setPath('^/');
        $this->setId($entity, 1);

        self::assertSame('', $entity->toDto()->reason);
    }

    public function testPrePersistSetsTimestampsAndPreUpdateKeepsCreatedAt(): void
    {
        $entity = new AccessControlEntity();
        $entity->onPrePersist();

        $createdAt = $entity->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertInstanceOf(\DateTimeImmutable::class, $entity->getUpdatedAt());

        $entity->onPreUpdate();
        self::assertSame($createdAt, $entity->getCreatedAt(), 'createdAt non deve cambiare in update');
    }

    private function setId(AccessControlEntity $entity, int $id): void
    {
        $property = new \ReflectionProperty(AccessControlEntity::class, 'id');
        $property->setValue($entity, $id);
    }
}

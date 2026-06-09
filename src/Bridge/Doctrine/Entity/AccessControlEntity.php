<?php

namespace Fedale\AccessControlBundle\Bridge\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;
use Fedale\AccessControlBundle\Bridge\Doctrine\Repository\AccessControlRepository;
use Fedale\AccessControlBundle\Dto\AccessRule;

#[ORM\Entity(repositoryClass: AccessControlRepository::class)]
#[ORM\Table(name: 'access_control')]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['name'], name: 'idx_access_control_name')]
#[ORM\Index(columns: ['path'], name: 'idx_access_control_path')]
#[ORM\Index(columns: ['host'], name: 'idx_access_control_host')]
#[ORM\Index(columns: ['allow'], name: 'idx_access_control_allow')]
#[ORM\Index(columns: ['sort'], name: 'idx_access_control_sort')]
#[ORM\Index(columns: ['active'], name: 'idx_access_control_active')]
class AccessControlEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(length: 255)]
    private string $path = '';

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(type: 'json')]
    private array $ips = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $host = null;

    #[ORM\Column(type: 'json')]
    private array $methods = [];

    #[ORM\Column(options: ['default' => true])]
    private bool $allow = true;

    #[ORM\Column(options: ['default' => 0])]
    private int $sort = 0;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();

        $this->createdAt ??= $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function toDto(): AccessRule
    {
        return new AccessRule(
	    id: $this->id,
            name: $this->name,
            reason: $this->reason ?? '',
            path: $this->path,
            host: $this->host,
            roles: $this->roles,
            methods: $this->methods,
            ips: $this->ips,
            allow: $this->allow,
            sort: $this->sort,
            active: $this->active,
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason ? trim($reason) : null;

        return $this;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = trim($path);

        return $this;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    public function setRoles(array $roles): static
    {
        $this->roles = array_values(array_unique($roles));

        return $this;
    }

    public function getIps(): array
    {
        return $this->ips;
    }

    public function setIps(array $ips): static
    {
        $this->ips = array_values(array_unique($ips));

        return $this;
    }

    public function getHost(): ?string
    {
        return $this->host;
    }

    public function setHost(?string $host): static
    {
        $this->host = $host ? trim($host) : null;

        return $this;
    }

    public function getMethods(): array
    {
        return $this->methods;
    }

    public function setMethods(array $methods): static
    {
        $this->methods = array_values(array_unique(
            array_map('strtoupper', $methods)
        ));

        return $this;
    }

    public function isAllow(): bool
    {
        return $this->allow;
    }

    public function setAllow(bool $allow): static
    {
        $this->allow = $allow;

        return $this;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function setSort(int $sort): static
    {
        $this->sort = $sort;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(
        ?\DateTimeImmutable $createdAt
    ): static {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(
        ?\DateTimeImmutable $updatedAt
    ): static {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}

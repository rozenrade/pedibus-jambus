<?php

namespace App\Entity;

use App\Repository\PageContentRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PageContentRepository::class)]
class PageContent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $contentKey = null;

    #[ORM\Column(type: 'text')]
    private string $value = '';

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getContentKey(): ?string { return $this->contentKey; }
    public function setContentKey(string $contentKey): static { $this->contentKey = $contentKey; return $this; }

    public function getValue(): string { return $this->value; }
    public function setValue(string $value): static
    {
        $this->value = $value;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }
}
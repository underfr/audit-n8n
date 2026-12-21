<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Repository\CategoryRepository;
use App\State\CategoryAlphabeticalProvider;
use App\State\CategoryBooksProvider;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/category/{id}',
            requirements: ['id' => '\d+'],
        ),
        new GetCollection(
            uriTemplate: '/categories',
        ),
        new Post(
            uriTemplate: '/category',
            security: "is_granted('ROLE_ADMIN')",
        ),
        new GetCollection(
            uriTemplate: '/categories/alphabetical/{order}',
            uriVariables: ['order' => 'string'],
            requirements: ['order' => 'asc|desc|ASC|DESC'],
            provider: CategoryAlphabeticalProvider::class,
            normalizationContext: ['groups' => ['category:list']],
            outputFormats: ['json' => ['application/json']],
        ),
        new GetCollection(
            uriTemplate: '/categories/{id}/books',
            uriVariables: ['id' => 'int'],
            requirements: ['id' => '\d+'],
            provider: CategoryBooksProvider::class,
            normalizationContext: ['groups' => ['category:list']],
            outputFormats: ['json' => ['application/json']],
        ),
    ],
    paginationEnabled: false,
)]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['category:list', 'book:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 50, nullable: false)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    #[Groups(['category:list', 'book:read'])]
    private ?string $name = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}

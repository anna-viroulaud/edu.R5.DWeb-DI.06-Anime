<?php

namespace App\ApiResource;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Anime;
use Doctrine\ORM\QueryBuilder;

// L'API ne montre pas les fiches supprimées (deleted_at rempli), comme le site
final class HideDeletedAnimeExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    // Pour /api/animes
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->hideDeleted($queryBuilder, $resourceClass);
    }

    // Pour /api/animes/{id}
    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->hideDeleted($queryBuilder, $resourceClass);
    }

    private function hideDeleted(QueryBuilder $queryBuilder, string $resourceClass): void
    {
        if ($resourceClass !== Anime::class) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere("$alias.deleted_at IS NULL");
    }
}

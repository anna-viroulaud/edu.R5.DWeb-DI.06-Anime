<?php

namespace App\Repository;

use App\Entity\Anime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Anime>
 */
class AnimeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Anime::class);
    }

    /** @return Anime[] */
    public function findByFilters(int $genre, int $studio, int $year): array
    {
        $qb = $this->createQueryBuilder('a')
            ->where('a.deletedAt IS NULL')
            ->orderBy('a.title', 'ASC');

        if ($genre) {
            $qb->andWhere(':genre MEMBER OF a.genres')->setParameter('genre', $genre);
        }
        if ($studio) {
            $qb->andWhere('a.studio = :studio')->setParameter('studio', $studio);
        }
        if ($year) {
            $qb->andWhere('a.releaseYear = :year')->setParameter('year', $year);
        }

        /** @var Anime[] $animes la requête porte sur l'entité Anime, elle renvoie donc des Anime */
        $animes = $qb->getQuery()->getResult();

        return $animes;
    }

    /** @return int[] */
    public function findYears(): array
    {
        $years = $this->createQueryBuilder('a')
            ->select('DISTINCT a.releaseYear')
            ->where('a.deletedAt IS NULL')
            ->andWhere('a.releaseYear IS NOT NULL')
            ->orderBy('a.releaseYear', 'DESC')
            ->getQuery()
            ->getSingleColumnResult();

        // La base renvoie des valeurs sans type précis : on les convertit en nombres entiers
        return array_map(fn (mixed $year): int => is_numeric($year) ? (int) $year : 0, $years);
    }

    //    /**
    //     * @return Anime[] Returns an array of Anime objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Anime
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}

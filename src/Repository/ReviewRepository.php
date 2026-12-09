<?php

namespace App\Repository;

use App\Entity\Anime;
use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    // Note moyenne d'un anime, calculée directement par la base (null s'il n'a aucun avis)
    public function findAverageRating(Anime $anime): ?float
    {
        $average = $this->createQueryBuilder('r')
            ->select('AVG(r.rating)')
            ->andWhere('r.anime = :anime')
            ->setParameter('anime', $anime)
            ->getQuery()
            ->getSingleScalarResult();

        return null !== $average ? (float) $average : null;
    }

    /**
     * Répartition des notes d'un anime, en pourcentage : [5 => 60, 4 => 20, 3 => 20, 2 => 0, 1 => 0].
     * La base compte les avis par note (GROUP BY), on calcule ensuite les pourcentages.
     *
     * @return array<int, int>
     */
    public function findRatingBreakdown(Anime $anime): array
    {
        /** @var array<array{rating: int, total: int}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('r.rating, COUNT(r.id) AS total')
            ->andWhere('r.anime = :anime')
            ->setParameter('anime', $anime)
            ->groupBy('r.rating')
            ->getQuery()
            ->getArrayResult();

        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($rows as $row) {
            $counts[(int) $row['rating']] = (int) $row['total'];
        }

        $sum = array_sum($counts);
        $percents = [];
        foreach ($counts as $rating => $count) {
            $percents[$rating] = $sum > 0 ? (int) round($count / $sum * 100) : 0;
        }

        return $percents;
    }

    //    /**
    //     * @return Review[] Returns an array of Review objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Review
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}

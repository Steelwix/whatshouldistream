<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Stat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Stat>
 */
class StatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Stat::class);
    }

    /**
     * @return Stat[] Stats recorded on the requested weekday, with their language stats loaded.
     */
    public function findByGameAndDay(Game $game, string $day): array
    {
        $daysOfWeek = [
            'monday' => 2,
            'tuesday' => 3,
            'wednesday' => 4,
            'thursday' => 5,
            'friday' => 6,
            'saturday' => 7,
            'sunday' => 1,
        ];
        $day = strtolower(trim($day));

        if (!isset($daysOfWeek[$day])) {
            throw new \InvalidArgumentException(sprintf('Unknown weekday "%s".', $day));
        }

        // MariaDB DAYOFWEEK() uses 1 for Sunday through 7 for Saturday.
        $statIds = $this->getEntityManager()->getConnection()->executeQuery(
            'SELECT id FROM stat WHERE game_id = :gameId AND DAYOFWEEK(created_at) = :dayOfWeek ORDER BY created_at, id',
            ['gameId' => $game->getId(), 'dayOfWeek' => $daysOfWeek[$day]],
        )->fetchFirstColumn();

        if ($statIds === []) {
            return [];
        }

        return $this->createQueryBuilder('stat')
            ->leftJoin('stat.languageStats', 'languageStat')
            ->addSelect('languageStat')
            ->andWhere('stat.id IN (:ids)')
            ->setParameter('ids', $statIds, ArrayParameterType::INTEGER)
            ->orderBy('stat.createdAt', 'ASC')
            ->addOrderBy('stat.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return Stat[] */
    public function findByGameSince(Game $game, \DateTimeImmutable $since, ?\DateTimeImmutable $until = null): array
    {
        $queryBuilder = $this->createQueryBuilder('stat')
            ->leftJoin('stat.languageStats', 'languageStat')
            ->addSelect('languageStat')
            ->andWhere('stat.game = :game')
            ->andWhere('stat.createdAt >= :since')
            ->setParameter('game', $game)
            ->setParameter('since', $since);

        if ($until !== null) {
            $queryBuilder
                ->andWhere('stat.createdAt <= :until')
                ->setParameter('until', $until);
        }

        return $queryBuilder
            ->orderBy('stat.createdAt', 'ASC')
            ->addOrderBy('stat.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Stat[] Returns an array of Stat objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Stat
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}

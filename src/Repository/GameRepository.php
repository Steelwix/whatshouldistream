<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    public function findByTwitchIds(array $twitchIds): array
    {
        return $this->createQueryBuilder('g')
            ->where('g.twitchId IN (:twitchIds)')
            ->setParameter('twitchIds', $twitchIds)
            ->getQuery()
            ->getResult();
    }
}

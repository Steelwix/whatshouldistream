<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\LanguageStat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LanguageStat>
 */
class LanguageStatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LanguageStat::class);
    }

    /** @return string[] */
    public function findDistinctLanguages(): array
    {
        $rows = $this->createQueryBuilder('languageStat')
            ->select('DISTINCT languageStat.language AS language')
            ->orderBy('languageStat.language', 'ASC')
            ->getQuery()
            ->getScalarResult();

        $languages = array_map(
            static fn (string $language): string => strtoupper(trim($language)),
            array_column($rows, 'language'),
        );

        $languages = array_values(array_unique($languages));
        sort($languages, SORT_STRING);

        return $languages;
    }

    /** @return string[] */
    public function findDistinctLanguagesForGame(Game $game): array
    {
        $rows = $this->createQueryBuilder('languageStat')
            ->select('DISTINCT languageStat.language AS language')
            ->innerJoin('languageStat.stat', 'stat')
            ->andWhere('stat.game = :game')
            ->setParameter('game', $game)
            ->orderBy('languageStat.language', 'ASC')
            ->getQuery()
            ->getScalarResult();

        $languages = array_map(
            static fn (string $language): string => strtoupper(trim($language)),
            array_column($rows, 'language'),
        );

        return array_values(array_unique($languages));
    }

//    /**
//     * @return LanguageStat[] Returns an array of LanguageStat objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('l.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?LanguageStat
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}

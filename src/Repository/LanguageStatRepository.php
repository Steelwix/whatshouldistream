<?php

namespace App\Repository;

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

        return array_column($rows, 'language');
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

<?php

    namespace App\Service;

    use App\Entity\LanguageStat;
    use App\Entity\Stat;
    use Doctrine\ORM\EntityManagerInterface;

    class StatService
    {
        public function __construct(private EntityManagerInterface $em){
        }

        public function saveStat(array $data, string $language = null){
            $stat = new Stat();

            $stat->setGame($data['game']);
            $stat->setCreatedAt(new \DateTimeImmutable());
            $stat->setStreamers($data['overallStreamers']);
            $stat->setViewers($data['overallViewers']);

            $this->em->persist($stat);

            if($language){
                $languageStat = new LanguageStat();
                $languageStat->setLanguage($language);
                $languageStat->setStat($stat);
                $languageStat->setStreamers($data['languageStreamers']);
                $languageStat->setViewers($data['languageViewers']);

                $this->em->persist($languageStat);
            }
        }
    }

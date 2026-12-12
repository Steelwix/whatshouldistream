<?php

    namespace App\Service;

    use App\Entity\Game;
    use App\Entity\LanguageStat;
    use App\Entity\Stat;
    use Doctrine\ORM\EntityManagerInterface;

    class StatService
    {
        public function __construct(private EntityManagerInterface $em){
        }

        public function saveStat(Game $game, array $data): Stat{
            $stat = new Stat();
            $stat->setGame($game);
            $stat->setCreatedAt(new \DateTimeImmutable());
            $stat->setStreamers($data['streamers_count']);
            $stat->setViewers($data['viewers_count']);

            $this->em->persist($stat);
            if(!isset($data['languages'])){
                return $stat;
            }
            foreach ($data['languages'] as $language => $languageData){

                if(strlen($language) > 2){
                    continue;
                }

                $languageStat = new LanguageStat();
                $languageStat->setLanguage($language);
                $languageStat->setStat($stat);
                $languageStat->setStreamers($languageData['streamers_count']);
                $languageStat->setViewers($languageData['viewers_count']);

                $this->em->persist($languageStat);
            }

            return $stat;
        }
    }

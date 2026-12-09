<?php

    namespace App\Service;

    use App\Entity\Game;
    use Doctrine\ORM\EntityManagerInterface;

    readonly class GameService
    {
        public function __construct(private EntityManagerInterface $em){
        }

        public function saveGame(array $gameData): void
        {
            $game = $this->em->getRepository(Game::class)->findOneby(["twitchId" => $gameData['id']]);
            if(!$game){
                $game = new Game();
                $game->setTwitchId($gameData['id']);

            }
            $game->setBoxArtUrl($gameData['box_art_url']);
            $game->setIgdbId($gameData['igdb_id']);
            $game->setName($gameData['name']);

            $this->em->persist($game);
        }
    }

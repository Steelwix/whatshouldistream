<?php

namespace App\Command;

use App\Service\DataService;
use App\Service\GameService;
use App\Service\TwitchApiService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

#[AsCommand(name: 'app:twitch:get-games', description: 'Get Twitch games')]
final class GetGamesCommand extends Command
{
    public function __construct(
        private readonly TwitchApiService $twitchApiService,
        private readonly GameService $gameService,
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    /**
     * @throws TransportExceptionInterface
     * @throws InvalidArgumentException
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws DecodingExceptionInterface
     * @throws ClientExceptionInterface
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $games = $this->twitchApiService->getGames();
        $seenTwitchIds = [];
        foreach ($games as $game) {
            $twitchId = (string) $game['id'];
            if (isset($seenTwitchIds[$twitchId])) {
                continue;
            }

            $seenTwitchIds[$twitchId] = true;
            $this->gameService->saveGame($game);
        }
        $this->em->flush();
        return Command::SUCCESS;
    }
}

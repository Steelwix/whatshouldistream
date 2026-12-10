<?php

    namespace App\Command;

    use App\Entity\Game;
    use App\Service\DataService;
    use App\Service\StatService;
    use App\Service\TwitchApiService;
    use Doctrine\ORM\EntityManagerInterface;
    use Symfony\Component\Console\Attribute\AsCommand;
    use Symfony\Component\Console\Command\Command;
    use Symfony\Component\Console\Helper\Table;
    use Symfony\Component\Console\Input\InputInterface;
    use Symfony\Component\Console\Input\InputOption;
    use Symfony\Component\Console\Output\OutputInterface;
    use Symfony\Component\Console\Style\SymfonyStyle;

    #[AsCommand(
        name: 'app:twitch:build-stats',
        description: 'Fetch Twitch stream statistics for the top games.',
    )]
    final class BuildTwitchStatsCommand extends Command
    {
        public function __construct(
            private readonly TwitchApiService $twitchApiService,
            private readonly DataService $dataService,
            private readonly StatService $statService,
            private readonly EntityManagerInterface $em
        ) {
            parent::__construct();
        }

        protected function configure(): void
        {
            $this->addOption(
                'limit',
                null,
                InputOption::VALUE_REQUIRED,
                'Maximum number of games to scan. Omit to scan all available games.'
            );
        }

        protected function execute(InputInterface $input, OutputInterface $output): int
        {
            $io = new SymfonyStyle($input, $output);
            $limitOption = $input->getOption('limit');
            $limit = $limitOption === null ? null : filter_var($limitOption, FILTER_VALIDATE_INT);

            if ($limitOption !== null && ($limit === false || $limit < 1)) {
                $io->error('The --limit option must be a positive integer. Omit it to scan all available games.');

                return Command::INVALID;
            }

            if (!$limit) {
                $games = $this->em->getRepository(Game::class)->findAll();
            } else {
                //With a limit, we go a request to keep the specific order from Twitch by viewers amount
                $apiGamesData = $this->twitchApiService->getGames($limit);

                $twitchIds = array_column($apiGamesData, 'id');

                $games = $this->em->getRepository(Game::class)
                    ->findByTwitchIds($twitchIds);
            }

            $io->text(sprintf('Fetching streams for %d games.', count($games)));
            $io->progressStart(count($games));


            foreach ($games as $game) {
                $gamesData = [];
                $gamesData['streamers_count'] = 0;
                $gamesData['viewers_count'] = 0;
                $streams = $this->twitchApiService->getStreams(['game' => $game]);
                foreach ($streams as $stream) {
                    $language = $stream['language'];

                    $gamesData['streamers_count'] ??= 0;
                    $gamesData['viewers_count'] ??= 0;

                    $gamesData['languages'][$language]['streamers_count'] ??= 0;
                    $gamesData['languages'][$language]['viewers_count'] ??= 0;

                    $gamesData['streamers_count']++;
                    $gamesData['viewers_count'] += $stream['viewer_count'];

                    $gamesData['languages'][$language]['streamers_count']++;
                    $gamesData['languages'][$language]['viewers_count'] += $stream['viewer_count'];


                }
                $io->progressAdvance();

                $this->statService->saveStat($game, $gamesData);

            }

                $this->em->flush();


                $io->progressFinish();


                return Command::SUCCESS;
            }
    }

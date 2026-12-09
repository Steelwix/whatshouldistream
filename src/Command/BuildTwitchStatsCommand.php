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
        $this->addOption('language', null, InputOption::VALUE_REQUIRED, 'Language code used for the language-specific statistics.', 'fr');
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of games to scan. Omit to scan all available games.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $language = (string) $input->getOption('language');
        $limitOption = $input->getOption('limit');
        $limit = $limitOption === null ? null : filter_var($limitOption, FILTER_VALIDATE_INT);

        if ($limitOption !== null && ($limit === false || $limit < 1)) {
            $io->error('The --limit option must be a positive integer. Omit it to scan all available games.');

            return Command::INVALID;
        }

        if(!$limit){
            $games = $this->em->getRepository(Game::class)->findAll();
        }
        else {
            //With a limit, we go a request to keep the specific order from Twitch by viewers amount
            $apiGamesData = $this->twitchApiService->getGames($limit);

            $twitchIds = array_column($apiGamesData, 'id');

            $games = $this->em->getRepository(Game::class)
                ->findByTwitchIds($twitchIds);
        }

        $io->text(sprintf('Fetching streams for %d games.', count($games)));
        $io->progressStart(count($games));

        $gamesData = [];

        $i = 0;
        foreach ($games as $game) {
            $i++;
            $gamesData[$i]['game'] = $game;
            $gamesData[$i]['streams'] = $this->twitchApiService->getStreams(['game' => $game])['data'];
            $gamesData[$i]['streams_language'] = $this->twitchApiService->getStreams([
                'game' => $game,
                'language' => $language,
            ])['data'];
            $io->progressAdvance();
        }

        $io->progressFinish();
        $io->newLine(2);
        $io->comment('Building statistics...');
        $stats = $this->dataService->buildStats($gamesData);



        $table = new Table($output);
        $table->setHeaders(['Game', 'Viewers', 'Streamers', strtoupper($language).' viewers', strtoupper($language).' streamers', 'Viewer/Streamer Ratio',strtoupper($language) . 'Viewer/Streamer Ratio', 'Recommandation score' ]);

        foreach ($stats as $stat) {
            $this->statService->saveStat($stat, $language);
            $table->addRow([
                $stat['game']->getName(),
                $stat['overallViewers'],
                $stat['overallStreamers'],
                $stat['languageViewers'],
                $stat['languageStreamers'],
                $stat['ratio'],
                $stat['languageRatio'],
                $stat['score'],
            ]);
        }

        $this->em->flush();
        $table->render();

        return Command::SUCCESS;
    }
}

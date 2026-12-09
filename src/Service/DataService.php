<?php

    namespace App\Service;

    class DataService
    {
        public function __construct(
        ) {
        }

        public function buildStats(array $gamesData): array{
            $stats = [];
            $i = 0;
            foreach ($gamesData as $gameData){
                $i++;
                $stats[$i]['game'] = $gameData['game'];

                $overallViewers = $overallStreamers = $languageViewers = $languageStreamers = 0;
                foreach ($gameData['streams'] as $stream){
                    $overallStreamers++;
                    $overallViewers += $stream['viewer_count'];
                }

                foreach ($gameData['streams_language'] as $stream){
                    $languageStreamers++;
                    $languageViewers += $stream['viewer_count'];
                }

                $stats[$i]['overallViewers'] = $overallViewers;
                $stats[$i]['languageViewers'] = $languageViewers;
                $stats[$i]['languageStreamers'] = $languageStreamers;
                $stats[$i]['overallStreamers'] = $overallStreamers;
                $stats[$i]['ratio'] = $overallStreamers > 0
                    ? $overallViewers / $overallStreamers
                    : 0;

                $stats[$i]['languageRatio'] = $languageStreamers > 0
                    ? $languageViewers / $languageStreamers
                    : 0;
                $stats[$i]['score'] = $this->calculateScore($overallViewers, $languageStreamers);
            }

            return $stats;
        }

        private function calculateScore(int $overallViewers, int $languageStreamers): float
        {
            $competitionPenalty = exp(
                -0.5 * max(0, $languageStreamers - 5)
            );

            return $overallViewers * $competitionPenalty;
        }
    }

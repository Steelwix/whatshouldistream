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
            }

            return $stats;
        }


    }

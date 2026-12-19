<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Users;
use App\Repository\GameRepository;
use App\Repository\LanguageStatRepository;
use App\Repository\StatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboStreamResponse;

final class StatController extends AbstractController
{


    #[Route('/graph/game/{id}', name: 'app_graph_game', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(Request $request, Game $game, StatRepository $statRepository): Response
    {
        $selectedMetric = $this->resolveMetric($request);
        $selectedRange = $this->resolveGraphRange($request);
        $until = new \DateTimeImmutable();
        $periodStart = $until->setTime(0, 0)->modify('-29 days');
        $stats = $statRepository->findByGameSince($game, $periodStart, $until);
        $history = [];
        $availableLanguages = [];

        foreach ($stats as $stat) {
            foreach ($stat->getLanguageStats() as $candidate) {
                $languageCode = $this->normalizeLanguageCode($candidate->getLanguage());
                if ($languageCode !== '') {
                    $availableLanguages[$languageCode] = $languageCode;
                }
            }
        }
        asort($availableLanguages);
        $selectedLanguage = $this->resolveAvailableLanguage($request, $availableLanguages);

        foreach ($stats as $stat) {
            if ($selectedLanguage === 'all') {
                $viewers = $stat->getViewers();
                $streamers = $stat->getStreamers();
                $score = $stat->calculateScore();
            } else {
                $languageStat = null;
                foreach ($stat->getLanguageStats() as $candidate) {
                    if ($this->normalizeLanguageCode($candidate->getLanguage()) === $selectedLanguage) {
                        $languageStat = $candidate;
                        break;
                    }
                }

                if ($languageStat === null) {
                    continue;
                }

                $viewers = $languageStat->getViewers();
                $streamers = $languageStat->getStreamers();
                $score = $languageStat->calculateScore();
            }

            $history[] = [
                // LanguageStat has no timestamp; each language sample uses its parent Stat's timestamp.
                'createdAt' => $stat->getCreatedAt(),
                'viewers' => $viewers ?? 0,
                'streamers' => $streamers ?? 0,
                'score' => $score,
            ];
        }

        if ($selectedRange === '1d') {
            $cutoff = $until->modify('-24 hours');
            $points = array_values(array_filter(
                $history,
                static fn (array $point): bool => $point['createdAt'] >= $cutoff,
            ));
        } elseif ($selectedRange === '30d') {
            $dailySamples = [];
            foreach ($history as $point) {
                $date = $point['createdAt']->format('Y-m-d');
                $dailySamples[$date] ??= ['createdAt' => $point['createdAt'], 'score' => [], 'viewers' => [], 'streamers' => []];
                foreach (['score', 'viewers', 'streamers'] as $metric) {
                    $dailySamples[$date][$metric][] = $point[$metric];
                }
            }

            $points = [];
            foreach ($dailySamples as $sample) {
                $points[] = [
                    'createdAt' => $sample['createdAt'],
                    'score' => array_sum($sample['score']) / count($sample['score']),
                    'viewers' => array_sum($sample['viewers']) / count($sample['viewers']),
                    'streamers' => array_sum($sample['streamers']) / count($sample['streamers']),
                ];
            }
        } else {
            $sevenDayStart = $until->setTime(0, 0)->modify('-6 days');
            $dailyExtremes = [];
            for ($date = $sevenDayStart; $date <= $until; $date = $date->modify('+1 day')) {
                $dateKey = $date->format('Y-m-d');
                $dailyExtremes[$dateKey] = [
                    'date' => $date,
                    'min' => null,
                    'minAt' => null,
                    'max' => null,
                    'maxAt' => null,
                    'samples' => 0,
                ];
            }

            foreach ($history as $point) {
                $dateKey = $point['createdAt']->format('Y-m-d');
                if (!isset($dailyExtremes[$dateKey])) {
                    continue;
                }

                $value = $point[$selectedMetric];
                if ($dailyExtremes[$dateKey]['min'] === null || $value < $dailyExtremes[$dateKey]['min']) {
                    $dailyExtremes[$dateKey]['min'] = $value;
                    $dailyExtremes[$dateKey]['minAt'] = $point['createdAt'];
                }
                if ($dailyExtremes[$dateKey]['max'] === null || $value > $dailyExtremes[$dateKey]['max']) {
                    $dailyExtremes[$dateKey]['max'] = $value;
                    $dailyExtremes[$dateKey]['maxAt'] = $point['createdAt'];
                }
                ++$dailyExtremes[$dateKey]['samples'];
            }

            $rangePoints = array_values($dailyExtremes);
        }

        $values = $selectedRange === '7d'
            ? array_values(array_filter(array_merge(
                array_column($rangePoints, 'min'),
                array_column($rangePoints, 'max'),
            ), static fn (?float $value): bool => $value !== null))
            : array_column($points, $selectedMetric);
        $maxValue = $values === [] ? 1 : max(1, ...$values);
        $pathParts = [];
        $gridLines = [];

        foreach ([0, 0.25, 0.5, 0.75, 1] as $fraction) {
            $gridLines[] = [
                'y' => 178 - ($fraction * 146),
                'value' => $maxValue * $fraction,
            ];
        }

        if ($selectedRange === '7d') {
            $previousHasData = false;
            foreach ($rangePoints as $index => &$point) {
                $point['x'] = 34 + ($index / 6) * 572;
                if ($point['samples'] === 0) {
                    $previousHasData = false;
                    continue;
                }

                $point['minY'] = 178 - ($point['min'] / $maxValue) * 146;
                $point['maxY'] = 178 - ($point['max'] / $maxValue) * 146;
                $pathParts[] = sprintf('%s %.2f %.2f', $previousHasData ? 'L' : 'M', $point['x'], $point['minY']);
                $pathParts[] = sprintf('L %.2f %.2f', $point['x'], $point['maxY']);
                $previousHasData = true;
            }
            unset($point);
        } else {
            $lastIndex = count($points) - 1;
            foreach ($points as $index => &$point) {
                $point['x'] = $lastIndex === 0 ? 320 : 34 + ($index / $lastIndex) * 572;
                $point['y'] = 178 - ($point[$selectedMetric] / $maxValue) * 146;
                $pathParts[] = sprintf('%s %.2f %.2f', $index === 0 ? 'M' : 'L', $point['x'], $point['y']);
            }
            unset($point);
        }

        return new TurboStreamResponse($this->renderView('stat/graph.html.twig', [
            'game' => $game,
            'points' => $points ?? [],
            'rangePoints' => $rangePoints ?? [],
            'selectedRange' => $selectedRange,
            'chartPath' => implode(' ', $pathParts),
            'gridLines' => $gridLines,
            'selectedLanguage' => $selectedLanguage,
            'selectedMetric' => $selectedMetric,
            'hasGraphData' => $values !== [],
            'metricLabel' => match ($selectedMetric) {
                'score' => 'SAP',
                'viewers' => 'Viewers',
                'streamers' => 'Streamers',
            },
            'availableLanguages' => $availableLanguages,
            'rank' => $this->resolveRank($request),
            'favoritesOnly' => $request->query->getBoolean('favoritesOnly'),
            'searchQuery' => $this->resolveSearchQuery($request),
        ]));
    }

    #[Route('/graph/game/{id}/normal', name: 'app_graph_restore', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function restore(Request $request, Game $game): Response
    {
        return new TurboStreamResponse($this->renderView('stat/restore.html.twig', [
            'game' => $game,
            'rank' => $this->resolveRank($request),
            'selectedLanguage' => $this->resolveLanguage($request, $game),
            'favoritesOnly' => $request->query->getBoolean('favoritesOnly'),
            'searchQuery' => $this->resolveSearchQuery($request),
        ]));
    }

    #[Route('/graph/analytics', name: 'app_analytics', methods: ['GET'])]
    public function analytics(Request $request, GameRepository $gameRepository): Response
    {
        $searchQuery = $request->query->get('q', '');
        $searchQuery = is_string($searchQuery) ? trim($searchQuery) : '';

        return $this->render('stat/analytics.html.twig', [
            'searchQuery' => $searchQuery,
            'games' => $searchQuery === '' ? [] : $gameRepository->searchByName($searchQuery, 5),
        ]);
    }


    #[Route('/graph/analytics/daily-summary/{id}', name: 'app_analytics_daily_summary', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function analyticsDailySummary(
        Request $request,
        Game $game,
        StatRepository $statRepository,
        LanguageStatRepository $languageStatRepository,
    ): Response
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $requestedDay = $request->query->get('day');
        $day = is_string($requestedDay) && in_array(strtolower($requestedDay), $days, true)
            ? strtolower($requestedDay)
            : strtolower((new \DateTimeImmutable())->format('l'));
        $availableLanguages = $languageStatRepository->findDistinctLanguagesForGame($game);
        $selectedLanguage = $this->resolveAnalyticsLanguage($request, $availableLanguages);
        $hourlyData = [];

        foreach ($statRepository->findByGameAndDay($game, $day) as $stat) {
            $viewers = $stat->getViewers();
            $streamers = $stat->getStreamers();

            if ($selectedLanguage !== 'all') {
                $languageStat = null;
                foreach ($stat->getLanguageStats() as $candidate) {
                    if (strtoupper((string) $candidate->getLanguage()) === $selectedLanguage) {
                        $languageStat = $candidate;
                        break;
                    }
                }

                if ($languageStat === null) {
                    $viewers = 0;
                    $streamers = 0;
                    $score = 0.0;
                } else {
                    $viewers = $languageStat->getViewers();
                    $streamers = $languageStat->getStreamers();
                    $score = $languageStat->calculateScore();
                }
            } else {
                $score = $stat->calculateScore();
            }

            $hour = (int) $stat->getCreatedAt()->format('G');
            $hourlyData[$hour] ??= ['hour' => $hour, 'samples' => 0, 'viewers' => 0, 'streamers' => 0, 'score' => 0.0];
            ++$hourlyData[$hour]['samples'];
            $hourlyData[$hour]['viewers'] += $viewers;
            $hourlyData[$hour]['streamers'] += $streamers;
            $hourlyData[$hour]['score'] += $score;
        }

        foreach ($hourlyData as &$hourData) {
            $hourData['viewers'] = (int) round($hourData['viewers'] / $hourData['samples']);
            $hourData['streamers'] = (int) round($hourData['streamers'] / $hourData['samples']);
            $hourData['score'] = round($hourData['score'] / $hourData['samples'], 2);
        }
        unset($hourData);
        ksort($hourlyData);
        $hours = array_values($hourlyData);

        return $this->render('stat/analytics/daily_summary.html.twig', [
            'game' => $game,
            'days' => $days,
            'day' => $day,
            'availableLanguages' => $availableLanguages,
            'selectedLanguage' => $selectedLanguage,
            'hours' => $hours,
            'bestHour' => $hours === [] ? null : array_reduce($hours, static fn (array $best, array $current): array => $current['score'] > $best['score'] ? $current : $best, $hours[0]),
            'worstHour' => $hours === [] ? null : array_reduce($hours, static fn (array $worst, array $current): array => $current['score'] < $worst['score'] ? $current : $worst, $hours[0]),
        ]);
    }




    #[Route('/graph/analytics/weekly-summary/{id}', name: 'app_analytics_weekly_summary', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function analyticsWeeklySummary(
        Request $request,
        Game $game,
        StatRepository $statRepository,
        LanguageStatRepository $languageStatRepository,
    ): Response
    {
        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $availableLanguages = $languageStatRepository->findDistinctLanguagesForGame($game);
        $selectedLanguage = $this->resolveAnalyticsLanguage($request, $availableLanguages);
        $requestedMetric = $request->query->get('metric', 'score');
        $selectedMetric = is_string($requestedMetric) && in_array($requestedMetric, ['score', 'viewers', 'streamers'], true)
            ? $requestedMetric
            : 'score';
        $metricLabel = match ($selectedMetric) {
            'viewers' => 'Average viewers',
            'streamers' => 'Average streamers',
            default => 'Average SAP',
        };
        $weekData = [];

        foreach ($days as $day) {
            $hourlyValues = [];
            $sampleCount = 0;

            foreach ($statRepository->findByGameAndDay($game, $day) as $stat) {
                ++$sampleCount;
                $viewers = $stat->getViewers();
                $streamers = $stat->getStreamers();

                if ($selectedLanguage === 'all') {
                    $score = $stat->calculateScore();
                } else {
                    $languageStat = null;
                    foreach ($stat->getLanguageStats() as $candidate) {
                        if (strtoupper((string) $candidate->getLanguage()) === $selectedLanguage) {
                            $languageStat = $candidate;
                            break;
                        }
                    }

                    if ($languageStat === null) {
                        $viewers = 0;
                        $streamers = 0;
                        $score = 0.0;
                    } else {
                        $viewers = $languageStat->getViewers();
                        $streamers = $languageStat->getStreamers();
                        $score = $languageStat->calculateScore();
                    }
                }

                $hour = (int) $stat->getCreatedAt()->format('G');
                $hourlyValues[$hour] ??= ['score' => [], 'viewers' => [], 'streamers' => []];
                $hourlyValues[$hour]['score'][] = $score;
                $hourlyValues[$hour]['viewers'][] = $viewers;
                $hourlyValues[$hour]['streamers'][] = $streamers;
            }

            // Average each hour first, then weight every observed hour equally in the day's averages.
            $averageByHour = [];
            foreach ($hourlyValues as $hour => $metrics) {
                foreach ($metrics as $metric => $values) {
                    $averageByHour[$hour][$metric] = array_sum($values) / count($values);
                }
            }
            $hoursWithData = count($averageByHour);
            $dayAverages = ['score' => 0.0, 'viewers' => 0.0, 'streamers' => 0.0];
            if ($hoursWithData > 0) {
                foreach ($dayAverages as $metric => $_) {
                    $dayAverages[$metric] = round(
                        array_sum(array_column($averageByHour, $metric)) / $hoursWithData,
                        2,
                    );
                }
            }

            $weekData[] = [
                'day' => $day,
                ...$dayAverages,
                'samples' => $sampleCount,
                'hours' => $hoursWithData,
            ];
        }

        $maxValue = max(1, ...array_column($weekData, $selectedMetric));
        $chartPoints = [];
        $pathParts = [];
        foreach ($weekData as $index => $point) {
            $chartPoint = $point + [
                'x' => 70 + ($index * 110),
                'y' => 270 - ($point[$selectedMetric] / $maxValue) * 230,
            ];
            $chartPoints[] = $chartPoint;
            $pathParts[] = sprintf('%s %.2f %.2f', $index === 0 ? 'M' : 'L', $chartPoint['x'], $chartPoint['y']);
        }

        $gridLines = [];
        foreach ([0, 0.25, 0.5, 0.75, 1] as $fraction) {
            $gridLines[] = ['y' => 270 - ($fraction * 230), 'value' => $maxValue * $fraction];
        }

        $daysWithData = array_values(array_filter($weekData, static fn (array $point): bool => $point['samples'] > 0));
        $bestDay = $daysWithData === [] ? null : array_reduce(
            $daysWithData,
            static fn (array $best, array $current): array => $current[$selectedMetric] > $best[$selectedMetric] ? $current : $best,
            $daysWithData[0],
        );
        $bestSapDay = $daysWithData === [] ? null : array_reduce(
            $daysWithData,
            static fn (array $best, array $current): array => $current['score'] > $best['score'] ? $current : $best,
            $daysWithData[0],
        );

        return $this->render('stat/analytics/weekly_summary.html.twig', [
            'game' => $game,
            'selectedLanguage' => $selectedLanguage,
            'selectedMetric' => $selectedMetric,
            'metricLabel' => $metricLabel,
            'weekData' => $weekData,
            'chartPoints' => $chartPoints,
            'chartPath' => implode(' ', $pathParts),
            'gridLines' => $gridLines,
            'bestDay' => $bestDay,
            'bestSapDay' => $bestSapDay,
        ]);
    }


    private function resolveLanguage(Request $request, Game $game): string
    {
        $language = $request->query->get('language', 'all');
        if (!is_string($language)) {
            return 'all';
        }
        $language = $this->normalizeLanguageCode($language);
        if ($language === '' || $language === 'ALL') {
            return 'all';
        }

        foreach ($game->getStats() as $stat) {
            foreach ($stat->getLanguageStats() as $languageStat) {
                $languageCode = $this->normalizeLanguageCode($languageStat->getLanguage());
                if ($languageCode === $language) {
                    return $languageCode;
                }
            }
        }

        return 'all';
    }

    /** @param string[] $availableLanguages */
    private function resolveAvailableLanguage(Request $request, array $availableLanguages): string
    {
        $language = $request->query->get('language', 'all');
        if (!is_string($language)) {
            return 'all';
        }

        $language = $this->normalizeLanguageCode($language);

        return in_array($language, $availableLanguages, true) ? $language : 'all';
    }

    /** @param string[] $availableLanguages */
    private function resolveAnalyticsLanguage(Request $request, array $availableLanguages): string
    {
        $requested = $request->query->get('language');
        if (is_string($requested) && trim($requested) !== '') {
            $requested = strtoupper(trim($requested));
            if ($requested === 'ALL') {
                return 'all';
            }
            if (in_array($requested, $availableLanguages, true)) {
                return $requested;
            }
        }

        $user = $this->getUser();
        if ($user instanceof Users) {
            $primaryLanguage = strtoupper(trim((string) $user->getPrimaryLanguage()));
            if (in_array($primaryLanguage, $availableLanguages, true)) {
                return $primaryLanguage;
            }
        }

        foreach ($request->getLanguages() as $preferredLanguage) {
            $preferredLanguage = strtoupper(str_replace('-', '_', trim($preferredLanguage)));
            $baseLanguage = explode('_', $preferredLanguage, 2)[0];
            if (in_array($preferredLanguage, $availableLanguages, true)) {
                return $preferredLanguage;
            }
            if (in_array($baseLanguage, $availableLanguages, true)) {
                return $baseLanguage;
            }
        }

        return 'all';
    }

    private function normalizeLanguageCode(?string $language): string
    {
        return strtoupper(trim($language ?? ''));
    }

    private function resolveRank(Request $request): int
    {
        $rank = $request->query->getInt('rank', 1);

        return max(1, $rank);
    }

    private function resolveMetric(Request $request): string
    {
        $metric = $request->query->get('metric', 'score');

        return is_string($metric) && in_array($metric, ['score', 'viewers', 'streamers'], true)
            ? $metric
            : 'score';
    }

    private function resolveGraphRange(Request $request): string
    {
        $range = $request->query->get('range', '30d');

        return is_string($range) && in_array($range, ['1d', '7d', '30d'], true)
            ? $range
            : '30d';
    }

    private function resolveSearchQuery(Request $request): string
    {
        $query = $request->query->get('q');

        return is_string($query) ? trim($query) : '';
    }
}

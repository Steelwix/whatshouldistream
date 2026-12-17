<?php

namespace App\Controller;

use App\Entity\Game;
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
        $selectedLanguage = $this->resolveLanguage($request, $game);
        $selectedMetric = $this->resolveMetric($request);
        $stats = $statRepository->findBy(['game' => $game], ['createdAt' => 'ASC', 'id' => 'ASC']);
        $history = [];
        $availableLanguages = [];

        foreach ($stats as $stat) {
            foreach ($stat->getLanguageStats() as $candidate) {
                $languageCode = $this->normalizeLanguageCode($candidate->getLanguage());
                if ($languageCode !== '') {
                    $availableLanguages[$languageCode] = $languageCode;
                }
            }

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

        $values = array_column($history, $selectedMetric);
        $maxValue = $values === [] ? 1 : max(1, ...$values);
        $lastIndex = count($history) - 1;
        $pathParts = [];
        $gridLines = [];

        foreach ([0, 0.25, 0.5, 0.75, 1] as $fraction) {
            $gridLines[] = [
                'y' => 178 - ($fraction * 146),
                'value' => $maxValue * $fraction,
            ];
        }

        foreach ($history as $index => &$point) {
            $point['x'] = $lastIndex === 0 ? 320 : 34 + ($index / $lastIndex) * 572;
            $point['y'] = 178 - ($point[$selectedMetric] / $maxValue) * 146;
            $pathParts[] = sprintf('%s %.2f %.2f', $index === 0 ? 'M' : 'L', $point['x'], $point['y']);
        }
        unset($point);

        asort($availableLanguages);

        return new TurboStreamResponse($this->renderView('stat/graph.html.twig', [
            'game' => $game,
            'points' => $history,
            'chartPath' => implode(' ', $pathParts),
            'gridLines' => $gridLines,
            'selectedLanguage' => $selectedLanguage,
            'selectedMetric' => $selectedMetric,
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
    public function analytics(Request $request): Response{

        return $this->render('stat/analytics.html.twig', []);
    }


    #[Route('/graph/analytics/summary', name: 'app_analytics_summary', methods: ['GET'])]
    public function analyticsSummary(): Response
    {
        return $this->render('stat/analytics/summary.html.twig');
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

    private function resolveSearchQuery(Request $request): string
    {
        $query = $request->query->get('q');

        return is_string($query) ? trim($query) : '';
    }
}

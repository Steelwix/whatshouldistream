<?php

namespace App\Controller;

use App\Entity\Users;
use App\Repository\GameRepository;
use App\Repository\LanguageStatRepository;
use App\Repository\StatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    private const int PAGE_SIZE = 12;

    #[Route('/games', name: 'app_explore_games')]
    public function exploreGames(Request $request, GameRepository $gameRepository, LanguageStatRepository $languageStatRepository): Response
    {
        $languages = $languageStatRepository->findDistinctLanguages();
        $user = $this->getUser();
        $defaultLanguage = $user instanceof Users ? $user->getPrimaryLanguage() : null;
        $language = $this->resolveLanguage($request, $languages, $defaultLanguage);
        $favoritesOnly = $user instanceof Users && $request->query->getBoolean('favoritesOnly');
        $searchQuery = $this->resolveSearchQuery($request);
        $userId = $user instanceof Users ? $user->getId() : null;
        [$games, $nextPage] = $this->getGamesPage($gameRepository, 1, $language, $userId, $favoritesOnly, $searchQuery);

        return $this->render('home/index.html.twig', [
            'games' => $games,
            'languages' => $languages,
            'selectedLanguage' => $language ?? 'all',
            'favoritesOnly' => $favoritesOnly,
            'searchQuery' => $searchQuery ?? '',
            'nextUrl' => $nextPage === null
                ? null
                : $this->generateUrl('app_games_page', ['page' => $nextPage, 'language' => $language ?? 'all'] + ($favoritesOnly ? ['favoritesOnly' => 1] : []) + ($searchQuery !== null ? ['q' => $searchQuery] : [])),
        ]);
    }

    #[Route('/games/page/{page}', name: 'app_games_page', requirements: ['page' => '\\d+'], methods: ['GET'])]
    public function gamesPage(int $page, Request $request, GameRepository $gameRepository, LanguageStatRepository $languageStatRepository): Response
    {
        if ($page < 2) {
            throw $this->createNotFoundException();
        }

        $languages = $languageStatRepository->findDistinctLanguages();
        $user = $this->getUser();
        $defaultLanguage = $user instanceof Users ? $user->getPrimaryLanguage() : null;
        $language = $this->resolveLanguage($request, $languages, $defaultLanguage);
        $favoritesOnly = $user instanceof Users && $request->query->getBoolean('favoritesOnly');
        $searchQuery = $this->resolveSearchQuery($request);
        $userId = $user instanceof Users ? $user->getId() : null;
        [$games, $nextPage] = $this->getGamesPage($gameRepository, $page, $language, $userId, $favoritesOnly, $searchQuery);
        $response = $this->render('home/_game_cards.html.twig', [
            'games' => $games,
            'rankOffset' => ($page - 1) * self::PAGE_SIZE,
            'selectedLanguage' => $language ?? 'all',
            'favoritesOnly' => $favoritesOnly,
            'searchQuery' => $searchQuery ?? '',
        ]);
        $response->headers->set(
            'X-Next-Url',
            $nextPage === null
                ? ''
                : $this->generateUrl('app_games_page', ['page' => $nextPage, 'language' => $language ?? 'all'] + ($favoritesOnly ? ['favoritesOnly' => 1] : []) + ($searchQuery !== null ? ['q' => $searchQuery] : [])),
        );

        return $response;
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(
        Request $request,
        GameRepository $gameRepository,
        LanguageStatRepository $languageStatRepository,
        StatRepository $statRepository,
    ): Response
    {
        $languages = $languageStatRepository->findDistinctLanguages();
        $user = $this->getUser();
        $defaultLanguage = $user instanceof Users ? $user->getPrimaryLanguage() : null;
        $language = $this->resolveLanguage($request, $languages, $defaultLanguage);
        $featuredGame = $gameRepository->findLatestGameByViewerCount();
        $featuredGraph = $featuredGame === null
            ? null
            : $this->buildLatestViewerGraph(
                $statRepository->findBy(['game' => $featuredGame], ['createdAt' => 'ASC', 'id' => 'ASC']),
                $language,
            );

        return $this->render('home/landing.html.twig', [
            'featuredGame' => $featuredGame,
            'featuredGraph' => $featuredGraph,
        ]);
    }

    /** @param list<\App\Entity\Stat> $stats
     *  @return array{points: list<array{createdAt: mixed, viewers: int, x: float, y: float}>, chartPath: string, gridLines: list<array{y: float, value: float}>, language: string}
     */
    private function buildLatestViewerGraph(array $stats, ?string $language): array
    {
        $languageViewers = [];
        if ($language !== null) {
            foreach ($stats as $stat) {
                foreach ($stat->getLanguageStats() as $languageStat) {
                    if (strtoupper($languageStat->getLanguage() ?? '') === $language) {
                        $languageViewers[$stat->getId()] = (int) ($languageStat->getViewers() ?? 0);
                        break;
                    }
                }
            }
        }

        $useLanguageData = $language !== null && $languageViewers !== [];
        $viewerCounts = array_map(
            fn ($stat): int => $useLanguageData
                ? ($languageViewers[$stat->getId()] ?? 0)
                : (int) ($stat->getViewers() ?? 0),
            $stats,
        );
        $maxViewers = max(1, ...$viewerCounts);
        $lastIndex = count($stats) - 1;
        $points = [];
        $pathParts = [];

        foreach ($stats as $index => $stat) {
            $viewers = $viewerCounts[$index];
            $point = [
                'createdAt' => $stat->getCreatedAt(),
                'viewers' => $viewers,
                'x' => $lastIndex === 0 ? 320.0 : 34 + ($index / $lastIndex) * 572,
                'y' => 178 - ($viewers / $maxViewers) * 146,
            ];
            $points[] = $point;
            $pathParts[] = sprintf('%s %.2f %.2f', $index === 0 ? 'M' : 'L', $point['x'], $point['y']);
        }

        $gridLines = [];
        foreach ([0, 0.25, 0.5, 0.75, 1] as $fraction) {
            $gridLines[] = [
                'y' => 178 - ($fraction * 146),
                'value' => $maxViewers * $fraction,
            ];
        }

        return [
            'points' => $points,
            'chartPath' => implode(' ', $pathParts),
            'gridLines' => $gridLines,
            'language' => $useLanguageData ? $language : 'all',
        ];
    }


    /** @return array{0: array, 1: int|null} */
    private function getGamesPage(
        GameRepository $gameRepository,
        int $page,
        ?string $language,
        ?int $userId,
        bool $favoritesOnly,
        ?string $searchQuery,
    ): array
    {
        $games = $gameRepository->findPageOrderedByLatestScore(
            ($page - 1) * self::PAGE_SIZE,
            self::PAGE_SIZE + 1,
            $language,
            $userId,
            $favoritesOnly,
            $searchQuery,
        );
        $hasNextPage = count($games) > self::PAGE_SIZE;

        return [
            array_slice($games, 0, self::PAGE_SIZE),
            $hasNextPage ? $page + 1 : null,
        ];
    }

    /** @param string[] $availableLanguages */
    private function resolveLanguage(Request $request, array $availableLanguages, ?string $defaultLanguage = null): ?string
    {
        $language = $request->query->get('language');

        if ($language === null) {
            foreach ($request->getLanguages() as $acceptedLanguage) {
                $acceptedLanguage = strtoupper(str_replace('-', '_', trim($acceptedLanguage)));
                if ($acceptedLanguage === '' || $acceptedLanguage === '*') {
                    continue;
                }

                if (in_array($acceptedLanguage, $availableLanguages, true)) {
                    return $acceptedLanguage;
                }

                $baseLanguage = explode('_', $acceptedLanguage, 2)[0];
                if (in_array($baseLanguage, $availableLanguages, true)) {
                    return $baseLanguage;
                }
            }

            $defaultLanguage = $defaultLanguage === null ? null : strtoupper(trim($defaultLanguage));

            return $defaultLanguage !== null && in_array($defaultLanguage, $availableLanguages, true)
                ? $defaultLanguage
                : null;
        }

        if (!is_string($language)) {
            return null;
        }

        $language = strtoupper(trim($language));
        if ($language === '' || $language === 'ALL') {
            return null;
        }

        return in_array($language, $availableLanguages, true) ? $language : null;
    }

    private function resolveSearchQuery(Request $request): ?string
    {
        $query = $request->query->get('q');
        if (!is_string($query)) {
            return null;
        }

        $query = trim($query);

        return $query === '' ? null : $query;
    }
}

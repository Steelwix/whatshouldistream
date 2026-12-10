<?php

namespace App\Controller;

use App\Entity\Users;
use App\Repository\GameRepository;
use App\Repository\LanguageStatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboStreamResponse;

class HomeController extends AbstractController
{
    private const PAGE_SIZE = 12;

    #[Route('/', name: 'app_home')]
    public function home(Request $request, GameRepository $gameRepository, LanguageStatRepository $languageStatRepository): Response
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

    #[Route('/turbo', name: 'app_turbo_load')]
    public function turboLoad(): TurboStreamResponse
    {
        return new TurboStreamResponse($this->renderView('home/turbo.html.twig'));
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
            return $defaultLanguage !== null && in_array($defaultLanguage, $availableLanguages, true)
                ? $defaultLanguage
                : null;
        }

        if (!is_string($language) || $language === 'all') {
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

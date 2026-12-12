<?php

namespace App\Controller;

use App\Entity\Users;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\Turbo\TurboStreamResponse;

final class FavoriteController extends AbstractController
{
    #[Route('/games/{id}/favorite', name: 'app_game_toggle_favorite', requirements: ['id' => '\\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggle(
        int $id,
        Request $request,
        GameRepository $gameRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $game = $gameRepository->find($id);
        if ($game === null) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('favorite_game_'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        /** @var Users $user */
        $user = $this->getUser();
        $wasFavorite = $user->isFavoriteGame($game);
        if ($wasFavorite) {
            $user->removeFavoriteGame($game);
        } else {
            $user->addFavoriteGame($game);
        }

        $entityManager->flush();

        if (str_contains($request->headers->get('Accept', ''), 'text/vnd.turbo-stream.html')) {
            $response = new TurboStreamResponse();

            if ($wasFavorite && $request->request->getBoolean('favoritesOnly')) {
                return $response->remove('#game-card-'.$game->getId());
            }

            return $response->replace(
                '#favorite-button-'.$game->getId(),
                $this->renderView('home/_favorite_button.html.twig', [
                    'game' => $game,
                    'isFavorite' => !$wasFavorite,
                ]),
            );
        }

        $language = $request->request->get('language', 'all');
        if (!is_string($language) || $language === '') {
            $language = 'all';
        }

        $routeParameters = ['language' => $language];
        if ($request->request->getBoolean('favoritesOnly')) {
            $routeParameters['favoritesOnly'] = 1;
        }
        $searchQuery = $request->request->get('q');
        if (is_string($searchQuery) && trim($searchQuery) !== '') {
            $routeParameters['q'] = trim($searchQuery);
        }
        $routeParameters['_fragment'] = 'game-card-'.$game->getId();

        return $this->redirectToRoute('app_explore_games', $routeParameters);
    }
}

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
        if ($user->isFavoriteGame($game)) {
            $user->removeFavoriteGame($game);
        } else {
            $user->addFavoriteGame($game);
        }

        $entityManager->flush();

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

        return $this->redirectToRoute('app_explore_games', $routeParameters);
    }
}

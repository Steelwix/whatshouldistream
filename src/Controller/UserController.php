<?php

namespace App\Controller;

use App\Entity\Users;
use App\Form\UserProfileFormType;
use App\Repository\LanguageStatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserController extends AbstractController
{
    #[Route('/user/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function userEdit(
        Request $request,
        LanguageStatRepository $languageStatRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        /** @var Users $user */
        $user = $this->getUser();
        $form = $this->createForm(UserProfileFormType::class, $user, [
            'languages' => $languageStatRepository->findDistinctLanguages(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Your profile has been updated.');

            return $this->redirectToRoute('app_user_edit');
        }

        return $this->render('user/edit.html.twig', [
            'profileForm' => $form,
        ]);
    }
}

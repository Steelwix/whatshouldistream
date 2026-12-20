<?php

namespace App\Controller;

use App\Entity\Users;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

//    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
//    public function register(Request $request): Response
//    {
//        $user = new Users();
//        $form = $this->createForm(RegistrationFormType::class, $user);
//        $form->handleRequest($request);
//
//        if ($form->isSubmitted() && $form->isValid()) {
//            $plainPassword = $form->get('plainPassword')->getData();
//            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
//
//            $this->entityManager->persist($user);
//            $this->entityManager->flush();
//
//            $this->addFlash('success', 'Your account has been created. You can now log in.');
//
//            return $this->redirectToRoute('app_login');
//        }
//
//        return $this->render('security/register.html.twig', [
//            'registrationForm' => $form,
//        ]);
//    }
}

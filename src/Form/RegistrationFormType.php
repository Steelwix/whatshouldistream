<?php

namespace App\Form;

use App\Entity\Users;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email address',
                'attr' => [
                    'autocomplete' => 'email',
                    'class' => 'form-control',
                    'maxlength' => 180,
                ],
                'constraints' => [
                    new NotBlank(message: 'Enter an email address.'),
                    new \Symfony\Component\Validator\Constraints\Email(message: 'Enter a valid email address.'),
                    new Length(max: 180),
                ],
            ])
            ->add('username', TextType::class, [
                'label' => 'Username',
                'attr' => [
                    'autocomplete' => 'username',
                    'class' => 'form-control',
                    'maxlength' => 180,
                ],
                'constraints' => [
                    new NotBlank(message: 'Enter a username.'),
                    new Length(min: 3, max: 180),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'The passwords must match.',
                'first_options' => [
                    'label' => 'Password',
                    'attr' => ['autocomplete' => 'new-password', 'class' => 'form-control'],
                ],
                'second_options' => [
                    'label' => 'Confirm password',
                    'attr' => ['autocomplete' => 'new-password', 'class' => 'form-control'],
                ],
                'constraints' => [
                    new NotBlank(message: 'Enter a password.'),
                    new Length(
                        min: 8,
                        max: 4096,
                        minMessage: 'The password must contain at least {{ limit }} characters.',
                        maxMessage: 'The password cannot be longer than {{ limit }} characters.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Users::class,
        ]);
    }
}

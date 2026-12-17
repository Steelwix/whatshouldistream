<?php

namespace App\Form;

use App\Entity\Users;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class UserProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $languageChoices = [];
        foreach ($options['languages'] as $language) {
            $languageChoices[strtoupper($language)] = $language;
        }

        $builder
            ->add('primaryLanguage', ChoiceType::class, [
                'label' => 'Primary language',
                'choices' => $languageChoices,
                'placeholder' => 'No preference',
                'required' => false,
                'attr' => ['class' => 'form-select'],
                'help' => 'This language will be selected by default on the game rankings page.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Users::class,
            'languages' => [],
        ]);
        $resolver->setAllowedTypes('languages', 'array');
    }
}

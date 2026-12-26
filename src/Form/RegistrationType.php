<?php

declare(strict_types=1);

namespace App\Form;

use App\Account\RegistrationInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<RegistrationInput>
 */
final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstname', TextType::class, [
                'label' => 'form.firstname',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'given-name', 'placeholder' => 'auth.ph_firstname'],
            ])
            ->add('lastname', TextType::class, [
                'label' => 'form.lastname',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'family-name', 'placeholder' => 'auth.ph_lastname'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'form.email',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'email', 'placeholder' => 'auth.ph_email'],
            ])
            ->add('plainPassword', RepeatedPasswordType::class)
            ->add('agreeTerms', CheckboxType::class, ['label' => 'form.agree_terms']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => RegistrationInput::class]);
    }

    /**
     * Nom d'origine des champs, connu des gestionnaires de mots de passe des membres.
     */
    public function getBlockPrefix(): string
    {
        return 'registration_form';
    }
}

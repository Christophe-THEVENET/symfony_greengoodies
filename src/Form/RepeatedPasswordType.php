<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Mot de passe à choisir, saisi deux fois.
 *
 * @extends AbstractType<string>
 */
final class RepeatedPasswordType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'type' => PasswordType::class,
            'empty_data' => '',
            'invalid_message' => 'Les mots de passe doivent être identiques.',
            'options' => ['attr' => ['autocomplete' => 'new-password']],
            'first_options' => ['label' => 'form.password', 'help' => 'auth.password_help'],
            'second_options' => ['label' => 'form.password_confirm'],
        ]);
    }

    public function getParent(): string
    {
        return RepeatedType::class;
    }
}

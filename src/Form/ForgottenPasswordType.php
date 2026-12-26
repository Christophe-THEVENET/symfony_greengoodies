<?php

declare(strict_types=1);

namespace App\Form;

use App\Account\ForgottenPasswordInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ForgottenPasswordInput>
 */
final class ForgottenPasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('email', EmailType::class, [
            'label' => 'form.email',
            'empty_data' => '',
            'attr' => ['autocomplete' => 'email', 'placeholder' => 'auth.ph_email'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ForgottenPasswordInput::class]);
    }
}

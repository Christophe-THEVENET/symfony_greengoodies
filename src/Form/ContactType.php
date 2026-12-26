<?php

declare(strict_types=1);

namespace App\Form;

use App\Contact\ContactInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ContactInput>
 */
final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'contact.name',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'name', 'placeholder' => 'contact.name_placeholder'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'contact.email',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'email', 'placeholder' => 'contact.email_placeholder'],
            ])
            ->add('subject', TextType::class, [
                'label' => 'contact.subject',
                'empty_data' => '',
                'attr' => ['placeholder' => 'contact.subject_placeholder'],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'contact.message',
                'empty_data' => '',
                'attr' => ['rows' => 6, 'placeholder' => 'contact.message_placeholder'],
            ])
            // Champ piège : caché aux humains, lecteurs d'écran compris
            ->add('website', TextType::class, [
                'label' => false,
                'required' => false,
                'attr' => ['autocomplete' => 'off', 'tabindex' => -1, 'aria-hidden' => 'true'],
                'row_attr' => ['class' => 'field--trap'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ContactInput::class]);
    }
}

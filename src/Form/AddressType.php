<?php

declare(strict_types=1);

namespace App\Form;

use App\Account\AddressInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<AddressInput>
 */
final class AddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, [
                'label' => 'address.label',
                'empty_data' => '',
                'attr' => ['placeholder' => 'address.label_placeholder'],
            ])
            ->add('line1', TextType::class, [
                'label' => 'address.line1',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'address-line1', 'placeholder' => 'address.line1_placeholder'],
            ])
            ->add('line2', TextType::class, [
                'label' => 'address.line2',
                'required' => false,
                'attr' => ['autocomplete' => 'address-line2', 'placeholder' => 'address.line2_placeholder'],
            ])
            ->add('postalCode', TextType::class, [
                'label' => 'address.postal_code',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'postal-code', 'inputmode' => 'numeric'],
            ])
            ->add('city', TextType::class, [
                'label' => 'address.city',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'address-level2'],
            ])
            ->add('country', TextType::class, [
                'label' => 'address.country',
                'empty_data' => '',
                'attr' => ['autocomplete' => 'country-name'],
            ])
            ->add('isDefault', CheckboxType::class, ['label' => 'address.is_default', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => AddressInput::class]);
    }
}

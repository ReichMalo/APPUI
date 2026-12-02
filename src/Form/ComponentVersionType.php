<?php

namespace App\Form;

use App\Entity\ComponentVersion;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ComponentVersionType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('version', TextType::class, [
                'label' => 'Version',
                'required' => true,
                'empty_data' => '',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => '1.0.0',
                    'maxlength' => 30,
                ],
            ])
            ->add('code', TextareaType::class, [
                'label' => 'Code',
                'required' => true,
                'empty_data' => '',
                'help' => 'Le code HTML/CSS/JS du composant.',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => [
                    'class' => 'form-control font-monospace',
                    'rows' => 15,
                ],
            ])
            ->add('changelog', TextareaType::class, [
                'label' => 'Changelog',
                'required' => false,
                'help' => 'Décrivez les changements apportés dans cette version.',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ComponentVersion::class,
        ]);
    }
}
<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Component;
use App\Entity\Tag;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ComponentType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du composant',
                'empty_data' => '',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'row_attr' => ['class' => 'mb-3'],
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,
                ],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'empty_data' => '',
                'choices' => [
                    'Brouillon' => 'draft',
                    'Publié' => 'published',
                ],
                'placeholder' => 'Choisissez un statut',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('type', \Symfony\Component\Form\Extension\Core\Type\EnumType::class, [
                'class' => \App\Enum\ComponentType::class,
                'choice_label' => fn(\App\Enum\ComponentType $choice) => $choice->value,
                'label' => 'Type de composant (thème)',
                'required' => false,
                'placeholder' => 'Sélectionnez un type',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'required' => false,
                'placeholder' => 'Aucune catégorie',
                'row_attr' => ['class' => 'mb-3'],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('tags', EntityType::class, [
                'class' => Tag::class,
                'choice_label' => 'name',
                'label' => 'Tags',
                'multiple' => true,
                'required' => false,
                'row_attr' => ['class' => 'mb-3'],
                'attr' => ['class' => 'form-select'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Component::class,
        ]);
    }
}
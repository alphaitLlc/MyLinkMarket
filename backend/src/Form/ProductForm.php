<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Category;
use App\Entity\ProductVariant;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{
    TextType,
    TextareaType,
    NumberType,
    IntegerType,
    CheckboxType,
    CollectionType,
    ChoiceType,
    UrlType
};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ProductForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Informations de base
            ->add('name', TextType::class, [
                'label' => 'Nom du produit',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(['min' => 3, 'max' => 255])
                ]
            ])
            ->add('sku', TextType::class, [
                'label' => 'Référence (SKU)',
                'constraints' => [
                    new Assert\NotBlank()
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description complète',
                'required' => false,
                'attr' => ['rows' => 5]
            ])
            ->add('shortDescription', TextareaType::class, [
                'label' => 'Description courte',
                'required' => false,
                'attr' => ['rows' => 3]
            ])
            
            // Prix et stock
            ->add('price', NumberType::class, [
                'label' => 'Prix',
                'scale' => 2,
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\PositiveOrZero()
                ]
            ])
            ->add('originalPrice', NumberType::class, [
                'label' => 'Ancien prix',
                'required' => false,
                'scale' => 2,
                'constraints' => [
                    new Assert\PositiveOrZero()
                ]
            ])
            ->add('stock', IntegerType::class, [
                'label' => 'Stock initial',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\GreaterThanOrEqual(0)
                ]
            ])
            
            // Images
            ->add('image', UrlType::class, [
                'label' => 'Image principale (URL)',
                'required' => false
            ])
            ->add('images', CollectionType::class, [
                'label' => 'Galerie d\'images',
                'entry_type' => UrlType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'delete_empty' => true,
                'required' => false,
                'prototype' => true,
                'by_reference' => false,
                'entry_options' => [
                    'label' => false,
                    'attr' => ['class' => 'image-field'],
                ],
                'attr' => ['class' => 'image-collection'],
            ])
            
            // Catégories
            ->add('categories', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => false,
                'label' => 'Catégories',
                'constraints' => [
                    new Assert\Count(['min' => 1, 'minMessage' => 'Veuillez sélectionner au moins une catégorie'])
                ]
            ])
            
            // Statut et visibilité
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Brouillon' => Product::STATUS_DRAFT,
                    'Actif' => Product::STATUS_ACTIVE,
                    'Archivé' => Product::STATUS_ARCHIVED,
                    'Rupture de stock' => Product::STATUS_OUT_OF_STOCK,
                ],
                'constraints' => [
                    new Assert\NotBlank()
                ]
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Actif',
                'required' => false
            ])
            ->add('isFeatured', CheckboxType::class, [
                'label' => 'Mise en avant',
                'required' => false
            ])
            ->add('isNew', CheckboxType::class, [
                'label' => 'Nouveau produit',
                'required' => false
            ])
            ->add('hasVariants', CheckboxType::class, [
                'label' => 'Avec variantes',
                'required' => false,
                'mapped' => false,
                'data' => $options['has_variants'] ?? false,
            ])
            
            // Livraison
            ->add('weight', NumberType::class, [
                'label' => 'Poids',
                'required' => false,
                'constraints' => [
                    new Assert\GreaterThanOrEqual(0)
                ]
            ])
            ->add('weightUnit', ChoiceType::class, [
                'label' => 'Unité de poids',
                'choices' => [
                    'kg' => 'kg',
                    'g' => 'g',
                    'lb' => 'lb',
                    'oz' => 'oz'
                ],
                'required' => true
            ])
            
            // Spécifications
            ->add('specifications', CollectionType::class, [
                'label' => 'Spécifications techniques',
                'entry_type' => TextType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'delete_empty' => true,
                'required' => false,
                'prototype' => true,
                'by_reference' => false,
                'entry_options' => [
                    'label' => false,
                    'attr' => ['class' => 'specification-field'],
                ],
                'attr' => ['class' => 'specifications-collection'],
            ])
            
            // Informations complémentaires
            ->add('brand', TextType::class, [
                'label' => 'Marque',
                'required' => false
            ])
            ->add('model', TextType::class, [
                'label' => 'Modèle',
                'required' => false
            ])
            ->add('gtin', TextType::class, [
                'label' => 'Code-barres (GTIN)',
                'required' => false
            ])
            ->add('mpn', TextType::class, [
                'label' => 'Référence fabricant (MPN)',
                'required' => false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
            'has_variants' => false,
        ]);
    }
}

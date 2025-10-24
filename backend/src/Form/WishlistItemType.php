<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Wishlist;
use App\Entity\WishlistItem;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WishlistItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantity')
            ->add('variantData')
            ->add('note')
            ->add('addedAt', null, [
                'widget' => 'single_text'
            ])
            ->add('priority')
            ->add('reserved')
            ->add('reservedBy')
            ->add('wishlist', EntityType::class, [
                'class' => Wishlist::class,
                'choice_label' => 'id',
            ])
            ->add('product', EntityType::class, [
                'class' => Product::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WishlistItem::class,
        ]);
    }
}

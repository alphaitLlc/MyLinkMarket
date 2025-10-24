<?php

namespace App\Form;

use App\Entity\SocialShare;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SocialShareType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('platform')
            ->add('entityType')
            ->add('entityId')
            ->add('url')
            ->add('utmParams')
            ->add('createdAt')
            ->add('ipAddress')
            ->add('userAgent')
            ->add('country')
            ->add('clickCount')
            ->add('lastClickAt')
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SocialShare::class,
        ]);
    }
}

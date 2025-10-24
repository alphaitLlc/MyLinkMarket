<?php

namespace App\Form;

use App\Entity\LiveStream;
use App\Entity\Product;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LiveStreamType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title')
            ->add('description')
            ->add('status')
            ->add('scheduledAt')
            ->add('startedAt')
            ->add('endedAt')
            ->add('streamKey')
            ->add('streamUrl')
            ->add('playbackUrl')
            ->add('thumbnail')
            ->add('viewerCount')
            ->add('maxViewers')
            ->add('totalViews')
            ->add('revenue')
            ->add('ordersCount')
            ->add('settings')
            ->add('tags')
            ->add('isPublic')
            ->add('allowChat')
            ->add('recordStream')
            ->add('recordingUrl')
            ->add('createdAt')
            ->add('updatedAt')
            ->add('streamer', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
            ->add('products', EntityType::class, [
                'class' => Product::class,
                'choice_label' => 'id',
                'multiple' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LiveStream::class,
        ]);
    }
}

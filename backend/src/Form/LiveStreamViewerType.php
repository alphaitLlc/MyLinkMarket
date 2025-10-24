<?php

namespace App\Form;

use App\Entity\LiveStream;
use App\Entity\LiveStreamViewer;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LiveStreamViewerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('sessionId')
            ->add('ipAddress')
            ->add('userAgent')
            ->add('joinedAt')
            ->add('leftAt')
            ->add('watchDuration')
            ->add('isActive')
            ->add('messageCount')
            ->add('likeCount')
            ->add('metadata')
            ->add('viewerType')
            ->add('liveStream', EntityType::class, [
                'class' => LiveStream::class,
                'choice_label' => 'id',
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LiveStreamViewer::class,
        ]);
    }
}

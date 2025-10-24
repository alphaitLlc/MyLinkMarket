<?php

namespace App\Form;

use App\Entity\LiveStream;
use App\Entity\LiveStreamMessage;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LiveStreamMessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content')
            ->add('type')
            ->add('metadata')
            ->add('createdAt')
            ->add('isVisible')
            ->add('isPinned')
            ->add('updatedAt')
            ->add('likeCount')
            ->add('replyCount')
            ->add('moderationStatus')
            ->add('moderationReason')
            ->add('liveStream', EntityType::class, [
                'class' => LiveStream::class,
                'choice_label' => 'id',
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
            ->add('parentMessage', EntityType::class, [
                'class' => LiveStreamMessage::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LiveStreamMessage::class,
        ]);
    }
}

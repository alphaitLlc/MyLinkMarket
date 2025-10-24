<?php

namespace App\Form;

use App\Entity\SupportMessage;
use App\Entity\SupportTicket;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SupportMessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('message')
            ->add('attachments')
            ->add('isRead')
            ->add('createdAt', null, [
                'widget' => 'single_text'
            ])
            ->add('readAt', null, [
                'widget' => 'single_text'
            ])
            ->add('isInternalNote')
            ->add('messageFormat')
            ->add('ticket', EntityType::class, [
                'class' => SupportTicket::class,
                'choice_label' => 'id',
            ])
            ->add('sender', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SupportMessage::class,
        ]);
    }
}

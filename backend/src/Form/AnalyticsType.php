<?php

namespace App\Form;

use App\Entity\Analytics;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AnalyticsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('eventType')
            ->add('eventName')
            ->add('properties')
            ->add('value')
            ->add('currency')
            ->add('source')
            ->add('medium')
            ->add('campaign')
            ->add('sessionId')
            ->add('ipAddress')
            ->add('userAgent')
            ->add('referrer')
            ->add('country')
            ->add('city')
            ->add('device')
            ->add('browser')
            ->add('os')
            ->add('createdAt')
            ->add('eventDate')
            ->add('eventHour')
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Analytics::class,
        ]);
    }
}

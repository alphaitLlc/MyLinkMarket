<?php

namespace App\Form;

use App\Entity\Subscription;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SubscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plan')
            ->add('status')
            ->add('price')
            ->add('currency')
            ->add('billingCycle')
            ->add('startsAt', null, [
                'widget' => 'single_text'
            ])
            ->add('endsAt', null, [
                'widget' => 'single_text'
            ])
            ->add('cancelledAt', null, [
                'widget' => 'single_text'
            ])
            ->add('autoRenew')
            ->add('features')
            ->add('createdAt', null, [
                'widget' => 'single_text'
            ])
            ->add('updatedAt', null, [
                'widget' => 'single_text'
            ])
            ->add('trialDays')
            ->add('trialEndsAt', null, [
                'widget' => 'single_text'
            ])
            ->add('paymentMethodId')
            ->add('stripeSubscriptionId')
            ->add('paypalSubscriptionId')
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Subscription::class,
        ]);
    }
}

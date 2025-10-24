<?php

namespace App\Form;

use App\Entity\KYCDocument;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class KYCDocumentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type')
            ->add('filePath')
            ->add('fileHash')
            ->add('status')
            ->add('rejectionReason')
            ->add('uploadedAt')
            ->add('verifiedAt')
            ->add('metadata')
            ->add('verifiedBy')
            ->add('expiresAt')
            ->add('originalFilename')
            ->add('fileSize')
            ->add('mimeType')
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => KYCDocument::class,
        ]);
    }
}

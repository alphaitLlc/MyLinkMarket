<?php

namespace App\Controller\Admin;

use App\Entity\Address;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CountryField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;

class AddressCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Address::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Adresse')
            ->setEntityLabelInPlural('Adresses')
            ->setPageTitle('index', 'Gestion des adresses')
            ->setPageTitle('new', 'Créer une adresse')
            ->setPageTitle('edit', 'Modifier l\'adresse')
            ->setPageTitle('detail', 'Détails de l\'adresse')
            ->setSearchFields(['fullName', 'street', 'city', 'postalCode'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(30);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('user')
            ->add('isDefault')
            ->add('type')
            ->add('country')
            ->add('city');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::EDIT, function (Action $action) {
                return $action->setIcon('fa fa-edit')->setLabel(false);
            })
            ->update(Crud::PAGE_INDEX, Action::DELETE, function (Action $action) {
                return $action->setIcon('fa fa-trash')->setLabel(false);
            })
            ->update(Crud::PAGE_INDEX, Action::DETAIL, function (Action $action) {
                return $action->setIcon('fa fa-eye')->setLabel(false);
            });
    }

    public function configureFields(string $pageName): iterable
    {
        $fields = [
            IdField::new('id')
                ->hideOnForm()
                ->hideOnIndex(),
            
            TextField::new('fullName', 'Nom complet')
                ->setColumns('col-md-6'),
                
            TextField::new('street', 'Adresse')
                ->setColumns('col-md-6'),
                
            TextField::new('postalCode', 'Code postal')
                ->setColumns('col-md-2'),
                
            TextField::new('city', 'Ville')
                ->setColumns('col-md-4'),
                
            CountryField::new('country', 'Pays')
                ->setFormTypeOption('preferred_choices', ['FR', 'BE', 'CH', 'LU', 'CA'])
                ->setColumns('col-md-3'),
                
            TextField::new('phone', 'Téléphone')
                ->hideOnIndex()
                ->setColumns('col-md-3'),
                
            TextField::new('type', 'Type')
                ->setColumns('col-md-2'),
                
            BooleanField::new('isDefault', 'Par défaut')
                ->renderAsSwitch(false)
                ->setColumns('col-md-2'),
                
            AssociationField::new('user', 'Utilisateur')
                ->setCrudController(UserCrudController::class)
                ->setColumns('col-md-4'),
        ];

        if ($pageName === Crud::PAGE_INDEX) {
            $fields = [
                TextField::new('fullName', 'Nom complet')
                    ->setTemplatePath('admin/fields/full_name.html.twig'),
                TextField::new('street', 'Adresse'),
                TextField::new('postalCode', 'CP'),
                TextField::new('city', 'Ville'),
                TextField::new('country', 'Pays')
                    ->formatValue(fn ($value) => $value ? \Symfony\Component\Intl\Countries::getName($value) : ''),
                BooleanField::new('isDefault', 'Défaut')
                    ->renderAsSwitch(false),
            ];
        }

        if ($pageName === Crud::PAGE_DETAIL) {
            $fields = [
                'id',
                'fullName',
                'street',
                'postalCode',
                'city',
                'country',
                'phone',
                'type',
                'isDefault',
                'createdAt',
                'updatedAt',
            ];
        }

        return $fields;
    }
}

<?php

namespace App\Controller\Admin;

use App\Entity\Cart;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;

class CartCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Cart::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setPageTitle('index', 'Paniers')
            ->setPageTitle('detail', 'Détails du panier')
            ->setPageTitle('edit', 'Modifier le panier')
            ->setSearchFields(['user.email', 'id'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW); // Désactive la création de panier depuis l'admin
    }

    public function configureFields(string $pageName): iterable
    {
        $fields = [
            IdField::new('id')
                ->hideOnForm(),
            
            AssociationField::new('user', 'Client')
                ->setRequired(true)
                ->setHelp('Client associé à ce panier'),
                
            NumberField::new('total', 'Total')
                ->setNumDecimals(2)
                ->setCurrency('EUR')
                ->setHelp('Montant total du panier'),
                
            DateTimeField::new('createdAt', 'Créé le')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->hideOnForm(),
                
            DateTimeField::new('updatedAt', 'Mis à jour le')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->hideOnForm(),
        ];

        if ($pageName === Crud::PAGE_DETAIL || $pageName === Crud::PAGE_EDIT) {
            $fields[] = CollectionField::new('items', 'Articles')
                ->setTemplatePath('admin/fields/cart_items.html.twig')
                ->onlyOnDetail();
        }

        return $fields;
    }
}

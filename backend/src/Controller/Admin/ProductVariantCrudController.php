<?php

namespace App\Controller\Admin;

use App\Entity\ProductVariant;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use App\Controller\Admin\BaseCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;

class ProductVariantCrudController extends BaseCrudController
{
    public static function getEntityFqcn(): string
    {
        return ProductVariant::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Variante de produit')
            ->setEntityLabelInPlural('Variantes de produit')
            ->setSearchFields(['sku', 'color', 'size', 'material'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(30);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn(Action $a) => $a->setIcon('fa fa-edit')->setLabel(false))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn(Action $a) => $a->setIcon('fa fa-trash')->setLabel(false))
            ->update(Crud::PAGE_INDEX, Action::DETAIL, fn(Action $a) => $a->setIcon('fa fa-eye')->setLabel(false));
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm()->hideOnIndex(),

            AssociationField::new('product', 'Produit')->setRequired(true),

            TextField::new('sku', 'SKU')->setColumns('col-md-3'),

            MoneyField::new('price', 'Prix')->setCurrency('EUR')->setStoredAsCents(false)->setColumns('col-md-3'),
            MoneyField::new('originalPrice', 'Prix original')->setCurrency('EUR')->setStoredAsCents(false)->setColumns('col-md-3')->hideOnIndex(),

            IntegerField::new('stock', 'Stock')->setColumns('col-md-2'),
            IntegerField::new('lowStockThreshold', 'Seuil bas')->setColumns('col-md-2')->hideOnIndex(),

            BooleanField::new('isActive', 'Actif')->renderAsSwitch(false)->setColumns('col-md-2'),

            ArrayField::new('attributes', 'Attributs')->hideOnIndex(),

            TextField::new('color', 'Couleur')->setColumns('col-md-3')->hideOnIndex(),
            TextField::new('size', 'Taille')->setColumns('col-md-3')->hideOnIndex(),
            TextField::new('material', 'Matériau')->setColumns('col-md-3')->hideOnIndex(),

            NumberField::new('weight', 'Poids')->setNumDecimals(2)->setColumns('col-md-2')->hideOnIndex(),
            NumberField::new('length', 'Longueur')->setNumDecimals(2)->setColumns('col-md-2')->hideOnIndex(),
            NumberField::new('width', 'Largeur')->setNumDecimals(2)->setColumns('col-md-2')->hideOnIndex(),
            NumberField::new('height', 'Hauteur')->setNumDecimals(2)->setColumns('col-md-2')->hideOnIndex(),

            DateTimeField::new('createdAt', 'Créé le')->hideOnForm(),
            DateTimeField::new('updatedAt', 'Mis à jour le')->hideOnForm(),
        ];
    }
}

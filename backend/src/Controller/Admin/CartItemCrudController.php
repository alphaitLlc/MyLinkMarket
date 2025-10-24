<?php

namespace App\Controller\Admin;

use App\Entity\CartItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;

class CartItemCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CartItem::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setPageTitle('index', 'Articles de panier')
            ->setPageTitle('detail', 'Détails de l\'article')
            ->setPageTitle('edit', 'Modifier l\'article')
            ->setSearchFields(['product.name', 'variant.name'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_EDIT, Action::INDEX)
            ->add(Crud::PAGE_EDIT, Action::DETAIL)
            ->add(Crud::PAGE_NEW, Action::INDEX)
            ->update(Crud::PAGE_INDEX, Action::NEW, function (Action $action) {
                return $action->setIcon('fa fa-plus')->setLabel('Nouvel article');
            });
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')
            ->hideOnForm()
            ->setHelp('Identifiant unique de l\'article');

        yield AssociationField::new('cart', 'Panier')
            ->setRequired(true)
            ->setHelp('Panier contenant cet article')
            ->setFormTypeOption('query_builder', function ($er) {
                return $er->createQueryBuilder('c')
                    ->orderBy('c.id', 'ASC');
            });

        yield AssociationField::new('product', 'Produit')
            ->setRequired(true)
            ->setHelp('Produit sélectionné')
            ->setFormTypeOption('query_builder', function ($er) {
                return $er->createQueryBuilder('p')
                    ->where('p.isActive = true')
                    ->orderBy('p.name', 'ASC');
            });

        yield AssociationField::new('variant', 'Variante')
            ->setHelp('Variante du produit (si applicable)')
            ->setFormTypeOption('query_builder', function ($er) {
                return $er->createQueryBuilder('v')
                    ->join('v.product', 'p')
                    ->where('p.isActive = true')
                    ->orderBy('p.name', 'ASC')
                    ->addOrderBy('v.name', 'ASC');
            });

        yield IntegerField::new('quantity', 'Quantité')
            ->setHelp('Quantité ajoutée au panier')
            ->setDefault(1);

        yield NumberField::new('price', 'Prix unitaire')
            ->setNumDecimals(2)
            ->setCurrency('EUR')
            ->setHelp('Prix unitaire au moment de l\'ajout au panier');

        if ($pageName === Crud::PAGE_INDEX || $pageName === Crud::PAGE_DETAIL) {
            yield NumberField::new('total', 'Total')
                ->setNumDecimals(2)
                ->setCurrency('EUR')
                ->setTemplatePath('admin/fields/money.html.twig');
        }

        yield TextareaField::new('notes', 'Notes')
            ->hideOnIndex()
            ->setHelp('Notes supplémentaires sur cet article');

        yield DateTimeField::new('createdAt', 'Créé le')
            ->setFormat('dd/MM/yyyy HH:mm')
            ->hideOnForm();

        yield DateTimeField::new('updatedAt', 'Mis à jour le')
            ->setFormat('dd/MM/yyyy HH:mm')
            ->hideOnForm()
            ->hideOnIndex();
    }
}

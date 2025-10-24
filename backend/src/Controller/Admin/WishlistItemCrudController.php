<?php

namespace App\Controller\Admin;

use App\Entity\WishlistItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;

class WishlistItemCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return WishlistItem::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setPageTitle('index', 'Éléments des listes de souhaits')
            ->setPageTitle('detail', 'Détails de l\'élément')
            ->setPageTitle('edit', 'Modifier l\'élément')
            ->setSearchFields([
                'product.name',
                'wishlist.user.email',
                'wishlist.name'
            ])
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
                return $action->setIcon('fa fa-plus')->setLabel('Nouvel élément');
            });
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')
            ->hideOnForm()
            ->hideOnIndex()
            ->setHelp('Identifiant unique de l\'élément');

        yield AssociationField::new('wishlist', 'Liste de souhaits')
            ->setRequired(true)
            ->setHelp('Liste de souhaits associée')
            ->formatValue(function ($value, $entity) {
                return $entity->getWishlist() ? 
                    sprintf('%s (Client: %s)', 
                        $entity->getWishlist()->getName(),
                        $entity->getWishlist()->getUser()->getEmail()
                    ) : '';
            });

        yield AssociationField::new('product', 'Produit')
            ->setRequired(true)
            ->setHelp('Produit ajouté à la liste')
            ->formatValue(function ($value, $entity) {
                return $entity->getProduct() ? 
                    sprintf('%s (%.2f €)', 
                        $entity->getProduct()->getName(),
                        $entity->getProduct()->getPrice()
                    ) : '';
            });

        yield AssociationField::new('productVariant', 'Variante')
            ->setHelp('Variante du produit (si applicable)')
            ->formatValue(function ($value, $entity) {
                if (!$entity->getProductVariant()) return '';
                return sprintf('%s (%.2f €)', 
                    $entity->getProductVariant()->getName(),
                    $entity->getProductVariant()->getPrice()
                );
            });

        yield NumberField::new('quantity', 'Quantité')
            ->setHelp('Quantité souhaitée')
            ->setDefault(1);

        yield TextareaField::new('comment', 'Commentaire')
            ->hideOnIndex()
            ->setHelp('Commentaire optionnel sur cet article');

        yield BooleanField::new('isPurchased', 'Acheté')
            ->renderAsSwitch($pageName !== Crud::PAGE_INDEX)
            ->setHelp('Cocher si l\'article a été acheté');

        yield NumberField::new('purchasedPrice', 'Prix d\'achat')
            ->hideOnIndex()
            ->setHelp('Pix payé (si acheté)')
            ->setNumDecimals(2)
            ->setCurrency('EUR');

        yield DateTimeField::new('purchasedAt', 'Date d\'achat')
            ->setFormat('dd/MM/yyyy HH:mm')
            ->hideOnIndex()
            ->setHelp('Date à laquelle l\'article a été acheté');

        yield DateTimeField::new('createdAt', 'Créé le')
            ->setFormat('dd/MM/yyyy HH:mm')
            ->hideOnForm();

        yield DateTimeField::new('updatedAt', 'Mis à jour le')
            ->setFormat('dd/MM/yyyy HH:mm')
            ->hideOnForm()
            ->hideOnIndex();
    }
}

<?php

namespace App\Controller\Admin;

use App\Entity\Wishlist;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;

class WishlistCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Wishlist::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setPageTitle('index', 'Listes de souhaits')
            ->setPageTitle('detail', 'Détails de la liste')
            ->setPageTitle('edit', 'Modifier la liste')
            ->setSearchFields(['user.email', 'name'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_EDIT, Action::INDEX)
            ->add(Crud::PAGE_EDIT, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::NEW, function (Action $action) {
                return $action->setIcon('fa fa-plus')->setLabel('Nouvelle liste');
            });
    }

    public function configureFields(string $pageName): iterable
    {
        // Champs communs à toutes les vues
        $fields = [
            IdField::new('id')
                ->hideOnForm()
                ->hideOnIndex()
                ->setHelp('Identifiant unique de la liste'),
            
            AssociationField::new('user', 'Client')
                ->setRequired(true)
                ->setHelp('Propriétaire de la liste')
                ->setFormTypeOption('query_builder', function ($er) {
                    return $er->createQueryBuilder('u')
                        ->orderBy('u.email', 'ASC');
                }),
                
            TextField::new('name', 'Nom')
                ->setHelp('Nom de la liste de souhaits')
                ->setMaxLength(255),
                
            DateTimeField::new('createdAt', 'Créée le')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->hideOnForm(),
                
            DateTimeField::new('updatedAt', 'Mise à jour le')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->hideOnForm(),
        ];

        // Champs supplémentaires pour la vue détaillée
        if ($pageName === Crud::PAGE_DETAIL || $pageName === Crud::PAGE_EDIT) {
            $fields[] = CollectionField::new('items', 'Articles')
                ->setTemplatePath('admin/fields/wishlist_items.html.twig')
                ->onlyOnDetail();
        }

        return $fields;
    }
}

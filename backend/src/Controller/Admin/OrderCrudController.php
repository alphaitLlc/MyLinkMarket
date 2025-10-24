<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

class OrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setPageTitle('index', 'Commandes')
            ->setPageTitle('detail', 'Détails de la commande')
            ->setPageTitle('edit', 'Modifier la commande')
            ->setSearchFields([
                'orderNumber',
                'user.email',
                'user.firstName',
                'user.lastName',
                'shippingAddress.firstName',
                'shippingAddress.lastName'
            ])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(30);
    }

    public function configureActions(Actions $actions): Actions
    {
        // Ajouter des actions personnalisées
        $viewInvoice = Action::new('invoice', 'Facture', 'fa fa-file-invoice')
            ->linkToRoute('admin_order_invoice', function (Order $order) {
                return ['id' => $order->getId()];
            });

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $viewInvoice)
            ->add(Crud::PAGE_DETAIL, $viewInvoice)
            ->remove(Crud::PAGE_INDEX, Action::NEW) // Désactiver la création de commande depuis l'admin
            ->update(Crud::PAGE_INDEX, Action::EDIT, function (Action $action) {
                return $action->setIcon('fa fa-edit')->setLabel(false);
            })
            ->update(Crud::PAGE_INDEX, Action::DELETE, function (Action $action) {
                return $action->setIcon('fa fa-trash')->setLabel(false);
            });
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('orderNumber')
            ->add(ChoiceFilter::new('status')
                ->setChoices([
                    'En attente' => 'pending',
                    'Payée' => 'paid',
                    'Expédiée' => 'shipped',
                    'Livrée' => 'delivered',
                    'Annulée' => 'cancelled'
                ]))
            ->add('user')
            ->add(DateTimeFilter::new('createdAt', 'Date de création'))
            ->add(NumericFilter::new('total', 'Montant total'));
    }

    public function configureFields(string $pageName): iterable
    {
        // Champs de base pour toutes les vues
        $fields = [
            IdField::new('id')
                ->hideOnForm()
                ->hideOnIndex()
                ->setHelp('Identifiant unique de la commande'),

            TextField::new('orderNumber', 'N° Commande')
                ->setHelp('Numéro unique de la commande')
                ->setTemplatePath('admin/fields/order_number.html.twig'),

            AssociationField::new('user', 'Client')
                ->setRequired(true)
                ->setHelp('Client ayant passé la commande')
                ->formatValue(function ($value, $entity) {
                    return $entity->getUser() ? 
                        sprintf('%s %s (%s)', 
                            $entity->getUser()->getFirstName(),
                            $entity->getUser()->getLastName(),
                            $entity->getUser()->getEmail()
                        ) : '';
                }),

            MoneyField::new('total', 'Total')
                ->setCurrency('EUR')
                ->setStoredAsCents(false)
                ->setHelp('Montant total de la commande'),

            ChoiceField::new('status', 'Statut')
                ->setChoices([
                    'En attente' => 'pending',
                    'Payée' => 'paid',
                    'Expédiée' => 'shipped',
                    'Livrée' => 'delivered',
                    'Annulée' => 'cancelled'
                ])
                ->renderAsBadges([
                    'pending' => 'warning',
                    'paid' => 'info',
                    'shipped' => 'primary',
                    'delivered' => 'success',
                    'cancelled' => 'danger'
                ])
                ->setHelp('Statut actuel de la commande'),

            DateTimeField::new('createdAt', 'Créée le')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->hideOnForm(),

            DateTimeField::new('updatedAt', 'Mise à jour le')
                ->setFormat('dd/MM/yyyy HH:mm')
                ->hideOnForm()
                ->hideOnIndex(),
        ];

        // Champs supplémentaires pour la vue détaillée
        if ($pageName === Crud::PAGE_DETAIL || $pageName === Crud::PAGE_EDIT) {
            $fields = array_merge($fields, [
                AssociationField::new('shippingAddress', 'Adresse de livraison')
                    ->setTemplatePath('admin/fields/address.html.twig'),

                AssociationField::new('billingAddress', 'Adresse de facturation')
                    ->setTemplatePath('admin/fields/address.html.twig'),

                CollectionField::new('items', 'Articles')
                    ->setTemplatePath('admin/fields/order_items.html.twig')
                    ->onlyOnDetail(),

                MoneyField::new('subtotal', 'Sous-total')
                    ->setCurrency('EUR')
                    ->setStoredAsCents(false)
                    ->onlyOnDetail(),

                MoneyField::new('shippingCost', 'Frais de livraison')
                    ->setCurrency('EUR')
                    ->setStoredAsCents(false)
                    ->onlyOnDetail(),

                MoneyField::new('taxAmount', 'TVA')
                    ->setCurrency('EUR')
                    ->setStoredAsCents(false)
                    ->onlyOnDetail(),

                TextField::new('paymentMethod', 'Méthode de paiement')
                    ->onlyOnDetail(),

                TextField::new('shippingMethod', 'Méthode de livraison')
                    ->onlyOnDetail(),

                TextareaField::new('notes', 'Notes')
                    ->hideOnIndex()
                    ->setHelp('Notes internes sur la commande'),
            ]);
        }

        return $fields;
    }
}

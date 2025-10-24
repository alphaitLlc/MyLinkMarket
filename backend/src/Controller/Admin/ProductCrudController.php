<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Entity\Category;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\{
    IdField,
    TextField,
    TextareaField,
    NumberField,
    IntegerField,
    BooleanField,
    ChoiceField,
    ImageField,
    CollectionField,
    AssociationField,
    DateTimeField,
    MoneyField,
    PercentField,
    FormField,
    TextEditorField
};
use EasyCorp\Bundle\EasyAdminBundle\Filter\{
    EntityFilter,
    ChoiceFilter,
    NumericFilter,
    TextFilter
};
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use App\Controller\Admin\BaseCrudController;

class ProductCrudController extends BaseCrudController
{
    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    public function createEntity(string $entityFqcn)
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPPLIER')) {
            throw new AccessDeniedException('Accès refusé. Vous devez être administrateur ou fournisseur pour créer un produit.');
        }
        
        $product = new $entityFqcn();
        
        // Si l'utilisateur est un fournisseur, l'associer au produit
        if ($this->isGranted('ROLE_SUPPLIER') && !$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if ($user instanceof User) {
                $product->setSupplier($user);
            }
        }
        
        return $product;
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPPLIER')) {
            throw new AccessDeniedException('Accès refusé. Vous devez être administrateur ou fournisseur pour modifier un produit.');
        }
        
        // Vérifier si l'utilisateur est le fournisseur du produit
        if ($this->isGranted('ROLE_SUPPLIER') && !$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if ($entityInstance->getSupplier() !== $user) {
                throw new AccessDeniedException('Vous ne pouvez modifier que vos propres produits.');
            }
        }
        
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->persistEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_SUPPLIER')) {
            throw new AccessDeniedException('Accès refusé. Vous devez être administrateur ou fournisseur pour supprimer un produit.');
        }
        
        // Vérifier si l'utilisateur est le fournisseur du produit
        if ($this->isGranted('ROLE_SUPPLIER') && !$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if ($entityInstance->getSupplier() !== $user) {
                throw new AccessDeniedException('Vous ne pouvez supprimer que vos propres produits.');
            }
        }
        
        parent::deleteEntity($entityManager, $entityInstance);
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $user = $this->getUser();

        // Si l'utilisateur est un fournisseur (et pas admin), il ne voit que ses propres produits
        if ($this->isGranted('ROLE_SUPPLIER') && !$this->isGranted('ROLE_ADMIN')) {
            $queryBuilder
                ->andWhere('entity.supplier = :user')
                ->setParameter('user', $user);
        }

        return $queryBuilder;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Produit')
            ->setEntityLabelInPlural('Produits')
            ->setSearchFields(['name', 'sku', 'description', 'shortDescription', 'brand', 'model', 'gtin'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(30)
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_ADMIN or ROLE_SUPPLIER')
            ->setPageTitle('index', 'Gestion des produits')
            ->setPageTitle('new', 'Créer un produit')
            ->setPageTitle('edit', 'Modifier le produit')
            ->setPageTitle('detail', 'Détails du produit')
            ->setFormThemes([
                '@EasyAdmin/crud/form_theme.html.twig',
                '@FOSCKEditor/Form/ckeditor_widget.html.twig'
            ]);
    }

    public function configureActions(Actions $actions): Actions
    {
        // Action pour dupliquer un produit
            $duplicate = Action::new('duplicate', 'Dupliquer', 'fa fa-copy')
            ->linkToCrudAction('duplicateProduct')
            ->displayIf(function (Product $product = null) {
                if (!$product || !$product->getId()) {
                    return false;
                }
                return $this->isGranted('ROLE_ADMIN');
            });
    
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_EDIT, Action::SAVE_AND_ADD_ANOTHER)
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_ADD_ANOTHER, function (Action $action) {
                return $action->setLabel('Enregistrer et ajouter un autre');
            })
            ->update(Crud::PAGE_EDIT, Action::SAVE_AND_CONTINUE, function (Action $action) {
                return $action->setLabel('Enregistrer et continuer');
            })
            ->update(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER, function (Action $action) {
                return $action->setLabel('Enregistrer et ajouter un autre');
            })
            ->add(Crud::PAGE_DETAIL, $duplicate)
            ->update(Crud::PAGE_INDEX, Action::DETAIL, function (Action $action) {
                return $action->setIcon('fa fa-eye')->setLabel('Voir');
            })
            ->update(Crud::PAGE_INDEX, Action::EDIT, function (Action $action) {
                return $action->setIcon('fa fa-edit')->setLabel('Modifier');
            })
            ->update(Crud::PAGE_INDEX, Action::DELETE, function (Action $action) {
                return $action->setIcon('fa fa-trash')->setLabel('Supprimer');
            })
            ->add(Crud::PAGE_INDEX, $duplicate->setLabel('Dupliquer'));
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('name')
            ->add('sku')
            ->add('brand')
            ->add('category')
            ->add('status')
            ->add('stock')
            ->add('supplier')
            ->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        // Champs communs
        $id = IdField::new('id')
            ->hideOnForm();

        $name = TextField::new('name', 'Nom du produit')
            ->setColumns(6)
            ->setHelp('Le nom complet du produit tel qu\'il apparaîtra sur le site.');

        $sku = TextField::new('sku', 'Référence (SKU)')
            ->setColumns(3)
            ->setHelp('Identifiant unique du produit.');

        $status = ChoiceField::new('status', 'Statut')
            ->setChoices([
                'Brouillon' => Product::STATUS_DRAFT,
                'Actif' => Product::STATUS_ACTIVE,
                'Archivé' => Product::STATUS_ARCHIVED,
                'Rupture' => Product::STATUS_OUT_OF_STOCK,
            ])
            ->setColumns(3)
            ->renderAsBadges([
                Product::STATUS_DRAFT => 'secondary',
                Product::STATUS_ACTIVE => 'success',
                Product::STATUS_ARCHIVED => 'dark',
                Product::STATUS_OUT_OF_STOCK => 'danger',
            ]);

        $price = MoneyField::new('price', 'Prix')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->setColumns(3);

        $originalPrice = MoneyField::new('originalPrice', 'Ancien prix')
            ->setCurrency('EUR')
            ->setStoredAsCents(false)
            ->setColumns(3)
            ->hideOnIndex();

        $stock = IntegerField::new('stock', 'Stock')
            ->setColumns(2);

        $minOrderQuantity = IntegerField::new('minOrderQuantity', 'Quantité min.')
            ->setColumns(2)
            ->setHelp('Quantité minimale de commande');

        $isNew = BooleanField::new('isNew', 'Nouveauté')
            ->renderAsSwitch($pageName !== Crud::PAGE_INDEX)
            ->setColumns(2);

        $viewCount = IntegerField::new('viewCount', 'Vues')
            ->setColumns(2)
            ->hideOnForm();

        $rating = NumberField::new('rating', 'Note')
            ->setNumDecimals(1)
            ->setColumns(2)
            ->setHelp('Note moyenne sur 5')
            ->hideOnForm();

        // Champs pour les onglets
        $mainFields = [
            FormField::addPanel('Informations principales'),
            $name,
            $sku,
            $status,
            $price,
            $originalPrice,
            $stock,
            $minOrderQuantity,
            $isNew,
            $viewCount,
            $rating,
        ];

        $descriptionFields = [
            FormField::addPanel('Description du produit'),
            TextareaField::new('shortDescription', 'Description courte')
                ->setHelp('Courte description qui apparaît dans les listes de produits')
                ->setColumns(12)
                ->hideOnIndex(),
            
            TextEditorField::new('description', 'Description complète')
                ->setHelp('Description détaillée du produit')
                ->setColumns(12)
                ->hideOnIndex()
                ->setFormTypeOption('attr', ['class' => 'ckeditor']),
        ];

        $mediaFields = [
            FormField::addPanel('Médias'),
            ImageField::new('imageUrl', 'Image principale')
                ->setBasePath('uploads/products')
                ->setUploadDir('public/uploads/products')
                ->setUploadedFileNamePattern('[slug]-[timestamp].[extension]')
                ->setRequired(false)
                ->setHelp('Image principale du produit')
                ->setColumns(6)
                ->hideOnIndex(),

            CollectionField::new('images', 'Galerie d\'images')
                ->setEntryType(ImageType::class)
                ->setTemplatePath('admin/fields/images.html.twig')
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOptions([
                    'by_reference' => false,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'delete_empty' => true,
                    'entry_options' => [
                        'label' => false,
                    ]
                ])
                ->setCustomOptions([
                    'allow_drag' => true,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'entry_is_complex' => true,
                ])
                ->setHelp('Ajoutez des images supplémentaires pour la galerie du produit')
                ->setColumns(12)
                ->hideOnIndex(),
        ];

        $detailsFields = [
            FormField::addPanel('Détails du produit'),
            TextField::new('brand', 'Marque')
                ->setColumns(4)
                ->hideOnIndex(),
            TextField::new('model', 'Modèle')
                ->setColumns(4)
                ->hideOnIndex(),
            TextField::new('gtin', 'Code-barres (GTIN)')
                ->setColumns(4)
                ->hideOnIndex(),
            
            FormField::addPanel('Catégories')
                ->setHelp('Sélectionnez les catégories de ce produit'),
            AssociationField::new('categories')
                ->setFormTypeOption('by_reference', false)
                ->setFormTypeOption('class', Category::class)
                ->setFormTypeOption('multiple', true)
                ->autocomplete()
                ->setColumns(12)
                ->hideOnIndex(),
        ];

        $shippingFields = [
            FormField::addPanel('Livraison'),
            ChoiceField::new('shippingType', 'Type d\'expédition')
                ->setChoices([
                    'Expédition standard' => 'expedition',
                    'Livraison directe' => 'dropShip'
                ])
                ->setColumns(4)
                ->hideOnIndex(),
            
            TextField::new('location', 'Localisation')
                ->setColumns(4)
                ->hideOnIndex(),
            
            NumberField::new('weight', 'Poids')
                ->setNumDecimals(3)
                ->setColumns(2)
                ->hideOnIndex(),
                
            ChoiceField::new('weightUnit', 'Unité')
                ->setChoices([
                    'kg' => 'kg',
                    'g' => 'g',
                    'lb' => 'lb',
                    'oz' => 'oz'
                ])
                ->setColumns(2)
                ->hideOnIndex(),
        ];

        $statsFields = [
            FormField::addPanel('Statistiques')
                ->setIcon('fa fa-chart-line')
                ->onlyOnDetail(),
            
            IntegerField::new('viewCount', 'Nombre de vues')
                ->onlyOnDetail(),
                
            IntegerField::new('reviewCount', 'Nombre d\'avis')
                ->onlyOnDetail(),
                
            NumberField::new('rating', 'Note moyenne')
                ->setNumDecimals(1)
                ->onlyOnDetail(),
                
            DateTimeField::new('createdAt', 'Créé le')
                ->onlyOnDetail(),
                
            DateTimeField::new('updatedAt', 'Mis à jour le')
                ->onlyOnDetail(),
        ];

        // Organisation des champs par page
        if ($pageName === Crud::PAGE_INDEX) {
            return [
                $id,
                ImageField::new('imageUrl')
                    ->setBasePath('uploads/products')
                    ->setCustomOption('width', '50px')
                    ->setCustomOption('height', '50px')
                    ->setCustomOption('style', 'object-fit: cover;')
                    ->setCssClass('img-thumbnail'),
                $name,
                $sku,
                $status,
                $price,
                $stock,
                $viewCount,
                $rating,
            ];
        }

        if ($pageName === Crud::PAGE_DETAIL) {
            return [
                ...$mainFields,
                ...$descriptionFields,
                ...$mediaFields,
                ...$detailsFields,
                ...$shippingFields,
                ...$statsFields,
            ];
        }

        // Pour les pages de création et d'édition
        return [
            ...$mainFields,
            ...$descriptionFields,
            ...$mediaFields,
            ...$detailsFields,
            ...$shippingFields,
        ];
    }
}
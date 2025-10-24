<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Entity\Address;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;

class UserCrudController extends AbstractCrudController
{
    private $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Utilisateur')
            ->setEntityLabelInPlural('Utilisateurs')
            ->setPageTitle('index', 'Gestion des utilisateurs')
            ->setPageTitle('new', 'Créer un utilisateur')
            ->setPageTitle('edit', 'Modifier l\'utilisateur')
            ->setPageTitle('detail', 'Détails de l\'utilisateur')
            ->setSearchFields(['email', 'firstName', 'lastName', 'phone'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(30)
            ->showEntityActionsInlined()
            ->setEntityPermission('ROLE_ADMIN');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('email')
            ->add('firstName')
            ->add('lastName')
            ->add('phone')
            ->add('isVerified')
            ->add('isActive')
            ->add('createdAt')
            ->add('lastLogin')
            ->add(ChoiceFilter::new('roles')
                ->setChoices([
                    'Administrateur' => 'ROLE_ADMIN',
                    'Utilisateur' => 'ROLE_USER',
                    'Fournisseur' => 'ROLE_SUPPLIER',
                ]));
    }

    public function configureActions(Actions $actions): Actions
    {
        $impersonate = Action::new('impersonate', 'Usurper')
            ->linkToUrl(function (User $user) {
                return $this->generateUrl('app_home', ['_switch_user' => $user->getEmail()]);
            })
            ->setIcon('fa fa-user-secret')
            ->setLabel(false)
            ->setHtmlAttributes([
                'title' => 'Usurper cet utilisateur',
                'target' => '_blank',
            ]);

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $impersonate)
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
        $roles = [
            'Utilisateur' => 'ROLE_USER',
            'Administrateur' => 'ROLE_ADMIN',
            'Fournisseur' => 'ROLE_SUPPLIER',
        ];

        $fields = [
            IdField::new('id')
                ->hideOnForm(),

            TextField::new('email', 'Email')
                ->setColumns('col-md-6'),

            TextField::new('plainPassword', 'Mot de passe')
                ->setFormType(RepeatedType::class)
                ->setFormTypeOptions([
                    'type' => PasswordType::class,
                    'first_options' => ['label' => 'Mot de passe'],
                    'second_options' => ['label' => 'Confirmer le mot de passe'],
                    'required' => $pageName === Crud::PAGE_NEW,
                    'mapped' => false,
                ])
                ->setRequired($pageName === Crud::PAGE_NEW)
                ->hideOnIndex()
                ->setColumns('col-md-6'),

            TextField::new('firstName', 'Prénom')
                ->setColumns('col-md-3'),

            TextField::new('lastName', 'Nom')
                ->setColumns('col-md-3'),

            TextField::new('phone', 'Téléphone')
                ->setColumns('col-md-3'),

            ChoiceField::new('roles', 'Rôles')
                ->allowMultipleChoices()
                ->setChoices($roles)
                ->renderExpanded()
                ->setColumns('col-md-12'),

            BooleanField::new('isVerified', 'Email vérifié')
                ->renderAsSwitch(in_array($pageName, [Crud::PAGE_EDIT, Crud::PAGE_NEW]))
                ->setColumns('col-md-3'),

            BooleanField::new('isActive', 'Compte actif')
                ->renderAsSwitch(in_array($pageName, [Crud::PAGE_EDIT, Crud::PAGE_NEW]))
                ->setColumns('col-md-3'),

            DateTimeField::new('createdAt', 'Date de création')
                ->hideOnForm()
                ->setFormat('dd/MM/yyyy HH:mm')
                ->setColumns('col-md-4'),

            DateTimeField::new('lastLogin', 'Dernière connexion')
                ->hideOnForm()
                ->setFormat('dd/MM/yyyy HH:mm')
                ->setColumns('col-md-4'),

            CollectionField::new('addresses', 'Adresses')
                ->setTemplatePath('admin/fields/addresses.html.twig')
                ->hideOnIndex()
                ->onlyOnDetail(),
        ];

        if ($pageName === Crud::PAGE_INDEX) {
            $fields = [
                TextField::new('fullName', 'Nom')
                    ->setTemplatePath('admin/fields/full_name.html.twig'),

                TextField::new('email')
                    ->setTemplatePath('admin/fields/email.html.twig'),

                TextField::new('phone', 'Téléphone'),

                ArrayField::new('roles', 'Rôles')
                    ->setTemplatePath('admin/fields/roles.html.twig'),

                BooleanField::new('isVerified', 'Vérifié')
                    ->renderAsSwitch(false)
                    ->setTemplatePath('admin/fields/boolean.html.twig'),

                BooleanField::new('isActive', 'Actif')
                    ->renderAsSwitch(false)
                    ->setTemplatePath('admin/fields/active.html.twig'),

                DateTimeField::new('lastLogin', 'Dernière connexion')
                    ->setFormat('dd/MM/yy HH:mm')
                    ->hideOnDetail(),
            ];
        }

        if ($pageName === Crud::PAGE_DETAIL) {
            $fields = [
                'id',
                'email',
                'firstName',
                'lastName',
                'phone',
                'roles',
                'isVerified',
                'isActive',
                'createdAt',
                'updatedAt',
                'lastLogin',
                'addresses',
            ];
        }

        return $fields;
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->encodePassword($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->encodePassword($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function encodePassword(User $user): void
    {
        $plainPassword = $this->getContext()->getRequest()->request->all()['User']['plainPassword']['first'] ?? null;
        
        if ($plainPassword) {
            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $plainPassword)
            );
        }
    }
}

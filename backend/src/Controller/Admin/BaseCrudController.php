<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur de base pour tous les contrôleurs CRUD d'administration
 * Ajoute automatiquement le préfixe /admin et la vérification du rôle ADMIN
 */
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
abstract class BaseCrudController extends AbstractCrudController
{
    // Cette classe peut contenir des méthodes communes à tous les contrôleurs CRUD
}

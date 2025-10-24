<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class SecurityController extends AbstractController
{
    use TargetPathTrait;
    
    /**
     * Page d'accès refusé
     */
    #[Route('/access-denied', name: 'app_access_denied')]
    public function accessDenied(Request $request, \Symfony\Component\Security\Core\Exception\AccessDeniedException $accessDeniedException = null): Response
    {
        $response = $this->render('security/access_denied.html.twig', [
            'message' => 'Vous n\'avez pas les droits nécessaires pour accéder à cette page.'
        ]);
        
        $response->setStatusCode(Response::HTTP_FORBIDDEN);
        return $response;
    }
}

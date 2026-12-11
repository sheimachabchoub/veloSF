<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Pages d'accueil des espaces technicien et abonné (simples au Sprint 1).
 */
class EspaceController extends AbstractController
{
    #[Route('/technicien', name: 'technicien_accueil', methods: ['GET'])]
    #[IsGranted('ROLE_TECHNICIEN')]
    public function technicien(): Response
    {
        return $this->render('espace/technicien.html.twig');
    }

    #[Route('/abonne', name: 'abonne_accueil', methods: ['GET'])]
    #[IsGranted('ROLE_ABONNE')]
    public function abonne(): Response
    {
        return $this->render('espace/abonne.html.twig');
    }
}

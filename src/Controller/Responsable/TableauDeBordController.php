<?php

namespace App\Controller\Responsable;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_RESPONSABLE')]
class TableauDeBordController extends AbstractController
{
    #[Route('/responsable', name: 'responsable_tableau_de_bord', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('responsable/tableau_de_bord.html.twig');
    }
}

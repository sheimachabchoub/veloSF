<?php

namespace App\Controller\Responsable;

use App\Repository\FournisseurRepository;
use App\Repository\StationRepository;
use App\Repository\TechnicienRepository;
use App\Repository\VeloRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_RESPONSABLE')]
class TableauDeBordController extends AbstractController
{
    #[Route('/responsable', name: 'responsable_tableau_de_bord', methods: ['GET'])]
    public function index(
        StationRepository $stations,
        VeloRepository $velos,
        FournisseurRepository $fournisseurs,
        TechnicienRepository $techniciens,
    ): Response {
        return $this->render('responsable/tableau_de_bord.html.twig', [
            'nb_stations' => $stations->count([]),
            'nb_velos' => $velos->count([]),
            'nb_fournisseurs' => $fournisseurs->count([]),
            'nb_techniciens' => $techniciens->count([]),
        ]);
    }
}

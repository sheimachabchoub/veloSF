<?php

namespace App\Controller\Responsable;

use App\Entity\Station;
use App\Form\StationType;
use App\Repository\StationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * VS-01 · Gérer une station.
 */
#[Route('/responsable/stations')]
#[IsGranted('ROLE_RESPONSABLE')]
class StationController extends AbstractController
{
    #[Route('', name: 'station_index', methods: ['GET'])]
    public function index(StationRepository $stations): Response
    {
        return $this->render('responsable/station/index.html.twig', [
            'stations' => $stations->listerParAdresse(),
        ]);
    }

    #[Route('/ajouter', name: 'station_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request, EntityManagerInterface $em): Response
    {
        $station = new Station();
        $form = $this->createForm(StationType::class, $station);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($station);
            $em->flush();
            $this->addFlash('succes', sprintf('La station « %s » a été ajoutée.', $station->getAdresse()));

            return $this->redirectToRoute('station_index');
        }

        return $this->render('responsable/station/formulaire.html.twig', [
            'form' => $form,
            'station' => $station,
            'titre' => 'Ajouter une station',
        ]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'station_modifier', methods: ['GET', 'POST'])]
    public function modifier(Station $station, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(StationType::class, $station);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('succes', sprintf('La station « %s » a été modifiée.', $station->getAdresse()));

            return $this->redirectToRoute('station_index');
        }

        return $this->render('responsable/station/formulaire.html.twig', [
            'form' => $form,
            'station' => $station,
            'titre' => 'Modifier la station',
        ]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'station_supprimer', methods: ['POST'])]
    public function supprimer(Station $station, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('supprimer_station_'.$station->getId(), (string) $request->getPayload()->get('_token'))) {
            $this->addFlash('erreur', 'Jeton de sécurité invalide : la station n\'a pas été supprimée.');

            return $this->redirectToRoute('station_index');
        }

        $adresse = $station->getAdresse();
        // Les vélos rattachés sont détachés (station_id ON DELETE SET NULL).
        $em->remove($station);
        $em->flush();
        $this->addFlash('succes', sprintf('La station « %s » a été supprimée.', $adresse));

        return $this->redirectToRoute('station_index');
    }
}

<?php

namespace App\Controller\Responsable;

use App\Entity\Velo;
use App\Exception\RegleMetierException;
use App\Form\VeloType;
use App\Repository\VeloRepository;
use App\Service\VeloService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * VS-02 · Gérer un vélo.
 */
#[Route('/responsable/velos')]
#[IsGranted('ROLE_RESPONSABLE')]
class VeloController extends AbstractController
{
    public function __construct(private readonly VeloService $veloService)
    {
    }

    #[Route('', name: 'velo_index', methods: ['GET'])]
    public function index(VeloRepository $velos): Response
    {
        return $this->render('responsable/velo/index.html.twig', [
            'velos' => $velos->listerAvecStation(),
        ]);
    }

    #[Route('/ajouter', name: 'velo_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request): Response
    {
        $velo = new Velo();
        $form = $this->createForm(VeloType::class, $velo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->veloService->ajouterVelo($velo);
                $this->addFlash('succes', sprintf('Le vélo %s a été ajouté.', $velo->getNumeroSerie()));

                return $this->redirectToRoute('velo_index');
            } catch (RegleMetierException $e) {
                $form->get('numeroSerie')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('responsable/velo/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Ajouter un vélo',
        ]);
    }

    #[Route('/{numeroSerie<[A-Za-z0-9-]+>}/modifier', name: 'velo_modifier', methods: ['GET', 'POST'])]
    public function modifier(#[MapEntity(id: 'numeroSerie')] Velo $velo, Request $request): Response
    {
        $ancienneStation = $velo->getStation();
        $form = $this->createForm(VeloType::class, $velo, ['modification' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->veloService->modifierVelo($velo, $ancienneStation);
            $this->addFlash('succes', sprintf('Le vélo %s a été modifié.', $velo->getNumeroSerie()));

            return $this->redirectToRoute('velo_index');
        }

        return $this->render('responsable/velo/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Modifier le vélo '.$velo->getNumeroSerie(),
        ]);
    }

    #[Route('/{numeroSerie<[A-Za-z0-9-]+>}/supprimer', name: 'velo_supprimer', methods: ['POST'])]
    public function supprimer(#[MapEntity(id: 'numeroSerie')] Velo $velo, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('supprimer_velo_'.$velo->getNumeroSerie(), (string) $request->getPayload()->get('_token'))) {
            $this->addFlash('erreur', 'Jeton de sécurité invalide : le vélo n\'a pas été supprimé.');

            return $this->redirectToRoute('velo_index');
        }

        try {
            $numero = $velo->getNumeroSerie();
            $this->veloService->supprimerVelo($velo);
            $this->addFlash('succes', sprintf('Le vélo %s a été supprimé.', $numero));
        } catch (RegleMetierException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('velo_index');
    }
}

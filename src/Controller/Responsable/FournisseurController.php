<?php

namespace App\Controller\Responsable;

use App\Entity\Fournisseur;
use App\Exception\RegleMetierException;
use App\Form\FournisseurType;
use App\Repository\FournisseurRepository;
use App\Service\FournisseurService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * VS-03 · Gérer un fournisseur.
 */
#[Route('/responsable/fournisseurs')]
#[IsGranted('ROLE_RESPONSABLE')]
class FournisseurController extends AbstractController
{
    #[Route('', name: 'fournisseur_index', methods: ['GET'])]
    public function index(Request $request, FournisseurRepository $fournisseurs): Response
    {
        $recherche = trim((string) $request->query->get('q', ''));

        return $this->render('responsable/fournisseur/index.html.twig', [
            'lignes' => $fournisseurs->rechercher($recherche),
            'recherche' => $recherche,
        ]);
    }

    #[Route('/ajouter', name: 'fournisseur_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request, EntityManagerInterface $em): Response
    {
        $fournisseur = new Fournisseur();
        $form = $this->createForm(FournisseurType::class, $fournisseur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($fournisseur);
            $em->flush();
            $this->addFlash('succes', sprintf('Le fournisseur « %s » a été ajouté.', $fournisseur->getInformations()));

            return $this->redirectToRoute('fournisseur_index');
        }

        return $this->render('responsable/fournisseur/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Ajouter un fournisseur',
        ]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'fournisseur_modifier', methods: ['GET', 'POST'])]
    public function modifier(Fournisseur $fournisseur, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FournisseurType::class, $fournisseur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('succes', sprintf('Le fournisseur « %s » a été modifié.', $fournisseur->getInformations()));

            return $this->redirectToRoute('fournisseur_index');
        }

        return $this->render('responsable/fournisseur/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Modifier le fournisseur',
        ]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'fournisseur_supprimer', methods: ['POST'])]
    public function supprimer(Fournisseur $fournisseur, Request $request, FournisseurService $service): Response
    {
        if (!$this->isCsrfTokenValid('supprimer_fournisseur_'.$fournisseur->getId(), (string) $request->getPayload()->get('_token'))) {
            $this->addFlash('erreur', 'Jeton de sécurité invalide : le fournisseur n\'a pas été supprimé.');

            return $this->redirectToRoute('fournisseur_index');
        }

        try {
            $informations = $fournisseur->getInformations();
            $service->supprimerFournisseur($fournisseur);
            $this->addFlash('succes', sprintf('Le fournisseur « %s » a été supprimé.', $informations));
        } catch (RegleMetierException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('fournisseur_index');
    }
}

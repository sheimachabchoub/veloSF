<?php

namespace App\Controller\Responsable;

use App\Entity\Technicien;
use App\Enum\CategorieUtilisateur;
use App\Form\TechnicienType;
use App\Repository\TechnicienRepository;
use App\Service\TechnicienService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * VS-04 · Gérer un technicien (créer, modifier, lister, filtrer, activer / désactiver).
 */
#[Route('/responsable/techniciens')]
#[IsGranted('ROLE_RESPONSABLE')]
class TechnicienController extends AbstractController
{
    #[Route('', name: 'technicien_index', methods: ['GET'])]
    public function index(Request $request, TechnicienRepository $techniciens): Response
    {
        $filtre = CategorieUtilisateur::tryFrom((string) $request->query->get('categorie', ''));
        if (null !== $filtre && !\in_array($filtre, Technicien::CATEGORIES, true)) {
            $filtre = null;
        }

        return $this->render('responsable/technicien/index.html.twig', [
            'techniciens' => $techniciens->lister($filtre),
            'filtre' => $filtre,
        ]);
    }

    #[Route('/ajouter', name: 'technicien_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request, TechnicienRepository $techniciens, TechnicienService $service): Response
    {
        $technicien = (new Technicien())->setIdentifiant($techniciens->prochainIdentifiant());
        $form = $this->createForm(TechnicienType::class, $technicien);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $service->creerTechnicien($technicien, (string) $form->get('motDePasse')->getData());
            $this->addFlash('succes', sprintf('Le compte de %s (%s) a été créé.', $technicien->getUtilisateur()->getIdentite(), $technicien->getIdentifiant()));

            return $this->redirectToRoute('technicien_index');
        }

        return $this->render('responsable/technicien/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Nouveau technicien',
        ]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'technicien_modifier', methods: ['GET', 'POST'])]
    public function modifier(
        #[MapEntity(expr: 'repository.find(id)')] Technicien $technicien,
        Request $request,
        EntityManagerInterface $em,
    ): Response {
        $form = $this->createForm(TechnicienType::class, $technicien, ['modification' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('succes', sprintf('Le technicien %s a été modifié.', $technicien->getUtilisateur()->getIdentite()));

            return $this->redirectToRoute('technicien_index');
        }

        return $this->render('responsable/technicien/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Modifier le technicien',
        ]);
    }

    #[Route('/{id<\d+>}/activation', name: 'technicien_activation', methods: ['POST'])]
    public function activation(
        #[MapEntity(expr: 'repository.find(id)')] Technicien $technicien,
        Request $request,
        TechnicienService $service,
    ): Response {
        $id = $technicien->getUtilisateur()->getId();
        if (!$this->isCsrfTokenValid('activation_technicien_'.$id, (string) $request->getPayload()->get('_token'))) {
            $this->addFlash('erreur', 'Jeton de sécurité invalide : le compte n\'a pas été modifié.');

            return $this->redirectToRoute('technicien_index');
        }

        $actif = !$technicien->getUtilisateur()->isActif();
        $service->changerActivation($technicien, $actif);
        $this->addFlash('succes', sprintf(
            $actif ? 'Le compte de %s est activé.' : 'Le compte de %s est désactivé : il ne peut plus se connecter.',
            $technicien->getUtilisateur()->getIdentite(),
        ));

        return $this->redirectToRoute('technicien_index');
    }
}

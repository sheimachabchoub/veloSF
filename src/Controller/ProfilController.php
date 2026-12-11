<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * VS-06 · Consulter et modifier mon profil.
 */
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'profil', methods: ['GET', 'POST'])]
    public function profil(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();
        $form = $this->createForm(ProfilType::class, $utilisateur);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $nouveauMotDePasse = (string) $form->get('nouveauMotDePasse')->getData();
                // Champ vide = mot de passe inchangé.
                if ('' !== $nouveauMotDePasse) {
                    $utilisateur->setMotDePasse($hasher->hashPassword($utilisateur, $nouveauMotDePasse));
                }
                $em->flush();
                $this->addFlash('succes', 'Votre profil a été mis à jour.');

                return $this->redirectToRoute('profil');
            }

            // Saisie refusée : l'utilisateur connecté (gardé en session) ne doit pas
            // conserver les valeurs invalides, sinon il serait déconnecté à la requête suivante.
            $vue = $form->createView();
            $em->refresh($utilisateur);

            return $this->render('profil/index.html.twig', ['form' => $vue], new Response(null, Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        return $this->render('profil/index.html.twig', ['form' => $form]);
    }
}

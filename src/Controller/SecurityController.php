<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Security\AuthentificationService;
use App\Security\LoginFormAuthenticator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/', name: 'accueil', methods: ['GET'])]
    public function accueil(AuthentificationService $authentification): Response
    {
        $utilisateur = $this->getUser();
        if ($utilisateur instanceof Utilisateur) {
            return $this->redirectToRoute($authentification->routeEspace($utilisateur));
        }

        return $this->redirectToRoute(LoginFormAuthenticator::ROUTE_CONNEXION);
    }

    #[Route('/login', name: 'connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $authenticationUtils, AuthentificationService $authentification): Response
    {
        // Un utilisateur déjà connecté est renvoyé vers son espace.
        $utilisateur = $this->getUser();
        if ($utilisateur instanceof Utilisateur) {
            return $this->redirectToRoute($authentification->routeEspace($utilisateur));
        }

        $erreur = $authenticationUtils->getLastAuthenticationError();
        $message = null;
        if ($erreur instanceof TooManyLoginAttemptsAuthenticationException) {
            $message = 'Trop de tentatives de connexion. Réessayez dans une minute.';
        } elseif (null !== $erreur) {
            // Identifiants faux, compte inconnu ou compte désactivé : un seul message.
            $message = LoginFormAuthenticator::MESSAGE_ECHEC;
        }

        return $this->render('security/login.html.twig', [
            'dernier_email' => $authenticationUtils->getLastUsername(),
            'erreur' => $message,
        ]);
    }

    #[Route('/logout', name: 'deconnexion', methods: ['POST'])]
    public function deconnexion(): never
    {
        throw new \LogicException('Intercepté par le pare-feu (logout).');
    }
}

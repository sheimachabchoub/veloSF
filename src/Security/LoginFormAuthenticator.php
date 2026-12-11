<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Connexion par e-mail + mot de passe (VS-05).
 *
 * Séquence : trouverParEmail() → verifierMotDePasse() → UserChecker (compte actif)
 * → redirection vers l'espace du rôle.
 */
class LoginFormAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const ROUTE_CONNEXION = 'connexion';
    public const MESSAGE_ECHEC = 'Adresse e-mail ou mot de passe incorrect.';

    public function __construct(
        private readonly UtilisateurRepository $utilisateurs,
        private readonly AuthentificationService $authentification,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $email = trim((string) $request->getPayload()->get('email', ''));
        $motDePasse = (string) $request->getPayload()->get('password', '');

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return new Passport(
            new UserBadge($email, function (string $identifiant): Utilisateur {
                $utilisateur = '' !== $identifiant ? $this->utilisateurs->trouverParEmail($identifiant) : null;
                if (null === $utilisateur) {
                    // Même message que pour un mauvais mot de passe : on ne révèle pas si le compte existe.
                    throw new CustomUserMessageAuthenticationException(self::MESSAGE_ECHEC);
                }

                return $utilisateur;
            }),
            new CustomCredentials(
                fn (string $saisi, Utilisateur $utilisateur): bool => $this->authentification->verifierMotDePasse($utilisateur, $saisi),
                $motDePasse,
            ),
            [
                new CsrfTokenBadge('authenticate', (string) $request->getPayload()->get('_csrf_token')),
                new RememberMeBadge(),
            ],
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return new RedirectResponse($this->urlGenerator->generate(self::ROUTE_CONNEXION));
        }

        // Retour à la page demandée avant la connexion, si elle existe.
        if ($cible = $this->getTargetPath($request->getSession(), $firewallName)) {
            $this->removeTargetPath($request->getSession(), $firewallName);

            return new RedirectResponse($cible);
        }

        return new RedirectResponse($this->urlGenerator->generate($this->authentification->routeEspace($utilisateur)));
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::ROUTE_CONNEXION);
    }
}

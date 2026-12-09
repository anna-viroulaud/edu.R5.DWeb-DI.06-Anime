<?php

namespace App\EventListener;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Le UserChecker refuse un compte bloqué seulement au moment de la connexion.
// Ce listener s'exécute à CHAQUE page : si un admin bloque un membre déjà connecté,
// le membre est déconnecté dès sa page suivante (session et cookie "remember me" supprimés).
#[AsEventListener]
class BlockedUserListener
{
    public function __construct(
        private readonly Security $security,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        // On ignore les sous-requêtes et les requêtes sans session (l'API, déclarée "stateless")
        if (!$event->isMainRequest() || $event->getRequest()->attributes->getBoolean('_stateless')) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isBlocked()) {
            return;
        }

        // false = pas de jeton CSRF à vérifier, c'est le site qui déconnecte, pas le membre
        $this->security->logout(false);

        // Message affiché sur la page de connexion
        $session = $event->getRequest()->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('error', 'Your account has been blocked by an administrator.');
        }
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
    }
}

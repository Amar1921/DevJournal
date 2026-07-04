<?php

namespace App\EventListener;

use App\Service\SecurityMonitorService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\RouterInterface;

// Supprimer l'attribut #[AsEventListener] de la classe
class SecurityEventListener
{
    public function __construct(
        private SecurityMonitorService $securityMonitor,
        private RequestStack $requestStack,
        private RouterInterface $router,
        private TokenStorageInterface $tokenStorage,
        private AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();
        $email = $request->request->get('_username') ?? 'unknown';
        $ip = $request->getClientIp();
        $userAgent = $request->headers->get('User-Agent');

        $this->securityMonitor->logLoginFailure($email, $ip, $userAgent);
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();
        $user = $event->getUser();

        $ip = $request->getClientIp();
        $userAgent = $request->headers->get('User-Agent');

        $this->securityMonitor->logLoginSuccess($user, $ip, $userAgent);
    }

    public function onLogout(LogoutEvent $event): void
    {
        $request = $event->getRequest();
        $token = $event->getToken();

        if ($token) {
            $user = $token->getUser();
            $ip = $request->getClientIp();
            $this->securityMonitor->logLogout($user, $ip);
        }
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $pathInfo = $request->getPathInfo();

        if (str_starts_with($pathInfo, '/admin')) {
            if (str_contains($pathInfo, '/login') || str_contains($pathInfo, '/logout')) {
                return;
            }

            $token = $this->tokenStorage->getToken();
            $user = $token?->getUser();

            if (!$this->authorizationChecker->isGranted('ROLE_ADMIN')) {
                $ip = $request->getClientIp();
                $this->securityMonitor->logAdminAccessDenied(
                    $ip,
                    $user,
                    'Tentative d\'accès à l\'administration sans droits suffisants'
                );
            }
        }
    }
}

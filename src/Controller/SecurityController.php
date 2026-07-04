<?php

namespace App\Controller;

use App\Service\SecurityMonitorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    public function __construct(
        private SecurityMonitorService $securityMonitor,
        private string $adminEmail = 'admin@example.com',
    ) {
    }

    #[Route(path: '/login', name: 'app_login')]
    public function login(Request $request, AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        $ipAddress = $request->getClientIp();

        // Vérifier si l'IP ou l'utilisateur est bloqué définitivement
        $blockInfo = $this->securityMonitor->getBlockInfo($ipAddress, $lastUsername);

        if ($blockInfo && $blockInfo['blocked']) {
            // Stocker les informations de blocage en session
            $request->getSession()->set('block_info', $blockInfo);
            $request->getSession()->set('last_username', $lastUsername);

            // Rediriger vers la page de blocage
            return $this->redirectToRoute('app_login_blocked');
        }

        // Log des tentatives de connexion échouées
        if ($error) {
            $this->securityMonitor->logLoginFailure(
                $lastUsername,
                $ipAddress,
                $request->headers->get('User-Agent')
            );

            // Le service bloque l'IP (et le compte s'il existe) dès ce 1er échec.
            // On revérifie immédiatement pour rediriger sans attendre une nouvelle requête.
            $blockInfo = $this->securityMonitor->getBlockInfo($ipAddress, $lastUsername);

            if ($blockInfo && $blockInfo['blocked']) {
                $request->getSession()->set('block_info', $blockInfo);
                $request->getSession()->set('last_username', $lastUsername);

                return $this->redirectToRoute('app_login_blocked');
            }

            $this->addFlash('error', '❌ Email ou mot de passe incorrect.');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/login-blocked', name: 'app_login_blocked')]
    public function loginBlocked(Request $request): Response
    {
        $blockInfo = $request->getSession()->get('block_info');
        $lastUsername = $request->getSession()->get('last_username');

        if (!$blockInfo || !$blockInfo['blocked']) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/blocked.html.twig', [
            'block_info' => $blockInfo,
            'last_username' => $lastUsername,
            'admin_email' => $this->adminEmail,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}

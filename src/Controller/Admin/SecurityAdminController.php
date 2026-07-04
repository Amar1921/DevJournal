<?php


namespace App\Controller\Admin;

use App\Service\SecurityMonitorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/security')]
#[IsGranted('ROLE_ADMIN')]
class SecurityAdminController extends AbstractController
{
    #[Route('/blocked-ips', name: 'admin_security_blocked_ips')]
    public function blockedIps(SecurityMonitorService $securityMonitor): Response
    {
        $blockedIps = $securityMonitor->getBlockedIps();

        return $this->render('admin/security/blocked_ips.html.twig', [
            'blocked_ips' => $blockedIps,
        ]);
    }

    #[Route('/unblock-ip/{ip}', name: 'admin_security_unblock_ip')]
    public function unblockIp(string $ip, SecurityMonitorService $securityMonitor): Response
    {
        if ($securityMonitor->unblockIp($ip)) {
            $this->addFlash('success', sprintf('IP %s débloquée.', $ip));
        } else {
            $this->addFlash('error', sprintf('Impossible de débloquer l\'IP %s.', $ip));
        }

        return $this->redirectToRoute('admin_security_blocked_ips');
    }
}

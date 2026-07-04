<?php

namespace App\Service;

use App\Entity\SecurityEventLog;
use App\Entity\User;
use App\Repository\SecurityEventLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Psr\Log\LoggerInterface;

class SecurityMonitorService
{
    // Blocage immédiat dès le 1er échec sur l'espace admin
    private const MAX_FAILED_ATTEMPTS = 1;
    private const FAILURE_WINDOW_MINUTES = 15;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private SecurityEventLogRepository $logRepository,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private TokenStorageInterface $tokenStorage,
        private string $adminEmail = 'admin@example.com',
    ) {
    }

    /**
     * Récupère le nombre de tentatives de connexion échouées pour une IP
     */
    public function getFailedAttemptsCount(string $ipAddress): int
    {
        return $this->logRepository->countFailedAttempts($ipAddress, self::FAILURE_WINDOW_MINUTES);
    }

    /**
     * Récupère le nombre de tentatives de connexion échouées pour un email
     */
    public function getFailedAttemptsCountForUser(string $email): int
    {
        return $this->logRepository->countFailedAttemptsForUser($email, self::FAILURE_WINDOW_MINUTES);
    }

    /**
     * Log une tentative de connexion échouée
     */
    public function logLoginFailure(?string $email, string $ipAddress, ?string $userAgent = null): void
    {
        // Vérifier si l'IP est déjà bloquée
        if ($this->logRepository->isIpBlocked($ipAddress)) {
            return;
        }

        $log = new SecurityEventLog();
        $log->setEventType(SecurityEventLog::EVENT_LOGIN_FAILURE)
            ->setIpAddress($ipAddress)
            ->setUserAgent($userAgent)
            ->setEmail($email)
            ->setDetails('Tentative de connexion échouée')
            ->setMetadata([
                'email_attempted' => $email,
                'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        // Vérifier si l'IP doit être bloquée
        $this->checkAndBlockIp($ipAddress);

        // Vérifier si l'utilisateur doit être bloqué
        if ($email) {
            $this->checkAndBlockUser($email);
        }
    }

    /**
     * Log une connexion réussie
     */
    public function logLoginSuccess(UserInterface $user, string $ipAddress, ?string $userAgent = null): void
    {
        $log = new SecurityEventLog();
        $log->setEventType(SecurityEventLog::EVENT_LOGIN_SUCCESS)
            ->setIpAddress($ipAddress)
            ->setUserAgent($userAgent)
            ->setEmail($user->getUserIdentifier())
            ->setUser($user instanceof User ? $user : null)
            ->setDetails('Connexion réussie')
            ->setMetadata([
                'user_roles' => $user->getRoles(),
                'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    /**
     * Log une déconnexion
     */
    public function logLogout(?UserInterface $user, ?string $ipAddress): void
    {
        $log = new SecurityEventLog();
        $log->setEventType(SecurityEventLog::EVENT_LOGOUT)
            ->setIpAddress($ipAddress)
            ->setUser($user instanceof User ? $user : null)
            ->setEmail($user?->getEmail())
            ->setDetails('Déconnexion')
            ->setMetadata([
                'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    /**
     * Log une tentative d'accès admin refusée
     */
    public function logAdminAccessDenied(string $ipAddress, ?User $user = null, ?string $reason = null): void
    {
        $log = new SecurityEventLog();
        $log->setEventType(SecurityEventLog::EVENT_ADMIN_ACCESS_DENIED)
            ->setIpAddress($ipAddress)
            ->setUser($user)
            ->setEmail($user?->getEmail())
            ->setDetails('Accès admin refusé' . ($reason ? " : $reason" : ''))
            ->setMetadata([
                'user_id' => $user?->getId(),
                'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        if ($user) {
            $this->sendAlert(
                'Alerte sécurité - Accès admin refusé',
                sprintf(
                    "Un utilisateur a tenté d'accéder à l'admin sans autorisation.\n\n" .
                    "Utilisateur: %s\n" .
                    "Email: %s\n" .
                    "IP: %s\n" .
                    "Raison: %s",
                    $user->getDisplayName(),
                    $user->getEmail(),
                    $ipAddress,
                    $reason ?? 'Non spécifiée'
                )
            );
        }
    }

    /**
     * Log une activité de blocage (IP ou utilisateur)
     */
    public function logBlockedActivity(string $ipAddress, ?User $user = null, ?string $reason = null): void
    {
        $log = new SecurityEventLog();
        $log->setEventType(SecurityEventLog::EVENT_BLOCKED_IP)
            ->setIpAddress($ipAddress)
            ->setUser($user)
            ->setEmail($user?->getEmail())
            ->setIsBlocked(true)
            ->setBlockedUntil(null) // Blocage définitif
            ->setDetails('IP bloquée définitivement' . ($reason ? " : $reason" : ''))
            ->setMetadata([
                'block_duration' => 'définitif',
                'user_id' => $user?->getId(),
                'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            ]);

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        $this->sendBlockAlert($ipAddress, $user, $reason);
    }

    /**
     * Vérifie et bloque une IP si nécessaire
     */
    private function checkAndBlockIp(string $ipAddress): void
    {
        $failedAttempts = $this->logRepository->countFailedAttempts(
            $ipAddress,
            self::FAILURE_WINDOW_MINUTES
        );

        if ($failedAttempts >= self::MAX_FAILED_ATTEMPTS && !$this->logRepository->isIpBlocked($ipAddress)) {
            $this->logBlockedActivity(
                $ipAddress,
                null,
                sprintf(
                    'Trop de tentatives de connexion échouées (%d en %d minutes)',
                    $failedAttempts,
                    self::FAILURE_WINDOW_MINUTES
                )
            );
        }
    }

    /**
     * Vérifie et bloque un utilisateur si nécessaire
     */
    private function checkAndBlockUser(string $email): void
    {
        $failedAttempts = $this->logRepository->countFailedAttemptsForUser(
            $email,
            self::FAILURE_WINDOW_MINUTES
        );

        if ($failedAttempts >= self::MAX_FAILED_ATTEMPTS) {
            $user = $this->entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($user) {
                $user->setIsBlocked(true);
                $this->entityManager->flush();

                $this->logBlockedActivity(
                    $this->getClientIp(),
                    $user,
                    sprintf(
                        'Utilisateur bloqué - trop de tentatives échouées (%d en %d minutes)',
                        $failedAttempts,
                        self::FAILURE_WINDOW_MINUTES
                    )
                );

                $this->sendBlockAlert($this->getClientIp(), $user, 'Utilisateur bloqué après trop de tentatives de connexion');
            }
        }
    }

    /**
     * Récupère les informations de blocage pour une IP et/ou un email
     */
    public function getBlockInfo(string $ipAddress, ?string $email = null): ?array
    {
        // 1. Vérifier si l'IP est bloquée
        if ($this->logRepository->isIpBlocked($ipAddress)) {
            $blockLog = $this->entityManager
                ->getRepository(SecurityEventLog::class)
                ->createQueryBuilder('s')
                ->where('s.ipAddress = :ip')
                ->andWhere('s.isBlocked = true')
                ->andWhere('s.eventType IN (:blockedTypes)')
                ->andWhere('s.blockedUntil IS NULL')
                ->setParameter('ip', $ipAddress)
                ->setParameter('blockedTypes', [
                    SecurityEventLog::EVENT_BLOCKED_IP,
                    SecurityEventLog::EVENT_BLOCKED_USER,
                ])
                ->orderBy('s.createdAt', 'DESC')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();

            if ($blockLog) {
                return [
                    'blocked' => true,
                    'reason' => $blockLog->getDetails() ?? 'Tentative d\'accès à une zone non autorisée.',
                    'blocked_until' => null,
                    'type' => 'ip',
                    'created_at' => $blockLog->getCreatedAt(),
                    'is_permanent' => true,
                ];
            }
        }

        // 2. Vérifier si l'utilisateur est bloqué
        if ($email) {
            $user = $this->entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($user && $user->isBlocked()) {
                $blockLog = $this->entityManager
                    ->getRepository(SecurityEventLog::class)
                    ->createQueryBuilder('s')
                    ->where('s.user = :user')
                    ->andWhere('s.isBlocked = true')
                    ->andWhere('s.eventType = :eventType')
                    ->andWhere('s.blockedUntil IS NULL')
                    ->setParameter('user', $user)
                    ->setParameter('eventType', SecurityEventLog::EVENT_BLOCKED_USER)
                    ->orderBy('s.createdAt', 'DESC')
                    ->setMaxResults(1)
                    ->getQuery()
                    ->getOneOrNullResult();

                if ($blockLog) {
                    return [
                        'blocked' => true,
                        'reason' => 'Tentative d\'accès à une zone non autorisée avec des identifiants invalides.',
                        'blocked_until' => null,
                        'type' => 'user',
                        'created_at' => $blockLog->getCreatedAt(),
                        'user' => $user,
                        'is_permanent' => true,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Vérifie si une IP est autorisée
     */
    public function isIpAllowed(string $ipAddress): bool
    {
        return !$this->logRepository->isIpBlocked($ipAddress);
    }

    /**
     * Récupère la liste des IP bloquées
     */
    public function getBlockedIps(): array
    {
        return $this->logRepository->getBlockedIps();
    }

    /**
     * Débloque une IP
     */
    public function unblockIp(string $ipAddress): bool
    {
        $logs = $this->entityManager
            ->getRepository(SecurityEventLog::class)
            ->createQueryBuilder('s')
            ->where('s.ipAddress = :ip')
            ->andWhere('s.isBlocked = true')
            ->andWhere('s.blockedUntil IS NULL')
            ->setParameter('ip', $ipAddress)
            ->getQuery()
            ->getResult();

        if (empty($logs)) {
            return false;
        }

        foreach ($logs as $log) {
            $log->setIsBlocked(false);
            $log->setBlockedUntil(null);
        }

        $this->entityManager->flush();

        return true;
    }

    /**
     * Récupère l'IP du client
     */
    private function getClientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Envoie une alerte de blocage
     */
    private function sendBlockAlert(string $ipAddress, ?User $user = null, ?string $reason = null): void
    {
        $subject = '🚨 Alerte Sécurité - Blocage définitif sur le blog';

        $message = sprintf(
            "Une IP a été définitivement bloquée sur le blog.\n\n" .
            "IP: %s\n" .
            "Date: %s\n" .
            "Raison: %s\n",
            $ipAddress,
            (new \DateTimeImmutable())->format('d/m/Y H:i:s'),
            $reason ?? 'Trop de tentatives de connexion échouées'
        );

        if ($user) {
            $message .= sprintf(
                "Utilisateur concerné: %s (%s)\n",
                $user->getDisplayName(),
                $user->getEmail()
            );
        }

        $message .= "\n\nCe blocage est définitif. Seul un administrateur peut débloquer manuellement.";

        $this->sendAlert($subject, $message);
    }

    /**
     * Envoie une alerte par email
     */
    private function sendAlert(string $subject, string $message): void
    {
        try {
            $email = (new Email())
                ->from($this->adminEmail)
                ->to($this->adminEmail)
                ->subject($subject)
                ->text($message);

            $this->mailer->send($email);

            $this->logger->info('Alerte sécurité envoyée', [
                'subject' => $subject,
                'recipient' => $this->adminEmail,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'envoi de l\'alerte sécurité', [
                'error' => $e->getMessage(),
                'subject' => $subject,
            ]);
        }
    }

    /**
     * Vérifie si un utilisateur est bloqué
     */
    public function isUserBlocked(string $email): bool
    {
        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        return $user && $user->isBlocked();
    }

    /**
     * Bloque un utilisateur définitivement
     */
    public function blockUserPermanently(User $user, string $reason = 'Tentative d\'accès non autorisée'): void
    {
        $user->setIsBlocked(true);
        $this->entityManager->flush();

        $this->logBlockedActivity(
            $this->getClientIp(),
            $user,
            $reason
        );
    }
}

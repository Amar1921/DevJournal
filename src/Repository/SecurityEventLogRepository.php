<?php

namespace App\Repository;

use App\Entity\SecurityEventLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SecurityEventLog>
 */
class SecurityEventLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SecurityEventLog::class);
    }

    public function countFailedAttempts(string $ipAddress, int $minutes = 15): int
    {
        $since = new \DateTimeImmutable("-{$minutes} minutes");

        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.ipAddress = :ip')
            ->andWhere('s.eventType = :eventType')
            ->andWhere('s.createdAt >= :since')
            ->setParameter('ip', $ipAddress)
            ->setParameter('eventType', SecurityEventLog::EVENT_LOGIN_FAILURE)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countFailedAttemptsForUser(string $email, int $minutes = 15): int
    {
        $since = new \DateTimeImmutable("-{$minutes} minutes");

        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.email = :email')
            ->andWhere('s.eventType = :eventType')
            ->andWhere('s.createdAt >= :since')
            ->setParameter('email', $email)
            ->setParameter('eventType', SecurityEventLog::EVENT_LOGIN_FAILURE)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function isIpBlocked(string $ipAddress): bool
    {
        $result = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.ipAddress = :ip')
            ->andWhere('s.eventType IN (:blockedTypes)')
            ->andWhere('s.isBlocked = true')
            ->andWhere('s.blockedUntil IS NULL') // ✅ Blocage définitif = NULL
            ->setParameter('ip', $ipAddress)
            ->setParameter('blockedTypes', [
                SecurityEventLog::EVENT_BLOCKED_IP,
                SecurityEventLog::EVENT_BLOCKED_USER,
            ])
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $result > 0;
    }

    public function getBlockedIps(): array
    {
        $results = $this->createQueryBuilder('s')
            ->select('s.ipAddress')
            ->where('s.eventType IN (:blockedTypes)')
            ->andWhere('s.isBlocked = true')
            ->andWhere('s.blockedUntil IS NULL') // ✅ Blocage définitif = NULL
            ->setParameter('blockedTypes', [
                SecurityEventLog::EVENT_BLOCKED_IP,
                SecurityEventLog::EVENT_BLOCKED_USER,
            ])
            ->groupBy('s.ipAddress')
            ->getQuery()
            ->getResult();

        return array_column($results, 'ipAddress');
    }

    public function getRecentFailedAttempts(int $limit = 100): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.eventType = :eventType')
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setParameter('eventType', SecurityEventLog::EVENT_LOGIN_FAILURE)
            ->getQuery()
            ->getResult();
    }
}

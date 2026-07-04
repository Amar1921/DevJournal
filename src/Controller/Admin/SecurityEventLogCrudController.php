<?php


namespace App\Controller\Admin;

use App\Entity\SecurityEventLog;
use App\Service\SecurityMonitorService;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class SecurityEventLogCrudController extends AbstractCrudController
{
    public function __construct(
        private SecurityMonitorService $securityMonitor,
    )
    {
    }

    public static function getEntityFqcn(): string
    {
        return SecurityEventLog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Événement de sécurité')
            ->setEntityLabelInPlural('Événements de sécurité')
            ->setSearchFields(['eventType', 'ipAddress', 'email', 'details'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(50)
            ->setPageTitle('index', '📋 Logs de sécurité')
            ->setHelp('index', 'Historique des événements de sécurité et des tentatives d\'accès.');
    }

    public function configureActions(Actions $actions): Actions
    {
        // Désactiver les actions de création, édition et suppression
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(
                Crud::PAGE_INDEX,
                Action::new('blockedIps', 'IP bloquées', 'fa fa-ban')
                    ->linkToRoute('admin_security_blocked_ips')
            )
            ->add(
                Crud::PAGE_INDEX,
                Action::new('unblock', 'Débloquer IP', 'fa fa-unlock')
                    ->displayIf(static function ($entity) {
                        return $entity instanceof SecurityEventLog
                            && $entity->isBlocked()
                            && $entity->isCurrentlyBlocked();
                    })
                    ->linkToRoute('admin_security_unblock_ip', function (SecurityEventLog $entity): array {
                        return ['ip' => $entity->getIpAddress()];
                    })
            );
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),

            TextField::new('eventType', 'Type')
                ->setTemplatePath('admin/field/event_type.html.twig')
                ->setSortable(true)
                ->setFormTypeOption('disabled', true),

            TextField::new('ipAddress', 'IP')
                ->setSortable(true)
                ->setFormTypeOption('disabled', true),

            TextField::new('email', 'Email')
                ->setSortable(true)
                ->setFormTypeOption('disabled', true),

            TextField::new('userAgent', 'User Agent')
                ->setMaxLength(50)
                ->setFormTypeOption('disabled', true)
                ->hideOnIndex(),

            TextField::new('details', 'Détails')
                ->setFormTypeOption('disabled', true)
                ->hideOnIndex(),

            TextareaField::new('details', 'Détails')
                ->setFormTypeOption('disabled', true)
                ->onlyOnDetail(),

            BooleanField::new('isBlocked', 'Bloqué')
                ->renderAsSwitch(false)
                ->setFormTypeOption('disabled', true),

            DateTimeField::new('blockedUntil', 'Bloqué jusqu\'à')
                ->setFormTypeOption('disabled', true)
                ->hideOnIndex(),

            BooleanField::new('alertSent', 'Alerte envoyée')
                ->renderAsSwitch(false)
                ->setFormTypeOption('disabled', true)
                ->hideOnIndex(),

            DateTimeField::new('createdAt', 'Date')
                ->setFormat('dd/MM/yyyy HH:mm:ss')
                ->setSortable(true)
                ->setFormTypeOption('disabled', true),

            ArrayField::new('metadata', 'Métadonnées')
                ->setFormTypeOption('disabled', true)
                ->hideOnIndex(),
        ];
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('eventType', 'Type d\'événement')
                ->setChoices([
                    'Échec de connexion' => SecurityEventLog::EVENT_LOGIN_FAILURE,
                    'Connexion réussie' => SecurityEventLog::EVENT_LOGIN_SUCCESS,
                    'Déconnexion' => SecurityEventLog::EVENT_LOGOUT,
                    'IP bloquée' => SecurityEventLog::EVENT_BLOCKED_IP,
                    'Utilisateur bloqué' => SecurityEventLog::EVENT_BLOCKED_USER,
                    'Accès admin refusé' => SecurityEventLog::EVENT_ADMIN_ACCESS_DENIED,
                    'Activité suspecte' => SecurityEventLog::EVENT_SUSPICIOUS_ACTIVITY,
                ])
            )
            ->add(TextFilter::new('ipAddress', 'IP'))
            ->add(TextFilter::new('email', 'Email'))
            ->add(DateTimeFilter::new('createdAt', 'Date'))
            ->add(ChoiceFilter::new('isBlocked', 'Statut')
                ->setChoices([
                    'Bloqué' => true,
                    'Non bloqué' => false,
                ])
            );
    }

    #[Route('/admin/security/blocked-ips', name: 'admin_security_blocked_ips')]
    public function blockedIps(): Response
    {
        $blockedIps = $this->securityMonitor->getBlockedIps();

        return $this->render('admin/security/blocked_ips.html.twig', [
            'blocked_ips' => $blockedIps,
        ]);
    }

    #[Route('/admin/security/unblock-ip/{ip}', name: 'admin_security_unblock_ip')]
    public function unblockIp(string $ip): Response
    {
        if ($this->securityMonitor->unblockIp($ip)) {
            $this->addFlash('success', sprintf('✅ IP %s débloquée avec succès.', $ip));
        } else {
            $this->addFlash('error', sprintf('❌ Impossible de débloquer l\'IP %s.', $ip));
        }

        return $this->redirectToRoute('admin_security_blocked_ips');
    }
}

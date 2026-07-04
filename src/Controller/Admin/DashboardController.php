<?php

namespace App\Controller\Admin;

use App\Entity\Post;
use App\Entity\Tag;
use App\Entity\User;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PostRepository $postRepository,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public function index(): Response
    {
        $postRepo = $this->em->getRepository(Post::class);

        $stats = [
            'posts'      => $postRepo->count([]),
            'published'  => $postRepo->count(['published' => true]),
            'drafts'     => $postRepo->count(['published' => false]),
            'tags'       => $this->em->getRepository(Tag::class)->count([]),
            'totalViews' => (int) $this->em->createQuery(
                'SELECT COALESCE(SUM(p.views), 0) FROM '.Post::class.' p'
            )->getSingleScalarResult(),
        ];

        $latest = $postRepo->findBy([], ['createdAt' => 'DESC'], 5);
        $mostViewed = $postRepo->findBy([], ['views' => 'DESC'], 5);

        return $this->render('admin/dashboard.html.twig', [
            'stats'      => $stats,
            'latest'     => $latest,
            'mostViewed' => $mostViewed,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('<span style="font-family:monospace;color:#84cc16">$_</span> DevJournal')
            ->setFaviconPath('favicon.ico')
            ->setTranslationDomain('admin')
            ->renderContentMaximized()
            ->generateRelativeUrls();
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-gauge-high');

        // Contournement universel (marche sur toutes les versions) :
        // on genere l'URL du CRUD via AdminUrlGenerator + linkToUrl().
        yield MenuItem::section('Contenu');
        yield MenuItem::linkToUrl('Articles', 'fa fa-newspaper', $this->crudUrl(PostCrudController::class));
        yield MenuItem::linkToUrl('Tags', 'fa fa-tags', $this->crudUrl(TagCrudController::class));

        yield MenuItem::section('Administration');
        yield MenuItem::linkToUrl('Utilisateurs', 'fa fa-users', $this->crudUrl(UserCrudController::class));

        yield MenuItem::section('Liens');
        yield MenuItem::linkToUrl('Voir le blog', 'fa fa-arrow-up-right-from-square', '/')
            ->setLinkTarget('_blank');
        yield MenuItem::linkToUrl('GitHub', 'fab fa-github', 'https://github.com/Amar1921')
            ->setLinkTarget('_blank');

    }

    /**
     * Genere l'URL de la page index d'un CrudController.
     */
    private function crudUrl(string $crudControllerFqcn): string
    {
        return $this->adminUrlGenerator
            ->setController($crudControllerFqcn)
            ->setAction('index')
            ->generateUrl();
    }

    public function configureUserMenu(UserInterface $user): UserMenu
    {
        return parent::configureUserMenu($user)
            ->setName($user->getUserIdentifier())
            ->displayUserName(true)
            ->addMenuItems([
                MenuItem::linkToUrl('Mon profil', 'fa fa-id-card', '#'),
                MenuItem::linkToLogout('Déconnexion', 'fa fa-sign-out'),
            ]);
    }
}

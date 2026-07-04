<?php

namespace App\Controller;

use App\Entity\Post;
use App\Enum\PostType;
use App\Repository\PostRepository;
use App\Repository\TagRepository;
use App\Service\MarkdownConverter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class HomeController extends AbstractController
{
    private const array SORT_OPTIONS = ['recent', 'popular', 'featured'];

    #[Route('/', name: 'app_blog_index', methods: ['GET'])]
    public function index(Request $request, PostRepository $postRepository): Response
    {
        $page = $request->query->getInt('page', 1);
        $search = trim((string) $request->query->get('q', '')) ?: null;

        $typeParam = $request->query->get('type');
        if ('all' === $typeParam) {
            // "?type=all" explicite = pas de filtre, on veut vraiment tout voir
            $type = null;
        } else {
            // aucun parametre du tout = arrivee "fraiche" sur la home -> on met
            // en avant les articles "parcours" par defaut. Une valeur invalide
            // (autre que all/article/bug/parcours) retombe silencieusement sur null.
            $type = $typeParam ? PostType::tryFrom($typeParam) : PostType::Parcours;
        }

        $sort = $request->query->get('sort', 'recent');
        if (!\in_array($sort, self::SORT_OPTIONS, true)) {
            $sort = 'recent';
        }

        $paginator = $postRepository->findPublishedPaginated($page, $type, $search, null, $sort);
        $total = \count($paginator);
        $pages = (int) ceil($total / PostRepository::PER_PAGE);

        return $this->render('blog/index.html.twig', [
            'posts' => $paginator,
            'currentPage' => $page,
            'totalPages' => max(1, $pages),
            'currentType' => $type,
            'currentTypeSlug' => $type?->value ?? 'all',
            'currentSort' => $sort,
            'search' => $search,
            'types' => PostType::cases(),
            'counts' => $postRepository->countByType(),
            'total' => $total,
        ]);
    }

    #[Route('/tag/{slug}', name: 'app_blog_tag', methods: ['GET'])]
    public function byTag(string $slug, Request $request, TagRepository $tagRepository, PostRepository $postRepository): Response
    {
        $tag = $tagRepository->findOneBy(['slug' => $slug]);
        if (!$tag) {
            throw $this->createNotFoundException('Tag introuvable.');
        }

        $page = $request->query->getInt('page', 1);
        $paginator = $postRepository->findPublishedPaginated($page, null, null, $tag);
        $total = \count($paginator);

        return $this->render('blog/tag.html.twig', [
            'tag' => $tag,
            'posts' => $paginator,
            'currentPage' => $page,
            'totalPages' => max(1, (int) ceil($total / PostRepository::PER_PAGE)),
            'total' => $total,
        ]);
    }

    #[Route('/article/{slug}', name: 'app_blog_show', methods: ['GET'])]
    public function show(
        string $slug,
        PostRepository $postRepository,
        EntityManagerInterface $em,
    ): Response {
        $post = $postRepository->findOnePublishedBySlug($slug);
        if (!$post instanceof Post) {
            throw $this->createNotFoundException('Article introuvable.');
        }

        $post->incrementViews();
        $em->flush();

        return $this->render('blog/show.html.twig', [
            'post' => $post,
            // le contenu est deja du HTML : on le passe tel quel
            'contentHtml' => $post->getContent(),
            'related' => $postRepository->findRelated($post),
        ]);
    }

    #[Route('/rss.xml', name: 'app_blog_rss', defaults: ['_format' => 'xml'], methods: ['GET'])]
    public function rss(PostRepository $postRepository): Response
    {
        $posts = $postRepository->createQueryBuilder('p')
            ->andWhere('p.publishedAt IS NOT NULL')
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();

        $response = $this->render('blog/rss.xml.twig', ['posts' => $posts]);
        $response->headers->set('Content-Type', 'application/rss+xml; charset=UTF-8');
        $response->headers->set('Cache-Control', 'public, s-maxage=3600, max-age=3600');

        return $response;
    }

}

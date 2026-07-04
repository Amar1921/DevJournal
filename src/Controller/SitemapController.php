<?php

namespace App\Controller;

use App\Entity\Post;
use App\Repository\PostRepository;
use App\Repository\TagRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SitemapController extends AbstractController
{
    #[Route('/sitemap.xml', name: 'app_sitemap', defaults: ['_format' => 'xml'], methods: ['GET'])]
    public function sitemap(
        PostRepository        $postRepository,
        TagRepository         $tagRepository,
        UrlGeneratorInterface $urlGenerator
    ): Response
    {
        $urls = [];

        // 1. Page d'accueil
        $urls[] = [
            'loc' => $urlGenerator->generate('app_blog_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'priority' => '1.0',
            'changefreq' => 'daily',
        ];

        // 2. Pages par type (article, bug, parcours)
        foreach (['article', 'bug', 'parcours'] as $type) {
            $urls[] = [
                'loc' => $urlGenerator->generate('app_blog_index', ['type' => $type], UrlGeneratorInterface::ABSOLUTE_URL),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        // 3. Tags
        $tags = $tagRepository->findAll();
        foreach ($tags as $tag) {
            $urls[] = [
                'loc' => $urlGenerator->generate('app_blog_tag', ['slug' => $tag->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ];
        }

        // 4. Articles publiés
        $posts = $this->getAllPublishedPosts($postRepository);

        foreach ($posts as $post) {
            $urls[] = [
                'loc' => $urlGenerator->generate('app_blog_show', ['slug' => $post->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                'lastmod' => $post->getUpdatedAt()?->format('c') ?? $post->getPublishedAt()->format('c'),
                'priority' => '0.9',
                'changefreq' => 'monthly',
            ];
        }

        // 5. Page contact
        $urls[] = [
            'loc' => $urlGenerator->generate('app_contact', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'priority' => '0.5',
            'changefreq' => 'yearly',
        ];

        $response = $this->render('sitemap.xml.twig', ['urls' => $urls]);
        $response->headers->set('Content-Type', 'application/xml');
        $response->headers->set('Cache-Control', 'public, s-maxage=3600, max-age=3600');

        return $response;
    }

    /**
     * Récupère tous les posts publiés, triés du plus récent au plus ancien.
     */
    private function getAllPublishedPosts(PostRepository $postRepository): array
    {
        return $postRepository->createQueryBuilder('p')
            ->andWhere('p.publishedAt IS NOT NULL')
            ->orderBy('p.publishedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}

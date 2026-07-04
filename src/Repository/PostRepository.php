<?php

namespace App\Repository;

use App\Entity\Post;
use App\Entity\Tag;
use App\Enum\PostType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository
{
    public const PER_PAGE = 9;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }


    public function findOnePublishedBySlug(string $slug): ?Post
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.slug = :slug')
            ->andWhere('p.published = true')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return Post[]
     */
    public function findLatest(int $limit = 5): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.published = true')
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Posts liés (même type), en excluant le post courant.
     *
     * @return Post[]
     */
    public function findRelated(Post $post, int $limit = 3): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.published = true')
            ->andWhere('p.type = :type')
            ->andWhere('p.id != :id')
            ->setParameter('type', $post->getType())
            ->setParameter('id', $post->getId())
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<string, int> compte par type (valeur enum => nombre)
     */
    public function countByType(): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('p.type AS type, COUNT(p.id) AS total')
            ->andWhere('p.published = true')
            ->groupBy('p.type')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($rows as $row) {
            $value = $row['type'] instanceof PostType ? $row['type']->value : (string)$row['type'];
            $counts[$value] = (int)$row['total'];
        }

        return $counts;
    }


   public function findPublishedPaginated(
    int       $page,
    ?PostType $type = null,
    ?string   $search = null,
    ?Tag      $tag = null,
    string    $sort = 'recent',
): Paginator
{
    $qb = $this->createQueryBuilder('p')
        ->andWhere('p.published = true');

    if ($type) {
        $qb->andWhere('p.type = :type')->setParameter('type', $type);
    }

    if ($tag) {
        $qb->join('p.tags', 't')->andWhere('t = :tag')->setParameter('tag', $tag);
    }

    if ($search) {
        $qb->andWhere('p.title LIKE :search OR p.excerpt LIKE :search OR p.content LIKE :search')
            ->setParameter('search', '%' . $search . '%');
    }

    match ($sort) {
        // populaires : simplement les plus vues en premier
        'popular' => $qb->orderBy('p.views', 'DESC'),

        // a la une : les articles avec un featuredPosition passent devant
        // (les NULL sont repousses en fin grace au CASE WHEN), tries par
        // position croissante, puis par date pour les non-featured
        'featured' => $qb
            ->addSelect('CASE WHEN p.featuredPosition IS NULL THEN 1 ELSE 0 END AS HIDDEN is_not_featured')
            ->orderBy('is_not_featured', 'ASC')
            ->addOrderBy('p.featuredPosition', 'ASC')
            ->addOrderBy('p.publishedAt', 'DESC'),

        // recent (defaut) : les plus recents en premier
        default => $qb->orderBy('p.publishedAt', 'DESC'),
    };

    $qb->setFirstResult(self::PER_PAGE * ($page - 1))
        ->setMaxResults(self::PER_PAGE);

    return new Paginator($qb, fetchJoinCollection: false);


}
}

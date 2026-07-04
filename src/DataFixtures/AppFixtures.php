<?php

namespace App\DataFixtures;

use App\Entity\Post;
use App\Entity\Tag;
use App\Entity\User;
use App\Enum\PostType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // --- Auteur ---
        $author = new User();
        $author->setEmail('admin@amarsyll.pro');
        $author->setDisplayName('Amar Syll');
        $author->setRoles(['ROLE_ADMIN']);
        $author->setIsVerified(true);
        $author->setPassword($this->hasher->hashPassword($author, 'admin1234'));
        $manager->persist($author);

        // --- Tags ---
        $tagNames = [
            'Symfony', 'React', 'PHP', 'Doctrine', 'Redux Toolkit', 'Vite',
            'Tailwind CSS', 'EasyAdmin', 'FrankenPHP', 'JWT', 'MySQL', 'API Platform',
            'DevOps', 'VPS', 'SEO', 'Docker', 'Twig', 'Mercure', 'Testing', 'Sécurité',
        ];

        /** @var Tag[] $tags */
        $tags = [];
        foreach ($tagNames as $name) {
            $tag = new Tag();
            $tag->setName($name);
            $manager->persist($tag);
            $tags[] = $tag;
        }

        // --- Contenu réutilisable ---
        $types = PostType::cases();

        $titlesByType = [
            'article' => [
                'Structurer une application Symfony 8 proprement',
                'Migrer vers Doctrine ORM 3 sans casser la prod',
                'Optimiser les requêtes N+1 avec Doctrine',
                'Redux Toolkit : gérer un état complexe côté React',
                'Vite + Symfony : configurer un build performant',
                'Tailwind CSS v4 : ce qui change vraiment',
                'Mettre en place Mercure pour du temps réel',
                'Générer un sitemap dynamique en Symfony',
                'Structured data JSON-LD pour le SEO',
                'Déployer FrankenPHP en production',
                'Sécuriser une API avec JWT et refresh tokens',
                'EasyAdmin 5 : personnaliser ses CRUD',
                'Gérer les uploads d\'images avec VichUploader',
                'Cache HTTP et invalidation dans Symfony',
                'Écrire des tests fonctionnels utiles',
                'Mettre en cache Doctrine efficacement',
                'Internationaliser une app Symfony/React',
                'Server-Side Rendering avec react-snap',
                'Monitorer un VPS avec fail2ban et CrowdSec',
                'Automatiser ses déploiements sans CI lourde',
            ],
            'bug' => [
                'Doctrine : erreur de syntaxe dans une requête DQL',
                'Sitemap à 0 URL indexée : le piège du QueryBuilder',
                'CORS bloquant : la config qui manquait',
                'Fuite mémoire avec un process PM2 Node.js',
                'Session JWT invalidée à chaque requête',
                'Migration Doctrine qui échoue en silence',
                'highlight.js qui ne se recharge pas après navigation',
                'PHP-FPM saturé : diagnostiquer les workers',
                'Let\'s Encrypt : renouvellement SSL bloqué',
                'Enum Doctrine : valeur non reconnue en base',
                'ManyToMany fantôme : les tags qui disparaissent',
                'Apache VirtualHost : le mauvais document root',
                'MySQL deadlock sous forte charge',
                'Vite HMR cassé derrière un reverse proxy',
                'Cascade persist qui duplique les entités',
            ],
            'parcours' => [
                'De la physique-chimie au développement web',
                'Mon premier client en freelance',
                'Construire baccalaureat.sn de zéro',
                'Préparer son installation en France comme dev',
                'Passer le Titre Professionnel DWWM',
                'Gérer 15 applications sur un seul VPS',
                'Trouver un CDI en tant que dev auto-didacte',
                'Lancer une micro-SaaS rentable',
                'Structurer son activité freelance à l\'international',
                'Un an à construire mon portfolio technique',
                'Ce que m\'a appris le support Service Desk',
                'Concilier veille technique et projets perso',
                'Bâtir une présence pro pour le marché français',
                'Mes routines de deep work de développeur',
                'Devenir full-stack en partant du back-end',
            ],
        ];

        $paragraph = <<<'HTML'
<h2>Contexte</h2>
<p>Dans cet article, je reviens sur une problématique concrète rencontrée en production
sur mon stack <strong>Symfony 8 / React</strong>. L'objectif est de partager une solution
reproductible et les pièges à éviter.</p>

<pre><code class="language-php">public function findPublished(): array
{
    return $this-&gt;createQueryBuilder('p')
        -&gt;andWhere('p.published = true')
        -&gt;orderBy('p.publishedAt', 'DESC')
        -&gt;getQuery()
        -&gt;getResult();
}
</code></pre>

<h2>Solution</h2>
<p>La clé était d'isoler le problème puis de valider chaque hypothèse par un test.
Voici le raisonnement étape par étape, avec les commandes exécutées sur le VPS Ubuntu.</p>

<ul>
    <li>Diagnostic reproductible</li>
    <li>Correctif minimal</li>
    <li>Vérification en pré-production</li>
    <li>Déploiement</li>
</ul>

<h2>Conclusion</h2>
<p>Un cas simple en apparence, mais qui illustre l'importance d'une base saine.</p>
HTML;

        $counter = 0;
        $now = new \DateTimeImmutable();

        foreach ($types as $type) {
            foreach ($titlesByType[$type->value] as $i => $title) {
                $post = new Post();
                $post->setTitle($title);
                $post->setType($type);
                $post->setExcerpt(mb_substr(strip_tags($title).' — retour d\'expérience et solution détaillée.', 0, 280));
                $post->setContent($paragraph);
                $post->setAuthor($author);
                $post->setViews(random_int(0, 5000));

                // Répartition des dates sur ~18 mois
                $daysAgo = random_int(1, 540);
                $createdAt = $now->modify("-{$daysAgo} days");
                $post->setCreatedAt($createdAt);

                // ~80% publiés
                $isPublished = random_int(1, 100) <= 80;
                $post->setPublished($isPublished);
                if ($isPublished) {
                    $post->setPublishedAt($createdAt->modify('+'.random_int(0, 48).' hours'));
                }

                // Quelques posts mis en avant
                if ($counter < 4) {
                    $post->setFeaturedPosition($counter + 1);
                }

                // 2 à 4 tags aléatoires
                shuffle($tags);
                $nbTags = random_int(2, 4);
                for ($t = 0; $t < $nbTags; ++$t) {
                    $post->addTag($tags[$t]);
                }

                $manager->persist($post);
                ++$counter;
            }
        }

        $manager->flush();
    }
}

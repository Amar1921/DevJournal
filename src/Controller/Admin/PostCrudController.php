<?php

namespace App\Controller\Admin;

use App\Entity\Post;
use App\Entity\User;
use App\Enum\PostType;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Vich\UploaderBundle\Form\Type\VichImageType;

class PostCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly Security $security,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Post::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Article')
            ->setEntityLabelInPlural('Articles')
            ->setPageTitle('index', 'Articles du blog')
            ->setPageTitle('new', 'Nouvel article')
            ->setPageTitle('edit', fn (Post $p) => sprintf('Éditer « %s »', $p->getTitle()))
            ->setPageTitle('detail', fn (Post $p) => $p->getTitle())
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setPaginatorPageSize(20)
            ->setSearchFields(['title', 'excerpt', 'content', 'slug']);
    }

    public function configureFields(string $pageName): iterable
    {
        // ===== Onglet Contenu =====
        yield FormField::addTab('Contenu')->setIcon('fa fa-pen');

        yield IdField::new('id')->onlyOnIndex();

        yield TextField::new('title', 'Titre')
            ->setColumns(8)
            ->setHelp('Le titre principal de l\'article.');

        yield SlugField::new('slug', 'Slug')
            ->setTargetFieldName('title')
            ->setColumns(4)
            ->hideOnIndex()
            ->setHelp('Généré depuis le titre, modifiable.');

        yield ChoiceField::new('type', 'Type')
            ->setChoices(self::typeChoices())
            ->renderAsBadges([
                PostType::Article->value  => 'info',
                PostType::Bug->value      => 'danger',
                PostType::Parcours->value => 'success',
            ])
            ->setColumns(4);

        yield TextareaField::new('excerpt', 'Extrait')
            ->setNumOfRows(2)
            ->setMaxLength(280)
            ->hideOnIndex()
            ->setColumns(8)
            ->setHelp('Résumé court (max 280 caractères), utilisé en liste et SEO.');

        yield TextEditorField::new('content', 'Contenu')
            ->onlyOnForms()
            ->setColumns(12)
            ->setNumOfRows(20)
            ->setHelp('Éditeur riche : gras, italique, titres, listes, liens, images.');

        // ===== Onglet Média =====
        yield FormField::addTab('Média')->setIcon('fa fa-image');

        // Champ d'UPLOAD : un TextField neutre habille en VichImageType.
        // C'est VichUploader (mapping post_images) qui gere le dossier de dépôt,
        // donc EasyAdmin ne reclame PAS setUploadDir().
        yield TextField::new('imageFile', 'Image de couverture')
            ->setFormType(VichImageType::class)
            ->setFormTypeOptions([
                'allow_delete' => true,
                'download_uri' => false,
                'image_uri'    => true,
                'asset_helper' => true,
            ])
            ->onlyOnForms()
            ->setColumns(6)
            ->setHelp('JPG/PNG/WebP, 4 Mo max. Ratio conseillé 16:9.');

        // Champ d'AFFICHAGE seul (jamais en formulaire) : la vignette.
        yield ImageField::new('coverImage', 'Couverture')
            ->setBasePath('/uploads/posts')
            ->hideOnForm()
            ->formatValue(static fn ($v) => $v ?: null);

        // ===== Onglet Publication =====
        yield FormField::addTab('Publication')->setIcon('fa fa-rocket');

        yield BooleanField::new('published', 'Publié')
            ->renderAsSwitch(true)
            ->setColumns(4);

        yield DateTimeField::new('publishedAt', 'Date de publication')
            ->hideOnIndex()
            ->setColumns(4)
            ->setHelp('Vide = renseigné automatiquement à la publication.');

        yield AssociationField::new('tags', 'Tags')
            ->setFormTypeOption('by_reference', false)
            ->autocomplete()
            ->setColumns(8)
            ->setHelp('Tapez pour rechercher ou créer des tags.');

        yield AssociationField::new('author', 'Auteur')
            ->hideOnIndex()
            ->setColumns(4);

        yield IntegerField::new('featuredPosition', 'Ordre à la une')
            ->setColumns(4)
            ->setRequired(false)
            ->setHelp('Laisser vide = non mis en avant. 1 = première position, 2 = deuxième, etc. Plusieurs articles peuvent partager un numéro, ils seront alors départagés par date.')
            ->formatValue(static fn ($v) => $v ?? '—');

        // ===== Colonnes index =====
        yield IntegerField::new('views', 'Vues')
            ->onlyOnIndex()
            ->setTextAlign('right');

        yield DateTimeField::new('createdAt', 'Créé le')
            ->onlyOnIndex();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('type', 'Type')->setChoices(self::typeChoices()))
            ->add(BooleanFilter::new('published', 'Publié'))
            ->add(EntityFilter::new('tags', 'Tags'))
            ->add(EntityFilter::new('author', 'Auteur'))
            ->add(NumericFilter::new('featuredPosition', 'Ordre à la une'))
            ->add(DateTimeFilter::new('publishedAt', 'Date de publication'));
    }

    public function configureActions(Actions $actions): Actions
    {
        $viewOnSite = Action::new('viewOnSite', 'Voir', 'fa fa-eye')
            ->linkToUrl(fn (Post $p) => '/article/'.$p->getSlug())
            ->setHtmlAttributes(['target' => '_blank'])
            ->displayIf(static fn (Post $p) => $p->isPublished());

        $duplicate = Action::new('duplicate', 'Dupliquer', 'fa fa-copy')
            ->linkToCrudAction('duplicatePost');

        return $actions
            ->add(Crud::PAGE_INDEX, $viewOnSite)
            ->add(Crud::PAGE_INDEX, $duplicate)
            ->add(Crud::PAGE_DETAIL, $viewOnSite)
            ->add(Crud::PAGE_EDIT, Action::INDEX)
            ->setPermission('duplicate', 'ROLE_ADMIN');
    }

    /**
     * Auto-affecte l'auteur courant à la création si absent.
     */
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof Post && null === $entityInstance->getAuthor()) {
            $user = $this->security->getUser();
            if ($user instanceof User) {
                $entityInstance->setAuthor($user);
            }
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    /**
     * Action custom : duplique un article en brouillon, puis ouvre l'édition.
     */
    #[AdminRoute('/{entityId}/duplicate', name: 'duplicate')]
    public function duplicatePost(Request $request): Response
    {
        $id = $request->query->get('entityId');
        $post = $this->em->getRepository(Post::class)->find($id);

        if (!$post instanceof Post) {
            $this->addFlash('danger', 'Article introuvable.');

            return $this->redirect(
                $this->adminUrlGenerator->setController(self::class)->setAction(Crud::PAGE_INDEX)->generateUrl()
            );
        }

        $copy = new Post();
        $copy->setTitle($post->getTitle().' (copie)');
        $copy->setSlug(null);
        $copy->setType($post->getType());
        $copy->setExcerpt($post->getExcerpt());
        $copy->setContent($post->getContent());
        $copy->setPublished(false);
        foreach ($post->getTags() as $tag) {
            $copy->addTag($tag);
        }
        $user = $this->security->getUser();
        if ($user instanceof User) {
            $copy->setAuthor($user);
        }

        $this->em->persist($copy);
        $this->em->flush();

        $this->addFlash('success', 'Article dupliqué en brouillon.');

        return $this->redirect(
            $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction(Crud::PAGE_EDIT)
                ->setEntityId($copy->getId())
                ->generateUrl()
        );
    }

    /**
     * @return array<string, PostType>
     */
    private static function typeChoices(): array
    {
        $choices = [];
        foreach (PostType::cases() as $case) {
            $choices[$case->label()] = $case;
        }

        return $choices;
    }
}

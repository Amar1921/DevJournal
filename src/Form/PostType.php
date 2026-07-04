<?php
// src/Form/PostType.php
namespace App\Form;

use App\Entity\Post;
use App\Entity\Tag;
use App\Enum\PostType as PostTypeEnum;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{
    TextType, TextareaType, CheckboxType, EnumType
};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichImageType;

class PostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('type', EnumType::class, [
                'label' => 'Type',
                'class' => PostTypeEnum::class,
                // adapte le label si ton enum a une méthode label()
                'choice_label' => fn (PostTypeEnum $t) => ucfirst(strtolower($t->name)),
            ])
            ->add('excerpt', TextareaType::class, [
                'label' => 'Extrait (résumé)',
                'required' => false,
                'attr' => ['rows' => 2, 'maxlength' => 280],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu',
                'required' => false,
                'attr' => ['class' => 'tinymce', 'rows' => 20],
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Image de couverture',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => false,
                'image_uri' => true,
            ])
            ->add('tags', EntityType::class, [
                'class' => Tag::class,
                'choice_label' => 'name',
                'multiple' => true,
                'required' => false,
                'by_reference' => false,
                'label' => 'Tags',
            ])
            ->add('published', CheckboxType::class, [
                'label' => 'Publié',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Post::class]);
    }
}

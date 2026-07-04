<?php

namespace App\Admin\Field;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * Champ EasyAdmin : editeur Markdown moderne (Toast UI Editor) charge depuis
 * un CDN, avec toutes les options (gras, italique, titres, listes, liens,
 * images, tableaux, blocs de code, aperçu WYSIWYG <-> Markdown).
 *
 * Autonome : ne depend PAS du build Vite ni d'AssetMapper. Le CSS et le JS
 * sont injectes directement dans la page admin via le template du champ.
 *
 * Usage : yield MarkdownEditorField::new('content', 'Contenu')->onlyOnForms();
 */
final class MarkdownEditorField implements FieldInterface
{
    use FieldTrait;

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): FieldInterface
    {
        return (new self())
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(TextareaType::class)
            ->setFormTypeOption('attr', ['class' => 'markdown-editor-source'])
            // template form ET index/detail geres dans le meme fichier
            ->setTemplatePath('admin/field/markdown_editor.html.twig');
    }
}

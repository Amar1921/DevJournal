<?php

namespace App\Service;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Exception\CommonMarkException;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter as LeagueConverter;

/**
 * Convertit le Markdown des posts en HTML.
 *
 * - GitHub Flavored Markdown (tables, listes de taches, autolink…).
 * - Les blocs de code ``` ``` produisent <pre><code class="language-xxx">,
 *   ce que Highlight.js colore cote navigateur (voir base.html.twig front).
 * - Ancres automatiques sur les titres (HeadingPermalink) pour la navigation.
 *
 * Installation : composer require league/commonmark
 */
final class MarkdownConverter
{
    private LeagueConverter $converter;

    public function __construct()
    {
        $environment = new Environment([
            'heading_permalink' => [
                'html_class'    => 'heading-anchor',
                'id_prefix'     => '',
                'symbol'        => '#',
                'insert'        => 'before',
            ],
            'allow_unsafe_links' => false,
        ]);

        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new HeadingPermalinkExtension());

        $this->converter = new LeagueConverter($environment);
    }

    /**
     * @throws CommonMarkException
     */
    public function toHtml(?string $markdown): string
    {
        if (null === $markdown || '' === trim($markdown)) {
            return '';
        }

        return $this->converter->convert($markdown)->getContent();
    }
}

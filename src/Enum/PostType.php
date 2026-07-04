<?php

namespace App\Enum;

enum PostType: string
{
    case Article = 'article';
    case Bug = 'bug';
    case Parcours = 'parcours';

    public function label(): string
    {
        return match ($this) {
            self::Article => 'Article',
            self::Bug => 'Bug / Retour d\'expérience',
            self::Parcours => 'Parcours',
        };
    }

    /**
     * Classes Tailwind pour le badge de chaque type.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Article => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Bug => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::Parcours => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Article => '📝',
            self::Bug => '🐛',
            self::Parcours => '🚀',
        };
    }

    /**
     * @return array<string, string> label => value, pour les <select>/EasyAdmin
     */
    public static function choices(): array
    {
        $choices = [];
        foreach (self::cases() as $case) {
            $choices[$case->label()] = $case->value;
        }

        return $choices;
    }
}

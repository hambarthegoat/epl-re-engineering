<?php

namespace App\Support;

use Filament\Support\Colors\Color;
use Liberu\Foundation\Theme\Services\ThemeManager;

/**
 * Maps the active site theme's primary colour name to a Filament palette.
 */
final class ThemeColors
{
    /** @var array<string, array<int|string, string>> */
    private const array PALETTES = [
        'slate' => Color::Slate,
        'gray' => Color::Gray,
        'zinc' => Color::Zinc,
        'neutral' => Color::Neutral,
        'stone' => Color::Stone,
        'red' => Color::Red,
        'orange' => Color::Orange,
        'amber' => Color::Amber,
        'yellow' => Color::Yellow,
        'lime' => Color::Lime,
        'green' => Color::Green,
        'emerald' => Color::Emerald,
        'teal' => Color::Teal,
        'cyan' => Color::Cyan,
        'sky' => Color::Sky,
        'blue' => Color::Blue,
        'indigo' => Color::Indigo,
        'violet' => Color::Violet,
        'purple' => Color::Purple,
        'fuchsia' => Color::Fuchsia,
        'pink' => Color::Pink,
        'rose' => Color::Rose,
    ];

    /** Used when a theme names a colour Filament does not ship. */
    private const array FALLBACK_PALETTE = Color::Amber;

    public function __construct(private readonly ThemeManager $themes) {}

    /** @return array{primary: array<int|string, string>} */
    public function forSite(): array
    {
        $colorName = $this->themes->primaryColor($this->themes->getSiteTheme());

        return ['primary' => self::PALETTES[$colorName] ?? self::FALLBACK_PALETTE];
    }
}

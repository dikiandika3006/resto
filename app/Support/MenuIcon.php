<?php

namespace App\Support;

/**
 * Ikon emoji otomatis untuk menu dan kategori yang belum punya foto/ikon.
 */
class MenuIcon
{
    /** Urutan penting: kata kunci yang lebih spesifik ditaruh lebih dulu. */
    public const MENU = [
        'kopi' => '☕',
        'coffee' => '☕',
        'latte' => '☕',
        'alpukat' => '🥑',
        'jeruk' => '🍊',
        'lemon' => '🍋',
        'mangga' => '🥭',
        'semangka' => '🍉',
        'jus' => '🧃',
        'air mineral' => '💧',
        'teh' => '🍵',
        'susu' => '🥛',
        'coklat' => '🍫',
        'es krim' => '🍨',
        'soto' => '🍲',
        'sop' => '🍲',
        'bakso' => '🍲',
        'rawon' => '🍲',
        'mie' => '🍜',
        'mi ' => '🍜',
        'bihun' => '🍜',
        'kwetiau' => '🍜',
        'nasi goreng' => '🍛',
        'telur' => '🍳',
        'ayam bakar' => '🍗',
        'ayam' => '🍗',
        'bebek' => '🍗',
        'sate' => '🍢',
        'ikan' => '🐟',
        'lele' => '🐟',
        'cumi' => '🦑',
        'sapi' => '🥩',
        'iga' => '🥩',
        'kentang' => '🍟',
        'pisang' => '🍌',
        'tempe' => '🫓',
        'tahu' => '🫓',
        'mendoan' => '🫓',
        'roti' => '🍞',
        'burger' => '🍔',
        'pizza' => '🍕',
        'salad' => '🥗',
        'sayur' => '🥬',
        'kue' => '🍰',
        'donat' => '🍩',
        'nasi' => '🍚',
    ];

    public const CATEGORY = [
        'minum' => '🥤',
        'kopi' => '☕',
        'camilan' => '🍟',
        'snack' => '🍟',
        'dessert' => '🍰',
        'paket' => '🍱',
        'makan' => '🍛',
        'tambahan' => '➕',
        'add' => '➕',
    ];

    public const DEFAULT = '🍽️';

    public static function forMenu(?string $name, ?string $category = null): string
    {
        $haystack = ' '.mb_strtolower((string) $name).' ';

        foreach (self::MENU as $keyword => $icon) {
            if (str_contains($haystack, $keyword)) {
                return $icon;
            }
        }

        return $category ? self::forCategory($category) : self::DEFAULT;
    }

    public static function forCategory(?string $name): string
    {
        $haystack = mb_strtolower((string) $name);

        foreach (self::CATEGORY as $keyword => $icon) {
            if (str_contains($haystack, $keyword)) {
                return $icon;
            }
        }

        return self::DEFAULT;
    }
}

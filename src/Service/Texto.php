<?php

declare(strict_types=1);

namespace App\Service;

final class Texto
{
    private const ACENTOS = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u', 'ç' => 'c',
    ];

    /** «Taza Mágica Ñandú» → «taza-magica-nandu». No depende de la extensión intl. */
    public static function slug(string $texto): string
    {
        $texto = strtr(mb_strtolower(trim($texto)), self::ACENTOS);
        $texto = preg_replace('~[^a-z0-9]+~', '-', $texto) ?? '';

        return trim(substr($texto, 0, 150), '-') ?: 'producto';
    }

    /** Entero no negativo de un campo JSON (centavos, piezas), o null si no lo es. */
    public static function entero(mixed $valor): ?int
    {
        $n = filter_var($valor, \FILTER_VALIDATE_INT);

        return false === $n || $n < 0 ? null : $n;
    }
}

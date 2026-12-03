<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Requisitos de contraseña, comunes a la consola y a la pantalla de usuarios.
 *
 * 10 caracteres con letras y números: aguanta la fuerza bruta (el login
 * además limita los intentos) sin hacer imposible teclearla en caja.
 */
final class PoliticaContrasena
{
    public const MINIMO = 10;

    /** Devuelve el primer incumplimiento, o null si la contraseña es válida. */
    public static function problema(string $contrasena, string $email): ?string
    {
        if (mb_strlen($contrasena) < self::MINIMO) {
            return 'La contraseña debe tener al menos '.self::MINIMO.' caracteres.';
        }

        if (mb_strlen($contrasena) > 4096) {
            return 'La contraseña es demasiado larga.';
        }

        if (!preg_match('/\p{L}/u', $contrasena) || !preg_match('/\d/', $contrasena)) {
            return 'La contraseña debe combinar letras y números.';
        }

        $local = strstr(mb_strtolower($email), '@', true);
        if (false !== $local && mb_strlen($local) >= 4 && str_contains(mb_strtolower($contrasena), $local)) {
            return 'La contraseña no puede contener el correo.';
        }

        if (\count(array_unique(mb_str_split($contrasena))) < 5) {
            return 'La contraseña repite demasiado los mismos caracteres.';
        }

        return null;
    }
}

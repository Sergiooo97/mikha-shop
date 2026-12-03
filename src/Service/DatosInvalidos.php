<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Error que se le explica a quien usa la tienda: stock insuficiente, un campo
 * vacío, un estado que ya no se puede cambiar. La API lo responde como 422
 * con el mensaje tal cual (ver ApiErroresSubscriber).
 */
final class DatosInvalidos extends \DomainException
{
    /** @param array<string, string> $campos mensaje por campo del formulario */
    public function __construct(string $mensaje, public readonly array $campos = [])
    {
        parent::__construct($mensaje);
    }
}

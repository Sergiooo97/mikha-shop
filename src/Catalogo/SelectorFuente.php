<?php

declare(strict_types=1);

namespace App\Catalogo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Elige la fuente según TIENDA_FUENTE (`bd` o `json`). Ver config/services.yaml. */
final class SelectorFuente
{
    public function __construct(
        private readonly FuenteBd $bd,
        private readonly FuenteJson $json,
        #[Autowire('%env(TIENDA_FUENTE)%')]
        private readonly string $modo,
    ) {
    }

    public function fuente(): FuenteCatalogo
    {
        return 'json' === strtolower(trim($this->modo)) ? $this->json : $this->bd;
    }
}

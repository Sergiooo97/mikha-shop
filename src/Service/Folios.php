<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\FolioLote;
use App\Entity\Producto;
use App\Repository\FolioLoteRepository;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Los folios de producto («P-00042»): el siguiente libre, las hojas impresas
 * en blanco y qué es un código recién escaneado.
 */
final class Folios
{
    public function __construct(
        private readonly ProductoRepository $productos,
        private readonly FolioLoteRepository $lotes,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** 42 para «P-00042»; null si no tiene forma de folio. */
    public static function numero(string $texto): ?int
    {
        $patron = '~^'.preg_quote(Producto::FOLIO_PREFIJO, '~').'(\d{'.Producto::FOLIO_CIFRAS.',})$~';

        return 1 === preg_match($patron, mb_strtoupper(trim($texto)), $m) ? (int) $m[1] : null;
    }

    /**
     * El que sigue al más alto usado o apartado en una hoja: el folio
     * automático nunca repite uno que ya está pegado en una pieza.
     */
    public function siguiente(): string
    {
        $n = $this->mayorOcupado();
        do {
            $folio = Producto::folio(++$n);
        } while ($this->productos->skuOcupado($folio));

        return $folio;
    }

    /** Aparta `$cantidad` folios seguidos para imprimirlos en blanco. */
    public function apartar(int $cantidad, string $quien): FolioLote
    {
        if ($cantidad < 1 || $cantidad > FolioLote::MAX_POR_LOTE) {
            throw new DatosInvalidos(\sprintf('Elige entre 1 y %d folios.', FolioLote::MAX_POR_LOTE));
        }
        $lote = new FolioLote($this->mayorOcupado() + 1, $cantidad, $quien);
        $this->em->persist($lote);
        $this->em->flush();

        return $lote;
    }

    /**
     * Qué es un código escaneado al registrar:
     * - `producto`: ya es de un producto (por folio o código de barras).
     * - `folio`: un folio libre; `apartado` dice si salió de una hoja impresa.
     * - `contenedor`: la etiqueta de una caja («C-001»).
     * - `codigo`: un código de barras de fábrica que aún no tiene producto.
     * - `desconocido`: otra cosa (un QR con una dirección web, por ejemplo).
     *
     * @return array<string, mixed>
     */
    public function consultar(string $codigo): array
    {
        $codigo = trim($codigo);
        $mayus = mb_strtoupper($codigo);

        if (1 === preg_match(Producto::PATRON_CONTENEDOR, $mayus)) {
            return ['tipo' => 'contenedor', 'ubicacion' => Producto::normalizarUbicacion($mayus)];
        }
        $producto = $this->productos->porCodigo($codigo);
        if (null !== $producto) {
            return ['tipo' => 'producto', 'producto' => $producto->aArray()];
        }
        $numero = self::numero($codigo);
        if (null !== $numero) {
            return ['tipo' => 'folio', 'folio' => Producto::folio($numero), 'apartado' => $this->lotes->contiene($numero)];
        }
        if (1 === preg_match('~^[A-Za-z0-9._-]{4,40}$~', $codigo)) {
            return ['tipo' => 'codigo', 'codigo' => $codigo];
        }

        return ['tipo' => 'desconocido'];
    }

    private function mayorOcupado(): int
    {
        return max($this->productos->mayorFolio(), $this->lotes->mayorApartado());
    }
}

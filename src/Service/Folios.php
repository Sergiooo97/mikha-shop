<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Folio;
use App\Entity\FolioLote;
use App\Entity\Producto;
use App\Repository\FolioLoteRepository;
use App\Repository\FolioRepository;
use App\Repository\ProductoRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Los folios: de producto «P-00042» (reales) y «TEST-00003» (modo prueba), y
 * de contenedor «C-007».
 *
 * Reglas:
 * - Todo folio emitido queda en tienda_folio (ver Folio), salga de una hoja en
 *   blanco o sea manual (asignado o escrito al registrar): el número nunca se
 *   repite, aunque su producto se borre.
 * - Un folio real libre (producto sin registrar, contenedor vacío) se puede
 *   **anular** (etiqueta perdida o dañada) y **reactivar**; nunca se borra.
 * - Lo de prueba (folios, hojas y productos TEST-) sí se **borra** de verdad,
 *   para no dejar basura.
 */
final class Folios
{
    public function __construct(
        private readonly ProductoRepository $productos,
        private readonly FolioRepository $folios,
        private readonly FolioLoteRepository $lotes,
        private readonly EntityManagerInterface $em,
        private readonly Almacen $almacen,
    ) {
    }

    /**
     * «P-00042» → ['codigo' => 'P-00042', 'numero' => 42, 'prueba' => false];
     * null si no tiene forma de folio.
     *
     * @return array{codigo: string, numero: int, prueba: bool}|null
     */
    public static function analizar(string $texto): ?array
    {
        $patron = \sprintf('~^(%s|%s)(\d{%d,})$~', preg_quote(Producto::FOLIO_PREFIJO, '~'), preg_quote(Producto::PREFIJO_PRUEBA, '~'), Producto::FOLIO_CIFRAS);
        if (1 !== preg_match($patron, mb_strtoupper(trim($texto)), $m)) {
            return null;
        }
        $prueba = Producto::PREFIJO_PRUEBA === $m[1];

        return ['codigo' => Producto::folio((int) $m[2], $prueba), 'numero' => (int) $m[2], 'prueba' => $prueba];
    }

    /**
     * «c-7», «C-07», «C007» → ['codigo' => 'C-007', 'numero' => 7]; null si no
     * es un contenedor.
     *
     * @return array{codigo: string, numero: int}|null
     */
    public static function analizarContenedor(string $texto): ?array
    {
        if (1 !== preg_match(Producto::PATRON_CONTENEDOR, mb_strtoupper(trim($texto)))) {
            return null;
        }
        $numero = (int) preg_replace('~\D~', '', $texto);

        return ['codigo' => Producto::contenedor($numero), 'numero' => $numero];
    }

    /** El siguiente folio que nunca se ha emitido (no lo guarda: ver asegurar()). */
    public function siguiente(bool $prueba = false): string
    {
        $n = $this->mayorEmitido($prueba);
        do {
            $folio = Producto::folio(++$n, $prueba);
        } while (null !== $this->folios->porCodigo($folio) || $this->productos->skuOcupado($folio));

        return $folio;
    }

    /**
     * Antes de guardar un producto con este SKU: si tiene forma de folio, queda
     * registrado como emitido. Un folio anulado ya no se puede usar.
     */
    public function asegurar(string $sku): void
    {
        $datos = self::analizar($sku);
        if (null === $datos) {
            return;
        }
        $folio = $this->folios->porCodigo($datos['codigo']);
        if (null === $folio) {
            $this->em->persist(new Folio($datos['codigo']));
        } elseif ($folio->isAnulado()) {
            throw new DatosInvalidos('Revisa los datos marcados.', ['sku' => "El folio {$datos['codigo']} está anulado: usa otro o reactívalo en panel → Folios."]);
        }
    }

    /**
     * Igual que asegurar(), para el contenedor donde se guarda un producto
     * («C-007» escrito a mano queda emitido como manual).
     */
    public function asegurarContenedor(?string $ubicacion): void
    {
        $datos = null === $ubicacion ? null : self::analizarContenedor($ubicacion);
        if (null === $datos) {
            return;
        }
        $folio = $this->folios->porCodigo($datos['codigo']);
        if (null === $folio) {
            $this->em->persist(new Folio($datos['codigo']));
        } elseif ($folio->isAnulado()) {
            throw new DatosInvalidos('Revisa los datos marcados.', ['ubicacion' => "El contenedor {$datos['codigo']} está anulado: usa otro o reactívalo en panel → Folios."]);
        }
    }

    /** Aparta `$cantidad` folios seguidos (de producto o de contenedor) para imprimirlos en blanco. */
    public function apartar(int $cantidad, string $quien, bool $prueba = false, string $tipo = Folio::PRODUCTO): FolioLote
    {
        if ($cantidad < 1 || $cantidad > FolioLote::MAX_POR_LOTE) {
            throw new DatosInvalidos(\sprintf('Elige entre 1 y %d folios.', FolioLote::MAX_POR_LOTE));
        }
        $contenedor = Folio::CONTENEDOR === $tipo;
        $desde = ($contenedor ? $this->mayorContenedor() : $this->mayorEmitido($prueba)) + 1;
        if ($contenedor && $desde + $cantidad - 1 > 9999) {
            throw new DatosInvalidos('Los contenedores llegan hasta C-9999.');
        }
        $lote = new FolioLote($desde, $cantidad, $quien, $prueba, $tipo);
        $this->em->persist($lote);
        foreach ($lote->folios() as $codigo) {
            $this->em->persist(new Folio($codigo, $lote));
        }
        $this->em->flush();

        return $lote;
    }

    /**
     * Qué es un código escaneado al registrar:
     * - `producto`: ya es de un producto (por folio o código de barras).
     * - `folio`: un folio libre (`prueba` si es TEST-; `apartado` si salió de una hoja).
     * - `anulado`: un folio (de producto o contenedor) dado de baja.
     * - `contenedor`: la etiqueta de una caja («C-001»), con lo que tiene dentro.
     * - `codigo`: un código de barras de fábrica que aún no tiene producto.
     * - `desconocido`: otra cosa (un QR con una dirección web, por ejemplo).
     *
     * @return array<string, mixed>
     */
    public function consultar(string $codigo): array
    {
        $codigo = trim($codigo);
        $mayus = mb_strtoupper($codigo);

        $caja = self::analizarContenedor($mayus);
        if (null !== $caja) {
            if (true === $this->folios->porCodigo($caja['codigo'])?->isAnulado()) {
                return ['tipo' => 'anulado', 'folio' => $caja['codigo']];
            }

            return [
                'tipo' => 'contenedor',
                'ubicacion' => $caja['codigo'],
                'contenido' => $this->productos->contenidoDe([$caja['codigo']])[$caja['codigo']] ?? ['productos' => 0, 'piezas' => 0],
            ];
        }
        $producto = $this->productos->porCodigo($codigo);
        if (null !== $producto) {
            return ['tipo' => 'producto', 'producto' => $producto->aArray()];
        }
        $datos = self::analizar($codigo);
        if (null !== $datos) {
            $folio = $this->folios->porCodigo($datos['codigo']);
            if (null !== $folio && $folio->isAnulado()) {
                return ['tipo' => 'anulado', 'folio' => $datos['codigo']];
            }

            return ['tipo' => 'folio', 'folio' => $datos['codigo'], 'prueba' => $datos['prueba'], 'apartado' => null !== $folio?->getLote()];
        }
        if (1 === preg_match('~^[A-Za-z0-9._-]{4,40}$~', $codigo)) {
            return ['tipo' => 'codigo', 'codigo' => $codigo];
        }

        return ['tipo' => 'desconocido'];
    }

    /**
     * Los folios de un tipo (producto o contenedor) y modo, con su producto (o
     * lo que hay dentro del contenedor) y un resumen por estado y origen.
     *
     * @return array{resumen: array<string, int>, folios: list<array<string, mixed>>}
     */
    public function listar(string $tipo, bool $prueba, ?int $loteId = null, string $busqueda = ''): array
    {
        $contenedor = Folio::CONTENEDOR === $tipo;
        $prueba = $prueba && !$contenedor;
        $lote = null !== $loteId ? $this->lotes->find($loteId) : null;
        $lista = $this->folios->lista($tipo, $prueba, $lote, $busqueda);
        $codigos = array_map(static fn (Folio $f) => $f->getCodigo(), $lista);

        $conteo = $this->folios->conteo($tipo, $prueba);
        $registrados = \count($this->usados($this->folios->codigos($tipo, $prueba), $contenedor));

        if ($contenedor) {
            $contenido = $this->productos->contenidoDe($codigos);
            $folios = array_map(static fn (Folio $f) => $f->aArray(null, $contenido[$f->getCodigo()] ?? null), $lista);
        } else {
            $productos = $this->productos->porSkus($codigos);
            $folios = array_map(static function (Folio $f) use ($productos) {
                $p = $productos[$f->getCodigo()] ?? null;

                return $f->aArray(null === $p ? null : ['id' => $p->getId(), 'nombre' => $p->getNombre(), 'activo' => $p->isActivo()]);
            }, $lista);
        }

        return [
            'resumen' => [
                'total' => $conteo['total'],
                'registrados' => $registrados,
                'anulados' => $conteo['anulados'],
                'libres' => max(0, $conteo['total'] - $registrados - $conteo['anulados']),
                'manuales' => $conteo['manuales'],
                'deHojas' => $conteo['total'] - $conteo['manuales'],
            ],
            'folios' => $folios,
        ];
    }

    /** @return list<array<string, mixed>> las hojas de un tipo y modo, con lo vigente para reimprimir */
    public function hojas(string $tipo, bool $prueba): array
    {
        $contenedor = Folio::CONTENEDOR === $tipo;

        return array_map(function (FolioLote $l) use ($contenedor) {
            $usados = \count($this->usados($this->folios->codigosDe($l), $contenedor));

            return $l->aArray($usados, $this->folios->codigosDe($l, sinAnulados: true));
        }, $this->lotes->recientes($prueba && !$contenedor, $contenedor ? Folio::CONTENEDOR : Folio::PRODUCTO));
    }

    /**
     * Quitar un folio: uno real libre se **anula** (no se borra: el número ya
     * se imprimió); uno de prueba se **borra**, con su producto si lo tiene.
     *
     * @return string qué se hizo, para el aviso
     */
    public function quitar(string $codigo): string
    {
        $folio = $this->folios->porCodigo($codigo) ?? throw new DatosInvalidos("El folio {$codigo} no existe.");

        if ($folio->esContenedor()) {
            $dentro = $this->productos->contenidoDe([$folio->getCodigo()])[$folio->getCodigo()] ?? null;
            if (null !== $dentro) {
                throw new DatosInvalidos("{$folio->getCodigo()} tiene {$dentro['productos']} productos dentro: muévelos a otro contenedor antes de anularlo.");
            }
            $folio->setAnulado(true);
            $this->em->flush();

            return "{$folio->getCodigo()} quedó anulado: ya no se puede usar.";
        }

        $producto = $this->productos->porSkus([$folio->getCodigo()])[$folio->getCodigo()] ?? null;

        if ($folio->isPrueba()) {
            if (null !== $producto) {
                $this->borrarProducto($producto);
            }
            $this->em->remove($folio);
            $this->em->flush();

            return null !== $producto ? "{$folio->getCodigo()} y su producto «{$producto->getNombre()}» se borraron." : "{$folio->getCodigo()} se borró.";
        }
        if (null !== $producto) {
            throw new DatosInvalidos("{$folio->getCodigo()} es de «{$producto->getNombre()}»: para liberarlo, borra o cambia el folio del producto.");
        }
        $folio->setAnulado(true);
        $this->em->flush();

        return "{$folio->getCodigo()} quedó anulado: ya no se puede registrar.";
    }

    public function reactivar(string $codigo): void
    {
        $folio = $this->folios->porCodigo($codigo) ?? throw new DatosInvalidos("El folio {$codigo} no existe.");
        $folio->setAnulado(false);
        $this->em->flush();
    }

    /** Anula los folios libres que quedan en una hoja (hoja perdida o tirada). Devuelve cuántos. */
    public function anularLibresDe(int $loteId): int
    {
        $lote = $this->lotes->find($loteId) ?? throw new DatosInvalidos('La hoja no existe.');
        if ($lote->isPrueba()) {
            throw new DatosInvalidos('Las hojas de prueba se borran con «Borrar todo lo de prueba».');
        }
        $usados = $this->usados($this->folios->codigosDe($lote), Folio::CONTENEDOR === $lote->getTipo());
        $n = 0;
        foreach ($this->folios->findBy(['lote' => $lote, 'anulado' => false]) as $f) {
            if (!isset($usados[$f->getCodigo()])) {
                $f->setAnulado(true);
                ++$n;
            }
        }
        $this->em->flush();

        return $n;
    }

    /** @return array{productos: int, folios: int, hojas: int} lo que hay de prueba */
    public function cuantoHayDePrueba(): array
    {
        return [
            'productos' => \count($this->productos->dePrueba()),
            'folios' => $this->folios->conteo(Folio::PRODUCTO, true)['total'],
            'hojas' => \count($this->lotes->recientes(true, Folio::PRODUCTO, 10000)),
        ];
    }

    /** Borra de verdad todo lo de modo prueba: productos (y fotos), folios y hojas. */
    public function borrarPruebas(): array
    {
        $productos = $this->productos->dePrueba();
        foreach ($productos as $p) {
            $this->borrarProducto($p, false);
        }
        $this->em->flush();

        return [
            'productos' => \count($productos),
            'folios' => $this->folios->borrarPruebas(),
            'hojas' => $this->lotes->borrarPruebas(),
        ];
    }

    private function borrarProducto(Producto $producto, bool $guardar = true): void
    {
        $imagenes = $producto->getImagenes();
        $this->em->remove($producto);
        if ($guardar) {
            $this->em->flush();
        }
        array_map($this->almacen->borrar(...), $imagenes);
    }

    private function mayorEmitido(bool $prueba): int
    {
        $prefijo = $prueba ? Producto::PREFIJO_PRUEBA : Producto::FOLIO_PREFIJO;

        return max($this->folios->mayorNumero($prefijo), $this->productos->mayorFolio($prefijo));
    }

    private function mayorContenedor(): int
    {
        return max($this->folios->mayorNumero(Producto::CONTENEDOR_PREFIJO), $this->productos->mayorContenedor());
    }

    /**
     * Cuáles de estos códigos están en uso: con producto, o (contenedores) con
     * productos dentro.
     *
     * @param list<string> $codigos
     *
     * @return array<string, mixed> por código
     */
    private function usados(array $codigos, bool $contenedor): array
    {
        return $contenedor ? $this->productos->contenidoDe($codigos) : $this->productos->porSkus($codigos);
    }
}

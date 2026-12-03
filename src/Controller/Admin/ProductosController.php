<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Producto;
use App\Repository\CategoriaRepository;
use App\Repository\FolioRepository;
use App\Repository\ProductoRepository;
use App\Service\Almacen;
use App\Service\DatosInvalidos;
use App\Service\Folios;
use App\Service\Texto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin/productos')]
final class ProductosController extends AbstractController
{
    public function __construct(
        private readonly ProductoRepository $productos,
        private readonly CategoriaRepository $categorias,
        private readonly EntityManagerInterface $em,
        private readonly Almacen $almacen,
        private readonly FuenteCatalogo $fuente,
        private readonly Folios $folios,
        private readonly FolioRepository $folioRepo,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function lista(Request $request): JsonResponse
    {
        return $this->json($this->fuente->inventario($request->query->getString('q') ?: null));
    }

    #[Route('', methods: ['POST'])]
    public function crear(Request $request): JsonResponse
    {
        $this->soloConBaseDeDatos();
        $producto = new Producto();
        $this->aplicar($producto, $request->toArray());
        $this->em->persist($producto);
        $this->em->flush();

        return $this->json($producto->aArray(), 201);
    }

    #[Route('/{id}', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function editar(int $id, Request $request): JsonResponse
    {
        $producto = $this->buscar($id);
        $this->aplicar($producto, $request->toArray());
        $this->em->flush();

        return $this->json($producto->aArray());
    }

    /** Los tickets viejos conservan nombre y precio: borrar no altera las ventas. */
    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function borrar(int $id): JsonResponse
    {
        $producto = $this->buscar($id);
        // Con ventas o pedidos se desactiva, no se borra: así sus reportes y
        // tickets siguen ligados a él. Los de prueba siempre se pueden borrar.
        $ventas = $this->productos->vecesVendido($producto);
        if ($ventas > 0 && !$producto->esPrueba()) {
            throw new DatosInvalidos(\sprintf(
                '«%s» aparece en %d %s: no se puede borrar. Desmarca «Activo» para dejar de venderlo.',
                $producto->getNombre(), $ventas, 1 === $ventas ? 'venta o pedido' : 'ventas o pedidos',
            ));
        }
        // Su folio sigue emitido (tienda_folio) y queda libre: la etiqueta pegada
        // sirve para registrarlo de nuevo. Uno de prueba se borra con él.
        if ($producto->esPrueba()) {
            $folio = $this->folioRepo->porCodigo($producto->getSku());
            if (null !== $folio) {
                $this->em->remove($folio);
            }
        }
        $imagenes = $producto->getImagenes();
        $this->em->remove($producto);
        $this->em->flush();
        array_map($this->almacen->borrar(...), $imagenes);

        return $this->json(null, 204);
    }

    /**
     * Agrega una foto al final de la galería (hasta Producto::MAX_IMAGENES).
     * Va una por petición: varias juntas pasarían el post_max_size del hosting.
     */
    #[Route('/{id}/imagen', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function subirImagen(int $id, Request $request): JsonResponse
    {
        $producto = $this->buscar($id);
        $archivo = $request->files->get('imagen');
        if (!$archivo instanceof UploadedFile) {
            throw new DatosInvalidos('Elige una foto.');
        }
        if (\count($producto->getImagenes()) >= Producto::MAX_IMAGENES) {
            throw new DatosInvalidos(\sprintf('Cada producto puede tener hasta %d fotos. Quita una para subir otra.', Producto::MAX_IMAGENES));
        }

        $producto->setImagenes([...$producto->getImagenes(), $this->almacen->guardar($archivo)]);
        $this->em->flush();

        return $this->json($producto->aArray());
    }

    /** Quita una foto. Si era la portada, la siguiente toma su lugar. */
    #[Route('/{id}/imagen/{nombre}', methods: ['DELETE'], requirements: ['id' => '\d+', 'nombre' => '[a-f0-9]{20}\.(webp|jpg)'])]
    public function quitarImagen(int $id, string $nombre): JsonResponse
    {
        $producto = $this->buscar($id);
        if (!\in_array($nombre, $producto->getImagenes(), true)) {
            throw new NotFoundHttpException();
        }
        $producto->setImagenes(array_values(array_diff($producto->getImagenes(), [$nombre])));
        $this->em->flush();
        $this->almacen->borrar($nombre);

        return $this->json($producto->aArray());
    }

    /**
     * Nuevo orden de la galería (`{"orden": ["nombre.webp", ...]}`): la primera
     * queda de portada. Debe traer exactamente las fotos que ya tiene.
     */
    #[Route('/{id}/imagenes', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function ordenarImagenes(int $id, Request $request): JsonResponse
    {
        $producto = $this->buscar($id);
        $orden = $request->toArray()['orden'] ?? null;
        $actuales = $producto->getImagenes();
        if (!\is_array($orden) || \count($orden) !== \count($actuales) || [] !== array_diff($actuales, $orden)) {
            throw new DatosInvalidos('El orden no coincide con las fotos del producto. Recarga e intenta de nuevo.');
        }
        $producto->setImagenes(array_values(array_map('strval', $orden)));
        $this->em->flush();

        return $this->json($producto->aArray());
    }

    /** El catálogo JSON de demostración se edita en su archivo, no desde el panel. */
    private function soloConBaseDeDatos(): void
    {
        if ($this->fuente->esDemo()) {
            throw new DatosInvalidos('Modo demostración: el catálogo viene de un archivo JSON y no se edita desde el panel.');
        }
    }

    private function buscar(int $id): Producto
    {
        $this->soloConBaseDeDatos();

        return $this->productos->find($id) ?? throw new NotFoundHttpException();
    }

    /**
     * Importes en centavos. Un SKU vacío se genera solo con el siguiente folio
     * («P-00042»); borrarlo al editar le asigna uno nuevo.
     */
    private function aplicar(Producto $producto, array $d): void
    {
        $errores = [];

        $nombre = trim((string) ($d['nombre'] ?? ''));
        if ('' === $nombre || mb_strlen($nombre) > 160) {
            $errores['nombre'] = 'Escribe el nombre (hasta 160 caracteres).';
        }

        // Modo prueba: se pide al crear; uno que ya existe lo es por su folio TEST-.
        $prueba = null === $producto->getId() ? (bool) ($d['prueba'] ?? false) : $producto->esPrueba();
        $sku = mb_strtoupper(trim((string) ($d['sku'] ?? '')));
        if ('' === $sku) {
            $sku = $this->folios->siguiente($prueba);
        } elseif (!preg_match('~^[A-Z0-9._-]{1,40}$~', $sku)) {
            $errores['sku'] = 'Sólo letras, números, punto, guion y guion bajo.';
        } elseif (1 === preg_match(Producto::PATRON_CONTENEDOR, $sku)) {
            $errores['sku'] = 'Así se escriben los folios de contenedor (C-001). Déjalo vacío para que se genere solo.';
        } elseif ($prueba !== Producto::esFolioDePrueba($sku)) {
            $errores['sku'] = $prueba
                ? 'Un producto de prueba lleva folio TEST-. Déjalo vacío para que se genere solo.'
                : 'Los folios TEST- son sólo para el modo prueba.';
        } elseif ($this->productos->skuOcupado($sku, $producto->getId())) {
            $errores['sku'] = 'Otro producto ya usa este SKU.';
        }

        $precio = Texto::entero($d['precio'] ?? null);
        if (null === $precio) {
            $errores['precio'] = 'Escribe el precio.';
        }
        $anterior = null === ($d['precioAnterior'] ?? null) ? null : Texto::entero($d['precioAnterior']);
        if (null !== $anterior && null !== $precio && $anterior > 0 && $anterior <= $precio) {
            $errores['precioAnterior'] = 'El precio anterior debe ser mayor que el actual.';
        }

        $stock = Texto::entero($d['stock'] ?? 0);
        if (null === $stock) {
            $errores['stock'] = 'El stock debe ser un número entero.';
        }
        $minimo = Texto::entero($d['stockMinimo'] ?? 3);
        if (null === $minimo) {
            $errores['stockMinimo'] = 'Debe ser un número entero.';
        }

        $ubicacion = Producto::normalizarUbicacion((string) ($d['ubicacion'] ?? ''));
        if (null !== $ubicacion && mb_strlen($ubicacion) > 30) {
            $errores['ubicacion'] = 'Hasta 30 caracteres, por ejemplo C-001.';
        }

        $categoria = null;
        if (null !== ($d['categoriaId'] ?? null) && '' !== $d['categoriaId']) {
            $categoria = $this->categorias->find((int) $d['categoriaId']);
            if (null === $categoria) {
                $errores['categoriaId'] = 'La categoría no existe.';
            }
        }

        if ([] !== $errores) {
            throw new DatosInvalidos('Revisa los datos marcados.', $errores);
        }
        // Que el folio quede emitido para siempre (y que no esté anulado).
        $this->folios->asegurar($sku);
        $this->folios->asegurarContenedor($ubicacion);

        // El slug sigue al nombre, sin chocar con otro producto.
        $base = Texto::slug($nombre);
        $slug = $base;
        for ($i = 2; $this->productos->slugOcupado($slug, $producto->getId()); ++$i) {
            $slug = $base.'-'.$i;
        }

        $producto->setNombre($nombre)
            ->setSlug($slug)
            ->setSku($sku)
            ->setCodigoBarras(mb_substr((string) ($d['codigoBarras'] ?? ''), 0, 40))
            ->setDescripcion(mb_substr((string) ($d['descripcion'] ?? ''), 0, 5000))
            ->setPrecio((int) $precio)
            ->setPrecioAnterior($anterior)
            ->setStock((int) $stock)
            ->setStockMinimo((int) $minimo)
            ->setCategoria($categoria)
            ->setActivo((bool) ($d['activo'] ?? true))
            ->setEnLinea((bool) ($d['enLinea'] ?? true))
            ->setDestacado((bool) ($d['destacado'] ?? false))
            ->setEnvioGratis((bool) ($d['envioGratis'] ?? false))
            ->setUbicacion($ubicacion);

        // Uno de prueba nunca se vende: ni en la caja ni en la tienda en línea.
        if ($prueba) {
            $producto->setActivo(false)->setEnLinea(false)->setDestacado(false);
        }
    }
}

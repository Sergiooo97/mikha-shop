<?php

declare(strict_types=1);

namespace App\Catalogo;

use App\Entity\Categoria;
use App\Entity\Producto;
use App\Service\Texto;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Catálogo de demostración leído de un archivo JSON (por defecto
 * datos/catalogo-demo.json, generado con datos/generar_catalogo_demo.py).
 *
 * Sirve para ver la tienda, la caja y el panel con cientos de productos sin
 * tocar la base de datos. Es de sólo lectura: el stock no cambia al vender.
 */
final class FuenteJson implements FuenteCatalogo
{
    /** @var array{categorias: array<int, array<string, mixed>>, productos: list<array<string, mixed>>}|null */
    private ?array $datos = null;

    public function __construct(
        #[Autowire('%env(resolve:TIENDA_CATALOGO_JSON)%')]
        private readonly string $archivo,
    ) {
    }

    public function esDemo(): bool
    {
        return true;
    }

    public function categorias(bool $soloActivas = false): array
    {
        return array_values($this->datos()['categorias']);
    }

    public function catalogo(?string $categoria, ?string $busqueda, bool $soloDestacados): array
    {
        $lista = $this->filtrar($busqueda);
        if (null !== $categoria && '' !== $categoria) {
            $lista = array_filter($lista, static fn (array $p) => ($p['categoria']['slug'] ?? null) === $categoria);
        }
        if ($soloDestacados) {
            $lista = array_filter($lista, static fn (array $p) => $p['destacado']);
        }

        return array_values(array_map($this->publico(...), $lista));
    }

    public function porIds(array $ids): array
    {
        $ids = array_flip($ids);

        return array_values(array_map($this->publico(...), array_filter($this->datos()['productos'], static fn (array $p) => isset($ids[$p['id']]))));
    }

    public function producto(string $slug): ?array
    {
        foreach ($this->datos()['productos'] as $p) {
            if ($p['slug'] === $slug) {
                return $this->publico($p);
            }
        }

        return null;
    }

    public function inventario(?string $busqueda = null, bool $soloActivos = false): array
    {
        $lista = $this->filtrar($busqueda);
        usort($lista, static fn (array $a, array $b) => strcmp($a['nombre'], $b['nombre']));

        return array_map($this->completo(...), $lista);
    }

    public function porCodigo(string $codigo): ?array
    {
        $codigo = trim($codigo);
        foreach ($this->datos()['productos'] as $p) {
            if (0 === strcasecmp($p['sku'], $codigo) || ($p['codigoBarras'] ?? null) === $codigo) {
                return $this->completo($p);
            }
        }

        return null;
    }

    public function porResurtir(int $limite = 8): array
    {
        $lista = array_filter($this->datos()['productos'], static fn (array $p) => $p['stock'] <= $p['stockMinimo']);
        usort($lista, static fn (array $a, array $b) => $a['stock'] <=> $b['stock']);

        return array_map($this->completo(...), \array_slice($lista, 0, $limite));
    }

    /**
     * Entidad sin guardar, sólo para calcular el pedido. El id se fija por
     * reflexión porque en la base lo asigna MySQL y no tiene setter.
     */
    public function paraVenta(int $id): ?Producto
    {
        foreach ($this->datos()['productos'] as $p) {
            if ($p['id'] !== $id) {
                continue;
            }

            $producto = (new Producto())
                ->setNombre($p['nombre'])
                ->setSlug($p['slug'])
                ->setSku($p['sku'])
                ->setPrecio($p['precio'])
                ->setStock($p['stock'])
                ->setEnvioGratis($p['envioGratis'] ?? false);
            (new \ReflectionProperty(Producto::class, 'id'))->setValue($producto, $id);

            if (null !== $c = $p['categoria']) {
                $categoria = (new Categoria())->setNombre($c['nombre'])->setSlug($c['slug'])->setColor($c['color']);
                (new \ReflectionProperty(Categoria::class, 'id'))->setValue($categoria, $c['id']);
                $producto->setCategoria($categoria);
            }

            return $producto;
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private function filtrar(?string $busqueda): array
    {
        $lista = $this->datos()['productos'];
        $busqueda = mb_strtolower(trim((string) $busqueda));
        if ('' === $busqueda) {
            return $lista;
        }

        // Sin acentos en los dos lados: «lapiz» encuentra «Lápiz».
        $q = Texto::slug($busqueda);

        return array_values(array_filter($lista, static fn (array $p) => str_contains($p['_busqueda'], $q)
            || 0 === strcasecmp($p['sku'], $busqueda)
            || ($p['codigoBarras'] ?? null) === $busqueda));
    }

    private function publico(array $p): array
    {
        return [
            'id' => $p['id'],
            'nombre' => $p['nombre'],
            'slug' => $p['slug'],
            'descripcion' => $p['descripcion'],
            'precio' => $p['precio'],
            'precioAnterior' => $p['precioAnterior'],
            'disponible' => $p['stock'],
            'imagen' => $p['imagen'],
            'destacado' => $p['destacado'],
            'envioGratis' => $p['envioGratis'] ?? false,
            'categoria' => $p['categoria'],
            'marca' => $p['marca'],
            'imagenes' => $p['imagenes'],
            'calificacion' => $p['calificacion'],
            'resenas' => $p['resenas'],
            'vendidos' => $p['vendidos'],
            'envio' => $p['envio'],
            'garantia' => $p['garantia'],
            'devoluciones' => $p['devoluciones'],
        ];
    }

    private function completo(array $p): array
    {
        return [
            ...$this->publico($p),
            'sku' => $p['sku'],
            'codigoBarras' => $p['codigoBarras'],
            'stock' => $p['stock'],
            'stockMinimo' => $p['stockMinimo'],
            'ubicacion' => $p['ubicacion'] ?? null,
            'activo' => true,
            'enLinea' => true,
            'actualizadoEn' => null,
        ];
    }

    /** Lee el archivo una vez por petición y deja cada producto con su categoría y texto de búsqueda. */
    private function datos(): array
    {
        if (null !== $this->datos) {
            return $this->datos;
        }

        if (!is_file($this->archivo)) {
            throw new \RuntimeException(sprintf('No existe el catálogo de demostración %s (TIENDA_CATALOGO_JSON).', $this->archivo));
        }

        $json = json_decode((string) file_get_contents($this->archivo), true, flags: \JSON_THROW_ON_ERROR);

        $categorias = [];
        foreach ($json['categorias'] as $c) {
            $categorias[$c['id']] = $c;
        }

        $productos = [];
        foreach ($json['productos'] as $p) {
            $p['categoria'] = $categorias[$p['categoriaId']] ?? null;
            $p['_busqueda'] = Texto::slug($p['nombre'].' '.$p['marca'].' '.($p['categoria']['nombre'] ?? ''));
            $productos[] = $p;
        }

        return $this->datos = ['categorias' => $categorias, 'productos' => $productos];
    }
}

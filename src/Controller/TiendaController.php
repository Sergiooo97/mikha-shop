<?php

declare(strict_types=1);

namespace App\Controller;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Pedido;
use App\Entity\ZonaEnvio;
use App\Repository\ZonaEnvioRepository;
use App\Service\DatosInvalidos;
use App\Service\Ventas;
use Doctrine\DBAL\Exception as ErrorDeBase;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Tienda en línea: catálogo público y pedidos de clientes sin cuenta. */
#[Route('/api/tienda')]
final class TiendaController extends AbstractController
{
    /** Pago de los pedidos en línea: no hay pasarela, se cobra por fuera. */
    private const METODOS_WEB = ['transferencia', 'efectivo'];

    /** Órdenes del catálogo. «relevancia»: lo disponible primero, luego lo destacado y lo más vendido. */
    private const ORDENES = ['relevancia', 'vendidos', 'menor', 'mayor', 'calificacion', 'descuento', 'nuevos'];

    private const POR_PAGINA = 24;
    private const MAX_POR_PAGINA = 60;

    public function __construct(
        private readonly FuenteCatalogo $fuente,
        private readonly ZonaEnvioRepository $zonas,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(int:TIENDA_ENVIO_GRATIS_DESDE)%')] private readonly int $envioGratisDesde,
        #[Autowire('%env(TIENDA_WHATSAPP)%')] private readonly string $whatsapp,
        #[Autowire('%env(TIENDA_DATOS_TRANSFERENCIA)%')] private readonly string $datosTransferencia,
        #[Autowire('%env(int:TIENDA_PRECIO_UNICO)%')] private readonly int $precioUnico,
    ) {
    }

    #[Route('/config', methods: ['GET'])]
    public function config(): JsonResponse
    {
        return $this->json([
            'modo' => $this->fuente->esDemo() ? 'demo' : 'tienda',
            // Localidades con envío y su precio; fuera de la lista, se acuerda por WhatsApp.
            'zonas' => $this->zonasActivas(),
            // Null = sin envío gratis por monto.
            'envioGratisDesde' => $this->envioGratisDesde > 0 ? $this->envioGratisDesde * 100 : null,
            'whatsapp' => preg_replace('~\D~', '', $this->whatsapp),
            'datosTransferencia' => $this->datosTransferencia,
            // Sección «Todo a $X»; null si está apagada.
            'precioUnico' => $this->precioUnico > 0 ? $this->precioUnico * 100 : null,
        ]);
    }

    #[Route('/categorias', methods: ['GET'])]
    public function categorias(): JsonResponse
    {
        return $this->json($this->fuente->categorias(soloActivas: true));
    }

    /**
     * Catálogo paginado: `?categoria=&q=&destacados=1&precio=&excluirPrecio=&orden=&pagina=&porPagina=`.
     * Con `?ids=1,2,3` devuelve sólo esos (lo usa el carrito para ponerse al día).
     *
     * `precio` (centavos) deja sólo los productos con ese precio exacto, y la
     * respuesta suma `categorias`: cuántos hay de ese precio en cada una, para
     * los filtros de la sección «Todo a $X». `excluirPrecio` hace lo contrario
     * (la portada lo usa para que «Ofertas del día» no repita esa sección).
     */
    #[Route('/productos', methods: ['GET'])]
    public function productos(Request $request): JsonResponse
    {
        if ($request->query->has('ids')) {
            $ids = array_slice(array_filter(array_map('intval', explode(',', $request->query->getString('ids')))), 0, 200);

            return $this->json(['productos' => $this->fuente->porIds($ids), 'total' => \count($ids), 'pagina' => 1, 'paginas' => 1]);
        }

        $categoria = $request->query->getString('categoria') ?: null;
        $busqueda = $request->query->getString('q') ?: null;
        $destacados = $request->query->getBoolean('destacados');
        $lista = $this->fuente->catalogo($categoria, $busqueda, $destacados);

        if ($request->query->has('excluirPrecio')) {
            $excluir = $request->query->getInt('excluirPrecio');
            $lista = array_values(array_filter($lista, static fn (array $p) => $p['precio'] !== $excluir));
        }

        $facetas = null;
        if ($request->query->has('precio')) {
            $precio = $request->query->getInt('precio');
            $conPrecio = static fn (array $l) => array_values(array_filter($l, static fn (array $p) => $p['precio'] === $precio));
            $lista = $conPrecio($lista);
            $facetas = self::porCategoria(null === $categoria ? $lista : $conPrecio($this->fuente->catalogo(null, $busqueda, $destacados)));
        }

        $orden = \in_array($request->query->getString('orden'), self::ORDENES, true) ? $request->query->getString('orden') : 'relevancia';
        usort($lista, self::comparador($orden));

        $porPagina = min(self::MAX_POR_PAGINA, max(1, $request->query->getInt('porPagina', self::POR_PAGINA)));
        $paginas = max(1, (int) ceil(\count($lista) / $porPagina));
        $pagina = min($paginas, max(1, $request->query->getInt('pagina', 1)));

        return $this->json([
            'productos' => array_slice($lista, ($pagina - 1) * $porPagina, $porPagina),
            'total' => \count($lista),
            'pagina' => $pagina,
            'paginas' => $paginas,
        ] + (null === $facetas ? [] : ['categorias' => $facetas]));
    }

    /**
     * Cuántos productos de la lista hay en cada categoría, en el orden de la tienda.
     *
     * @param list<array<string, mixed>> $lista
     *
     * @return list<array{slug: string, nombre: string, total: int}>
     */
    private static function porCategoria(array $lista): array
    {
        $cuenta = [];
        foreach ($lista as $p) {
            if (null === ($c = $p['categoria'] ?? null)) {
                continue;
            }
            $cuenta[$c['slug']] ??= ['slug' => $c['slug'], 'nombre' => $c['nombre'], 'orden' => $c['orden'] ?? 0, 'total' => 0];
            ++$cuenta[$c['slug']]['total'];
        }
        usort($cuenta, static fn (array $a, array $b) => [$a['orden'], $a['nombre']] <=> [$b['orden'], $b['nombre']]);

        return array_map(static fn (array $c) => ['slug' => $c['slug'], 'nombre' => $c['nombre'], 'total' => $c['total']], $cuenta);
    }

    #[Route('/productos/{slug}', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function producto(string $slug): JsonResponse
    {
        return $this->json($this->fuente->producto($slug) ?? throw new NotFoundHttpException());
    }

    /**
     * Si la base no responde (o falta correr el SQL de envíos), la tienda
     * sigue abierta: sin lista, el cliente pide «otra localidad» y el envío
     * se acuerda por WhatsApp.
     *
     * @return list<array{id: int|null, nombre: string, costo: int}>
     */
    private function zonasActivas(): array
    {
        try {
            return array_map(
                static fn (ZonaEnvio $z) => ['id' => $z->getId(), 'nombre' => $z->getNombre(), 'costo' => $z->getCosto()],
                $this->zonas->ordenadas(soloActivas: true),
            );
        } catch (ErrorDeBase $e) {
            $this->logger->error('No se pudieron leer las localidades de envío: {mensaje}', ['mensaje' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Precio de la localidad, salvo que el pedido lleve un producto con envío
     * gratis (es un solo viaje) o pase del monto de envío gratis.
     */
    private function costoEnvio(ZonaEnvio $zona, Pedido $pedido): int
    {
        foreach ($pedido->getArticulos() as $articulo) {
            if ($articulo->getProducto()?->isEnvioGratis()) {
                return 0;
            }
        }
        if ($this->envioGratisDesde > 0 && $pedido->getSubtotal() >= $this->envioGratisDesde * 100) {
            return 0;
        }

        return $zona->getCosto();
    }

    private static function comparador(string $orden): \Closure
    {
        $descuento = static fn (array $p) => $p['precioAnterior'] ? 1 - $p['precio'] / $p['precioAnterior'] : 0;

        return match ($orden) {
            'menor' => static fn (array $a, array $b) => $a['precio'] <=> $b['precio'],
            'mayor' => static fn (array $a, array $b) => $b['precio'] <=> $a['precio'],
            'vendidos' => static fn (array $a, array $b) => ($b['vendidos'] ?? 0) <=> ($a['vendidos'] ?? 0),
            'calificacion' => static fn (array $a, array $b) => [$b['calificacion'] ?? 0, $b['resenas'] ?? 0] <=> [$a['calificacion'] ?? 0, $a['resenas'] ?? 0],
            'descuento' => static fn (array $a, array $b) => $descuento($b) <=> $descuento($a),
            'nuevos' => static fn (array $a, array $b) => $b['id'] <=> $a['id'],
            default => static fn (array $a, array $b) => [$a['disponible'] > 0 ? 0 : 1, $b['destacado'], $b['vendidos'] ?? 0, $a['nombre']]
                <=> [$b['disponible'] > 0 ? 0 : 1, $a['destacado'], $a['vendidos'] ?? 0, $b['nombre']],
        };
    }

    #[Route('/pedidos', methods: ['POST'])]
    public function pedir(
        Request $request,
        Ventas $ventas,
        #[Autowire(service: 'limiter.pedido_web')] RateLimiterFactoryInterface $limitador,
    ): JsonResponse {
        $datos = $request->toArray();
        $cliente = \is_array($datos['cliente'] ?? null) ? $datos['cliente'] : [];
        $nombre = trim((string) ($cliente['nombre'] ?? ''));
        $telefono = trim((string) ($cliente['telefono'] ?? ''));
        $email = trim((string) ($cliente['email'] ?? ''));
        $entrega = Pedido::ENTREGA_ENVIO === ($datos['entrega'] ?? null) ? Pedido::ENTREGA_ENVIO : Pedido::ENTREGA_RECOGER;
        $direccion = trim((string) ($datos['direccion'] ?? ''));
        // `zonaId`: una localidad de la lista; `otra` + `localidad`: una que se cotiza aparte.
        $zona = null;
        $porConfirmar = false;
        $localidad = '';
        $metodo = (string) ($datos['metodoPago'] ?? '');

        $errores = [];
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            $errores['nombre'] = 'Escribe tu nombre.';
        }
        if (\strlen(preg_replace('~\D~', '', $telefono) ?? '') < 10 || mb_strlen($telefono) > 30) {
            $errores['telefono'] = 'Escribe un teléfono de 10 dígitos.';
        }
        if ('' !== $email && (!filter_var($email, \FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180)) {
            $errores['email'] = 'El correo no es válido.';
        }
        if (Pedido::ENTREGA_ENVIO === $entrega) {
            if (mb_strlen($direccion) < 10) {
                $errores['direccion'] = 'Escribe la dirección completa para el envío.';
            }
            if ('otra' === ($datos['zonaId'] ?? null)) {
                $porConfirmar = true;
                $localidad = trim((string) ($datos['localidad'] ?? ''));
                if (mb_strlen($localidad) < 3 || mb_strlen($localidad) > 80) {
                    $errores['localidad'] = 'Escribe a qué localidad lo enviamos.';
                }
            } else {
                $zona = $this->zonas->find((int) ($datos['zonaId'] ?? 0));
                if (null === $zona || !$zona->isActiva()) {
                    $errores['zonaId'] = 'Elige a qué localidad lo enviamos.';
                } else {
                    $localidad = $zona->getNombre();
                }
            }
        }
        if (!\in_array($metodo, self::METODOS_WEB, true)) {
            $errores['metodoPago'] = 'Elige cómo vas a pagar.';
        }
        if ([] !== $errores) {
            throw new DatosInvalidos('Revisa los datos marcados.', $errores);
        }

        // Cada pedido aparta inventario: sin límite, un script podría agotar
        // la tienda. Se cuenta después de validar para no castigar a quien
        // corrige su formulario.
        if (!$limitador->create($request->getClientIp() ?? 'sin-ip')->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }

        $pedido = $ventas->crear(Pedido::CANAL_WEB, Ventas::leerArticulos($datos['articulos'] ?? null), function (Pedido $p) use ($nombre, $telefono, $email, $entrega, $direccion, $metodo, $datos, $zona, $porConfirmar, $localidad): void {
            $p->setClienteNombre($nombre)
                ->setClienteTelefono($telefono)
                ->setClienteEmail($email)
                ->setEntrega($entrega)
                ->setDireccion(Pedido::ENTREGA_ENVIO === $entrega ? mb_substr($direccion, 0, 500) : '')
                ->setLocalidad($localidad)
                ->setEnvioPorConfirmar($porConfirmar)
                ->setNotas(mb_substr(trim((string) ($datos['notas'] ?? '')), 0, 500))
                ->setMetodoPago($metodo);

            // El envío se calcula aquí, nunca se toma del navegador.
            $p->calcularTotales();
            $p->calcularTotales(envio: null === $zona ? 0 : $this->costoEnvio($zona, $p));
        });

        return $this->json($pedido->aArray(), 201);
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Pedido;
use App\Entity\Usuario;
use App\Repository\PedidoRepository;
use App\Service\DatosInvalidos;
use App\Service\Ventas;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Punto de venta: cobro en mostrador y corte de caja. */
#[Route('/api/pos')]
final class PosController extends AbstractController
{
    public function __construct(private readonly FuenteCatalogo $fuente)
    {
    }

    /** Todo lo que se puede vender, incluidos los artículos sólo de mostrador. */
    #[Route('/catalogo', methods: ['GET'])]
    public function catalogo(): JsonResponse
    {
        return $this->json([
            'demo' => $this->fuente->esDemo(),
            'categorias' => $this->fuente->categorias(),
            'productos' => $this->fuente->inventario(soloActivos: true),
        ]);
    }

    /** Escáner o SKU tecleado. */
    #[Route('/codigo/{codigo}', methods: ['GET'], requirements: ['codigo' => '[^/]{1,40}'])]
    public function codigo(string $codigo): JsonResponse
    {
        return $this->json($this->fuente->porCodigo($codigo) ?? throw new NotFoundHttpException());
    }

    #[Route('/ventas', methods: ['POST'])]
    public function cobrar(Request $request, Ventas $ventas, #[CurrentUser] Usuario $cajero): JsonResponse
    {
        $datos = $request->toArray();
        $metodo = (string) ($datos['metodoPago'] ?? '');
        if (!\array_key_exists($metodo, Pedido::METODOS_PAGO)) {
            throw new DatosInvalidos('Elige la forma de pago.');
        }
        $descuento = filter_var($datos['descuento'] ?? 0, \FILTER_VALIDATE_INT);
        if (false === $descuento || $descuento < 0) {
            throw new DatosInvalidos('El descuento no es válido.');
        }
        $recibido = null;
        if ('efectivo' === $metodo) {
            $recibido = filter_var($datos['pagoRecibido'] ?? null, \FILTER_VALIDATE_INT);
            if (false === $recibido || $recibido < 0) {
                throw new DatosInvalidos('Escribe con cuánto paga el cliente.');
            }
        }

        $pedido = $ventas->crear(Pedido::CANAL_POS, Ventas::leerArticulos($datos['articulos'] ?? null), function (Pedido $p) use ($datos, $metodo, $descuento, $recibido): void {
            $p->setMetodoPago($metodo)
                ->setClienteNombre(mb_substr(trim((string) ($datos['cliente'] ?? '')), 0, 120))
                ->setNotas(mb_substr(trim((string) ($datos['notas'] ?? '')), 0, 500));
            $p->calcularTotales($descuento);

            if (null !== $recibido && $recibido < $p->getTotal()) {
                throw new DatosInvalidos('El efectivo recibido no cubre el total.');
            }
            $p->registrarPago($recibido);
        }, $cajero);

        return $this->json($pedido->aArray(), 201);
    }

    /** Últimas ventas de mostrador del día: las propias, o todas si es admin. */
    #[Route('/ventas', methods: ['GET'])]
    public function ventasDelDia(PedidoRepository $pedidos, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $hoy = new \DateTimeImmutable('today');
        $lista = $pedidos->vendidos($hoy, $hoy->modify('+1 day'), Pedido::CANAL_POS, $usuario->esAdmin() ? null : $usuario);

        return $this->json(array_map(static fn (Pedido $p) => $p->aArray(), \array_slice($lista, 0, 30)));
    }

    /**
     * Corte de caja de un día: ventas de mostrador por forma de pago. Cada
     * cajero ve el suyo; el admin ve el de toda la tienda.
     */
    #[Route('/corte', methods: ['GET'])]
    public function corte(Request $request, PedidoRepository $pedidos, #[CurrentUser] Usuario $usuario): JsonResponse
    {
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('fecha')) ?: new \DateTimeImmutable('today');
        $lista = $pedidos->vendidos($fecha, $fecha->modify('+1 day'), Pedido::CANAL_POS, $usuario->esAdmin() ? null : $usuario);

        $porMetodo = array_fill_keys(array_keys(Pedido::METODOS_PAGO), ['ventas' => 0, 'total' => 0]);
        $porCajero = [];
        $total = $descuentos = $piezas = 0;
        foreach ($lista as $p) {
            $porMetodo[$p->getMetodoPago()]['ventas']++;
            $porMetodo[$p->getMetodoPago()]['total'] += $p->getTotal();
            $nombre = $p->getUsuario()?->getNombre() ?? 'Sin cajero';
            $porCajero[$nombre] ??= ['nombre' => $nombre, 'ventas' => 0, 'total' => 0];
            $porCajero[$nombre]['ventas']++;
            $porCajero[$nombre]['total'] += $p->getTotal();
            $total += $p->getTotal();
            $descuentos += $p->getDescuento();
            foreach ($p->getArticulos() as $a) {
                $piezas += $a->getCantidad();
            }
        }

        return $this->json([
            'fecha' => $fecha->format('Y-m-d'),
            'alcance' => $usuario->esAdmin() ? 'tienda' : 'cajero',
            'ventas' => \count($lista),
            'piezas' => $piezas,
            'total' => $total,
            'descuentos' => $descuentos,
            'porMetodo' => $porMetodo,
            'porCajero' => array_values($porCajero),
        ]);
    }
}

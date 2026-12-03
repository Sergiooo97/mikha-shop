<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Catalogo\FuenteCatalogo;
use App\Entity\Pedido;
use App\Repository\PedidoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ResumenController extends AbstractController
{
    private const DIAS = 7;

    /** Lo que se ve al abrir el panel: ventas de hoy, la semana y lo urgente. */
    #[Route('/api/admin/resumen', methods: ['GET'])]
    public function __invoke(PedidoRepository $pedidos, FuenteCatalogo $fuente): JsonResponse
    {
        $hoy = new \DateTimeImmutable('today');
        $desde = $hoy->modify('-'.(self::DIAS - 1).' days');

        $dias = [];
        for ($d = $desde; $d <= $hoy; $d = $d->modify('+1 day')) {
            $dias[$d->format('Y-m-d')] = ['fecha' => $d->format('Y-m-d'), 'pos' => 0, 'web' => 0, 'ventas' => 0];
        }

        foreach ($pedidos->vendidos($desde, $hoy->modify('+1 day')) as $p) {
            $dia = $p->getCreadoEn()->format('Y-m-d');
            $dias[$dia][$p->getCanal()] += $p->getTotal();
            $dias[$dia]['ventas']++;
        }

        $deHoy = $dias[$hoy->format('Y-m-d')];
        $totalHoy = $deHoy['pos'] + $deHoy['web'];

        return $this->json([
            'hoy' => [
                'total' => $totalHoy,
                'pos' => $deHoy['pos'],
                'web' => $deHoy['web'],
                'ventas' => $deHoy['ventas'],
                'ticketPromedio' => $deHoy['ventas'] > 0 ? intdiv($totalHoy, $deHoy['ventas']) : 0,
            ],
            'semana' => array_values($dias),
            'pendientesWeb' => $pedidos->contarPorEstado(Pedido::CANAL_WEB, Pedido::ESTADO_PENDIENTE),
            'demo' => $fuente->esDemo(),
            'porResurtir' => array_map(
                static fn (array $p) => array_intersect_key($p, array_flip(['id', 'nombre', 'sku', 'stock', 'stockMinimo'])),
                $fuente->porResurtir(),
            ),
            'masVendidos' => $pedidos->masVendidos($hoy->modify('-29 days')),
        ]);
    }
}

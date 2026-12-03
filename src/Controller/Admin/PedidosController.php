<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Pedido;
use App\Repository\PedidoRepository;
use App\Service\DatosInvalidos;
use App\Service\Texto;
use App\Service\Ventas;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Ventas de los dos canales: seguimiento de pedidos web y cancelaciones. */
#[Route('/api/admin/pedidos')]
final class PedidosController extends AbstractController
{
    public function __construct(private readonly PedidoRepository $pedidos)
    {
    }

    #[Route('', methods: ['GET'])]
    public function lista(Request $request): JsonResponse
    {
        $lista = $this->pedidos->buscar(
            $request->query->getString('canal') ?: null,
            $request->query->getString('estado') ?: null,
            $request->query->getString('q') ?: null,
        );

        return $this->json(array_map(static fn (Pedido $p) => $p->aArray(interno: true), $lista));
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function ver(int $id): JsonResponse
    {
        return $this->json(($this->pedidos->find($id) ?? throw new NotFoundHttpException())->aArray(interno: true));
    }

    #[Route('/{id}/estado', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function cambiarEstado(int $id, Request $request, Ventas $ventas): JsonResponse
    {
        $pedido = $this->pedidos->find($id) ?? throw new NotFoundHttpException();
        $ventas->cambiarEstado($pedido, (string) ($request->toArray()['estado'] ?? ''));

        return $this->json($pedido->aArray(interno: true));
    }

    /**
     * Costo del envío acordado con el cliente (`{"envio": centavos}`): para una
     * localidad fuera de la lista o para corregir el de cualquier pedido.
     */
    #[Route('/{id}/envio', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function fijarEnvio(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $pedido = $this->pedidos->find($id) ?? throw new NotFoundHttpException();
        if (Pedido::CANAL_WEB !== $pedido->getCanal() || Pedido::ENTREGA_ENVIO !== $pedido->getEntrega()) {
            throw new DatosInvalidos('Este pedido no lleva envío.');
        }
        if ($pedido->estaCancelado() || Pedido::ESTADO_ENTREGADO === $pedido->getEstado()) {
            throw new DatosInvalidos('El envío de un pedido entregado o cancelado ya no se cambia.');
        }
        $envio = Texto::entero($request->toArray()['envio'] ?? null)
            ?? throw new DatosInvalidos('Revisa los datos marcados.', ['envio' => 'Escribe el costo del envío (0 = gratis).']);

        $pedido->fijarEnvio($envio);
        $em->flush();

        return $this->json($pedido->aArray(interno: true));
    }
}

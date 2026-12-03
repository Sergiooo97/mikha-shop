<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Usuario;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/** Acceso del personal al punto de venta y al panel. */
#[Route('/api/sesion')]
final class SesionController extends AbstractController
{
    #[Route('', name: 'api_sesion', methods: ['GET'])]
    public function actual(#[CurrentUser] ?Usuario $usuario): JsonResponse
    {
        return $this->json(['usuario' => $usuario?->aArray()]);
    }

    /** Sólo se llega aquí con el login correcto: json_login lo intercepta antes. */
    #[Route('/entrar', name: 'api_sesion_entrar', methods: ['POST'])]
    public function entrar(#[CurrentUser] ?Usuario $usuario, EntityManagerInterface $em): JsonResponse
    {
        if (null === $usuario) {
            return $this->json(['error' => 'Escribe tu correo y contraseña.'], 400);
        }

        $usuario->setUltimoAcceso(new \DateTimeImmutable());
        $em->flush();

        return $this->json(['usuario' => $usuario->aArray()]);
    }

    /** El firewall cierra la sesión en esta ruta; la respuesta la da `salir()`. */
    #[Route('/salir', name: 'api_sesion_salir', methods: ['POST'])]
    public function rutaSalir(): never
    {
        throw new \LogicException('El firewall atiende esta ruta.');
    }

    #[AsEventListener]
    public function salir(LogoutEvent $event): void
    {
        $event->setResponse(new JsonResponse(['usuario' => null]));
    }
}

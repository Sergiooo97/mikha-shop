<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Usuario;
use App\Repository\UsuarioRepository;
use App\Security\PoliticaContrasena;
use App\Service\DatosInvalidos;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Altas del personal: cajeros y administradores. */
#[Route('/api/admin/usuarios')]
final class UsuariosController extends AbstractController
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function lista(): JsonResponse
    {
        return $this->json(array_map(static fn (Usuario $u) => $u->aArray(), $this->usuarios->findBy([], ['nombre' => 'ASC'])));
    }

    #[Route('', methods: ['POST'])]
    public function crear(Request $request): JsonResponse
    {
        $d = $request->toArray();
        $email = mb_strtolower(trim((string) ($d['email'] ?? '')));
        if (!filter_var($email, \FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            throw new DatosInvalidos('Revisa los datos marcados.', ['email' => 'El correo no es válido.']);
        }
        if (null !== $this->usuarios->findOneBy(['email' => $email])) {
            throw new DatosInvalidos('Revisa los datos marcados.', ['email' => 'Ya hay un usuario con ese correo.']);
        }

        $usuario = (new Usuario())->setEmail($email);
        $this->aplicar($usuario, $d, true);
        $this->em->persist($usuario);
        $this->em->flush();

        return $this->json($usuario->aArray(), 201);
    }

    #[Route('/{id}', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function editar(int $id, Request $request, #[CurrentUser] Usuario $yo): JsonResponse
    {
        $usuario = $this->usuarios->find($id) ?? throw new NotFoundHttpException();
        $d = $request->toArray();

        // Que la tienda nunca se quede sin nadie que pueda entrar al panel.
        $seguiraAdmin = \in_array('ROLE_ADMIN', (array) ($d['roles'] ?? []), true) && (bool) ($d['activo'] ?? true);
        if ($usuario->esAdmin() && $usuario->isActivo() && !$seguiraAdmin) {
            if ($usuario->getId() === $yo->getId()) {
                throw new DatosInvalidos('No puedes quitarte el acceso de administrador a ti mismo.');
            }
            if ($this->usuarios->contarAdminsActivos() <= 1) {
                throw new DatosInvalidos('Debe quedar al menos un administrador activo.');
            }
        }

        $this->aplicar($usuario, $d, false);
        $this->em->flush();

        return $this->json($usuario->aArray());
    }

    private function aplicar(Usuario $usuario, array $d, bool $nuevo): void
    {
        $errores = [];
        $nombre = trim((string) ($d['nombre'] ?? ''));
        if ('' === $nombre || mb_strlen($nombre) > 120) {
            $errores['nombre'] = 'Escribe el nombre.';
        }
        $roles = array_values(array_intersect(array_keys(Usuario::ROLES), (array) ($d['roles'] ?? [])));
        if ([] === $roles) {
            $errores['roles'] = 'Elige al menos un rol.';
        }
        $contrasena = (string) ($d['password'] ?? '');
        if ($nuevo || '' !== $contrasena) {
            if (null !== $problema = PoliticaContrasena::problema($contrasena, $usuario->getEmail())) {
                $errores['password'] = $problema;
            }
        }
        if ([] !== $errores) {
            throw new DatosInvalidos('Revisa los datos marcados.', $errores);
        }

        $usuario->setNombre($nombre)->setRoles($roles)->setActivo((bool) ($d['activo'] ?? true));
        if ('' !== $contrasena) {
            $usuario->setPassword($this->hasher->hashPassword($usuario, $contrasena));
        }
    }
}

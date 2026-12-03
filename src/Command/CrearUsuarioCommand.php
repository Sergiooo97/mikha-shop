<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Usuario;
use App\Repository\UsuarioRepository;
use App\Security\PoliticaContrasena;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Alta de un usuario del personal, o cambio de contraseña si el correo ya
 * existe. El primer administrador se crea así; los demás, desde el panel.
 */
#[AsCommand(name: 'app:crear-usuario', description: 'Crea un usuario de la tienda o cambia su contraseña si ya existe')]
final class CrearUsuarioCommand extends Command
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Correo con el que entrará')
            ->addArgument('nombre', InputArgument::OPTIONAL, 'Nombre visible', '')
            ->addOption('cajero', null, InputOption::VALUE_NONE, 'Sólo punto de venta, sin acceso al panel');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim((string) $input->getArgument('email')));

        if (!filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('El correo no es válido.');

            return Command::INVALID;
        }

        // Se pide oculta para que no quede en el historial de la terminal.
        $contrasena = (string) $io->askHidden('Contraseña (mínimo '.PoliticaContrasena::MINIMO.' caracteres, letras y números)');

        if (null !== $problema = PoliticaContrasena::problema($contrasena, $email)) {
            $io->error($problema);

            return Command::INVALID;
        }

        if ($contrasena !== (string) $io->askHidden('Repite la contraseña')) {
            $io->error('Las contraseñas no coinciden.');

            return Command::INVALID;
        }

        $usuario = $this->usuarios->findOneBy(['email' => $email]);
        $nuevo = null === $usuario;
        $usuario ??= (new Usuario())->setEmail($email);

        $nombre = trim((string) $input->getArgument('nombre'));
        if ('' !== $nombre || $nuevo) {
            $usuario->setNombre('' !== $nombre ? $nombre : $email);
        }

        $usuario->setRoles($input->getOption('cajero') ? ['ROLE_CAJERO'] : ['ROLE_ADMIN']);
        $usuario->setPassword($this->hasher->hashPassword($usuario, $contrasena));
        $usuario->setActivo(true);

        $this->em->persist($usuario);
        $this->em->flush();

        $io->success(sprintf('%s %s (%s).', $nuevo ? 'Usuario creado:' : 'Usuario actualizado:', $email, $usuario->esAdmin() ? 'administrador' : 'cajero'));

        return Command::SUCCESS;
    }
}

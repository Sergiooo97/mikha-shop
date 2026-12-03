<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Categoria;
use App\Entity\Producto;
use App\Repository\ProductoRepository;
use App\Service\Texto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Catálogo de ejemplo para probar la tienda y la caja. Sólo corre con la
 * tienda vacía: nunca mezcla productos de prueba con los reales.
 *
 * Los SKU empiezan por DEMO-: se localizan y borran fácil desde el panel.
 */
#[AsCommand(name: 'app:datos-demo', description: 'Carga categorías y productos de ejemplo en una tienda vacía')]
final class DatosDemoCommand extends Command
{
    private const CATEGORIAS = [
        ['Regalos', 'coral'],
        ['Papelería', 'morado'],
        ['Accesorios', 'ciruela'],
        ['Hogar', 'crema'],
    ];

    /** [categoría, nombre, precio en pesos, precio anterior, stock, destacado, descripción] */
    private const PRODUCTOS = [
        [0, 'Taza Buenos Días', 189, null, 14, true, 'Taza de cerámica de 350 ml con frase pintada a mano. Apta para microondas.'],
        [0, 'Caja de regalo sorpresa', 459, 520, 6, true, 'Una caja con cinco detalles de la tienda, envuelta y lista para regalar.'],
        [0, 'Vela aromática Vainilla', 249, null, 9, false, 'Vela de cera de soya en frasco de vidrio, 40 horas de duración.'],
        [0, 'Tarjeta Gracias Totales', 45, null, 40, false, 'Tarjeta doblada con sobre kraft, interior en blanco.'],
        [1, 'Libreta Puntos Coral', 129, null, 25, true, 'Libreta A5 de 120 hojas punteadas, pasta dura color coral.'],
        [1, 'Set de plumas pastel', 99, 119, 30, false, 'Seis plumas de gel en tonos pastel, punta de 0.7 mm.'],
        [1, 'Stickers Mikha (paquete)', 59, null, 50, false, 'Doce stickers de vinil resistentes al agua.'],
        [1, 'Agenda semanal 2027', 289, null, 2, true, 'Agenda sin fechas fijas, una semana por vista, con stickers de regalo.'],
        [2, 'Tote bag Mikha', 199, null, 18, true, 'Bolsa de lona 100 % algodón con el logo bordado.'],
        [2, 'Llavero de corazón', 79, null, 22, false, 'Llavero acrílico con acabado brillante.'],
        [2, 'Pinzas para el cabello (par)', 89, null, 0, false, 'Par de pinzas tipo garra en morado y crema.'],
        [3, 'Cojín Nube', 349, 399, 5, false, 'Cojín de felpa en forma de nube, 40 × 30 cm.'],
        [3, 'Maceta sonriente', 159, null, 11, false, 'Maceta de cerámica de 10 cm con plato, ideal para suculentas.'],
        [3, 'Portavasos (set de 4)', 119, null, 3, false, 'Portavasos de corcho con estampado de la marca.'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductoRepository $productos,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->productos->count([]) > 0) {
            $io->warning('La tienda ya tiene productos: no se cargó nada.');

            return Command::SUCCESS;
        }

        $categorias = [];
        foreach (self::CATEGORIAS as $i => [$nombre, $color]) {
            $categorias[] = $c = (new Categoria())->setNombre($nombre)->setSlug(Texto::slug($nombre))->setColor($color)->setOrden($i);
            $this->em->persist($c);
        }

        foreach (self::PRODUCTOS as $i => [$cat, $nombre, $precio, $anterior, $stock, $destacado, $descripcion]) {
            $this->em->persist((new Producto())
                ->setNombre($nombre)
                ->setSlug(Texto::slug($nombre))
                ->setSku(sprintf('DEMO-%03d', $i + 1))
                ->setCodigoBarras(sprintf('7500000%06d', $i + 1))
                ->setDescripcion($descripcion)
                ->setPrecio($precio * 100)
                ->setPrecioAnterior(null !== $anterior ? $anterior * 100 : null)
                ->setStock($stock)
                ->setDestacado($destacado)
                ->setCategoria($categorias[$cat]));
        }

        $this->em->flush();
        $io->success(sprintf('%d categorías y %d productos de ejemplo (SKU DEMO-...).', \count(self::CATEGORIAS), \count(self::PRODUCTOS)));

        return Command::SUCCESS;
    }
}

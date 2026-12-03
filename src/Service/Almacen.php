<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Fotos de los productos.
 *
 * Viven fuera de public/ (por defecto en `almacen/productos/`): publicar un
 * build nuevo del frontend vacía public/, y las fotos deben sobrevivir.
 * Symfony las sirve en /api/imagenes/<nombre>.
 *
 * Cada foto se reduce a 1200 px y se guarda como WebP (o JPEG si el GD del
 * hosting no tiene WebP) con un nombre aleatorio: cambiar la foto cambia la
 * URL, así que el navegador puede cachearla para siempre.
 */
final class Almacen
{
    public const NOMBRE = '~^[a-f0-9]{20}\.(webp|jpg)$~';

    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_LADO = 1200;

    private readonly Filesystem $fs;

    public function __construct(
        #[Autowire('%env(resolve:ALMACEN_DIR)%')]
        private readonly string $carpeta,
    ) {
        $this->fs = new Filesystem();
    }

    public function ruta(string $nombre): ?string
    {
        if (1 !== preg_match(self::NOMBRE, $nombre)) {
            return null;
        }
        $ruta = $this->carpeta.'/productos/'.$nombre;

        return is_file($ruta) ? $ruta : null;
    }

    /** Guarda la foto y devuelve su nombre. Rechaza lo que no sea JPEG, PNG o WebP de verdad. */
    public function guardar(UploadedFile $archivo): string
    {
        if (!$archivo->isValid() || $archivo->getSize() > self::MAX_BYTES) {
            throw new DatosInvalidos('La foto no se pudo recibir o pesa más de 10 MB.');
        }

        $bytes = (string) file_get_contents($archivo->getPathname());
        $info = @getimagesizefromstring($bytes);
        if (false === $info || !\in_array($info[2], [\IMAGETYPE_JPEG, \IMAGETYPE_PNG, \IMAGETYPE_WEBP], true)) {
            throw new DatosInvalidos('La foto debe ser JPG, PNG o WebP.');
        }

        $origen = @imagecreatefromstring($bytes);
        if (false === $origen) {
            throw new DatosInvalidos('No se pudo leer la foto.');
        }

        [$ancho, $alto] = [imagesx($origen), imagesy($origen)];
        $escala = min(1, self::MAX_LADO / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        $webp = \function_exists('imagewebp');
        if ($webp) {
            imagealphablending($lienzo, false);
            imagesavealpha($lienzo, true);
        } else {
            // JPEG no tiene transparencia: fondo crema de la marca.
            imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 0xFF, 0xF5, 0xE9));
        }
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        $nombre = bin2hex(random_bytes(10)).($webp ? '.webp' : '.jpg');
        $this->fs->mkdir($this->carpeta.'/productos');
        $destino = $this->carpeta.'/productos/'.$nombre;
        $ok = $webp ? imagewebp($lienzo, $destino, 82) : imagejpeg($lienzo, $destino, 85);

        imagedestroy($origen);
        imagedestroy($lienzo);

        if (!$ok) {
            throw new DatosInvalidos('No se pudo guardar la foto.');
        }

        return $nombre;
    }

    public function borrar(?string $nombre): void
    {
        if (null !== $nombre && null !== $ruta = $this->ruta($nombre)) {
            $this->fs->remove($ruta);
        }
    }
}

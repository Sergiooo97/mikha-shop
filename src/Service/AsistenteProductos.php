<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Categoria;
use App\Repository\CategoriaRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Sugiere los datos de un producto a partir de sus fotos, con un modelo de
 * visión de Kimi (Moonshot AI). Sólo sugiere: quien registra revisa y guarda.
 *
 * Configuración (.env.local / .env.prod.local):
 *   KIMI_API_KEY   la clave; sin ella el asistente no aparece.
 *   KIMI_MODELO    kimi-k2.6 por omisión (el más barato con visión; se retira a
 *                  fines de dic. 2026). kimi-k3.1-pro reconoce mejor, cuesta más.
 *   KIMI_API_URL   https://api.moonshot.ai/v1 por omisión.
 *
 * Usa cURL de PHP (no hace falta otra dependencia en vendor/).
 */
final class AsistenteProductos
{
    public const MAX_FOTOS = 3;
    private const MAX_BYTES = 6 * 1024 * 1024;

    public function __construct(
        private readonly CategoriaRepository $categorias,
        #[Autowire('%env(KIMI_API_KEY)%')] private readonly string $clave,
        #[Autowire('%env(KIMI_MODELO)%')] private readonly string $modelo,
        #[Autowire('%env(KIMI_API_URL)%')] private readonly string $url,
    ) {
    }

    public function disponible(): bool
    {
        return '' !== trim($this->clave) && \function_exists('curl_init');
    }

    /**
     * @param list<UploadedFile> $fotos
     *
     * @return array{nombre: string, descripcion: string, color: ?string, material: ?string, categoriaId: ?int, categoria: ?string, categoriaNueva: ?string, etiquetas: list<string>, confianza: string}
     */
    public function sugerir(array $fotos, ?string $codigoBarras = null): array
    {
        if (!$this->disponible()) {
            throw new DatosInvalidos('El asistente no está configurado: falta KIMI_API_KEY en el servidor.');
        }
        $imagenes = $this->imagenes($fotos);
        $categorias = $this->categorias->ordenadas(soloActivas: true);
        $nombres = array_map(static fn (Categoria $c) => $c->getNombre(), $categorias);

        $respuesta = $this->llamar([
            'model' => $this->modelo,
            'messages' => [
                ['role' => 'system', 'content' => $this->instrucciones($nombres)],
                ['role' => 'user', 'content' => [
                    ...array_map(static fn (string $url) => ['type' => 'image_url', 'image_url' => ['url' => $url]], $imagenes),
                    ['type' => 'text', 'text' => null !== $codigoBarras && '' !== $codigoBarras
                        ? "Fotos de un producto. Su código de barras es {$codigoBarras}. Devuelve el JSON."
                        : 'Fotos de un producto. Devuelve el JSON.'],
                ]],
            ],
            'response_format' => ['type' => 'json_object'],
            'max_completion_tokens' => 4000,
            // Describir una foto no necesita razonar a fondo: más rápido y barato.
            // Los K3 siempre razonan (sólo se baja el esfuerzo); los K2 lo apagan.
            ...(str_starts_with($this->modelo, 'kimi-k2')
                ? ['thinking' => ['type' => 'disabled']]
                : ['reasoning_effort' => 'low']),
        ]);

        return $this->limpiar($respuesta, $categorias);
    }

    /** @param list<string> $categorias */
    private function instrucciones(array $categorias): string
    {
        $lista = [] === $categorias ? '(la tienda aún no tiene categorías)' : '- '.implode("\n- ", $categorias);

        return <<<TXT
            Eres quien da de alta productos en Mikha Store, una tienda de Cacalchén, Yucatán (México)
            que vende regalos, papelería, moda, accesorios y cositas para la casa, en mostrador y en línea.
            Recibes fotos de UN producto. Propón sus datos en español de México.

            Responde SÓLO un objeto JSON con exactamente estas claves:
            {
              "nombre": string,          // hasta 70 caracteres: qué es + lo que lo distingue (personaje, diseño, color). Ej.: "Taza de cerámica Stitch azul". Marca sólo si se lee claramente.
              "descripcion": string,     // 2 o 3 frases para la tienda en línea, cálidas y concretas. No inventes medidas, capacidad ni materiales que no se vean.
              "color": string|null,      // color principal, en minúsculas ("rosa", "negro con dorado")
              "material": string|null,   // sólo si se nota en la foto
              "categoria": string|null,  // EXACTAMENTE uno de los nombres de la lista de abajo, o null si ninguno encaja
              "categoriaNueva": string|null, // si "categoria" es null: nombre corto (1-3 palabras) de la categoría que propondrías; si no, null
              "etiquetas": string[],     // hasta 5 palabras clave para buscarlo
              "confianza": "alta"|"media"|"baja" // qué tan seguro estás de qué producto es
            }

            Categorías de la tienda:
            {$lista}

            Si la foto no muestra un producto reconocible, usa confianza "baja" y describe lo que se ve. No sugieras precio.
            TXT;
    }

    /**
     * Las fotos como data URL. Las de «Registrar con cámara» ya vienen en JPEG
     * de 1200 px como máximo.
     *
     * @param list<UploadedFile> $fotos
     *
     * @return list<string>
     */
    private function imagenes(array $fotos): array
    {
        $fotos = \array_slice(array_values(array_filter($fotos, static fn ($f) => $f instanceof UploadedFile && $f->isValid())), 0, self::MAX_FOTOS);
        if ([] === $fotos) {
            throw new DatosInvalidos('Toma al menos una foto para que el asistente la analice.');
        }

        $urls = [];
        foreach ($fotos as $foto) {
            if ($foto->getSize() > self::MAX_BYTES) {
                throw new DatosInvalidos('Una de las fotos es demasiado grande para analizarla.');
            }
            $bytes = (string) file_get_contents($foto->getPathname());
            $info = @getimagesizefromstring($bytes);
            if (false === $info || !\in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new DatosInvalidos('Las fotos deben ser JPG, PNG o WebP.');
            }
            $urls[] = 'data:'.$info['mime'].';base64,'.base64_encode($bytes);
        }

        return $urls;
    }

    /** @return array<string, mixed> el JSON que devolvió el modelo */
    private function llamar(array $cuerpo): array
    {
        $curl = curl_init(rtrim($this->url, '/').'/chat/completions');
        curl_setopt_array($curl, [
            \CURLOPT_POST => true,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer '.trim($this->clave)],
            \CURLOPT_POSTFIELDS => json_encode($cuerpo, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR),
            \CURLOPT_CONNECTTIMEOUT => 10,
            \CURLOPT_TIMEOUT => 90,
        ]);
        // El PHP de Windows no trae lista de autoridades (CA): ahí se usa la del
        // sistema. La verificación del certificado sigue activa; en el hosting
        // (Linux) no cambia nada.
        if (\PHP_OS_FAMILY === 'Windows' && '' === (string) \ini_get('curl.cainfo') && \defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($curl, \CURLOPT_SSL_OPTIONS, \CURLSSLOPT_NATIVE_CA);
        }
        $texto = curl_exec($curl);
        $estado = (int) curl_getinfo($curl, \CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if (false === $texto || 0 === $estado) {
            throw new DatosInvalidos('No se pudo conectar con el asistente'.('' !== $error ? " ({$error})" : '').'. Intenta de nuevo.');
        }
        $datos = json_decode((string) $texto, true);
        if ($estado >= 400) {
            throw new DatosInvalidos(match (true) {
                401 === $estado => 'La clave de Kimi (KIMI_API_KEY) no es válida.',
                402 === $estado, 429 === $estado => 'El asistente no respondió: límite de uso o saldo de Kimi agotado. Intenta más tarde.',
                default => 'El asistente respondió con un error ('.$estado.'): '.mb_substr((string) ($datos['error']['message'] ?? 'sin detalle'), 0, 160),
            });
        }

        $contenido = (string) ($datos['choices'][0]['message']['content'] ?? '');
        // Por si lo envuelve en ```json ... ```.
        $contenido = trim((string) preg_replace('~^```(?:json)?\s*|\s*```$~', '', trim($contenido)));
        $json = json_decode($contenido, true);
        if (!\is_array($json)) {
            throw new DatosInvalidos('El asistente no devolvió una respuesta clara. Intenta de nuevo.');
        }

        return $json;
    }

    /**
     * Sólo lo que sirve, recortado al tamaño de cada campo; la categoría se
     * busca entre las que existen (sin distinguir mayúsculas ni acentos).
     *
     * @param list<Categoria> $categorias
     */
    private function limpiar(array $r, array $categorias): array
    {
        $texto = static fn ($v, int $max): ?string => \is_string($v) && '' !== trim($v) ? mb_substr(trim($v), 0, $max) : null;

        $categoria = null;
        $pedida = $texto($r['categoria'] ?? null, 80);
        if (null !== $pedida) {
            foreach ($categorias as $c) {
                if (Texto::slug($c->getNombre()) === Texto::slug($pedida)) {
                    $categoria = $c;
                    break;
                }
            }
        }

        $etiquetas = array_values(array_filter(array_map(static fn ($e) => $texto($e, 30), \is_array($r['etiquetas'] ?? null) ? $r['etiquetas'] : [])));

        return [
            'nombre' => $texto($r['nombre'] ?? null, 160) ?? '',
            'descripcion' => $texto($r['descripcion'] ?? null, 1500) ?? '',
            'color' => $texto($r['color'] ?? null, 40),
            'material' => $texto($r['material'] ?? null, 40),
            'categoriaId' => $categoria?->getId(),
            'categoria' => $categoria?->getNombre(),
            // «muebles» → «Muebles», como las que se capturan en el panel.
            'categoriaNueva' => null === $categoria && null !== ($nueva = $texto($r['categoriaNueva'] ?? null, 40))
                ? mb_strtoupper(mb_substr($nueva, 0, 1)).mb_substr($nueva, 1)
                : null,
            'etiquetas' => \array_slice($etiquetas, 0, 5),
            'confianza' => \in_array($r['confianza'] ?? null, ['alta', 'media', 'baja'], true) ? $r['confianza'] : 'media',
        ];
    }
}

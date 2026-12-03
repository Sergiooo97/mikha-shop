<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PedidoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Una venta, venga del punto de venta (canal `pos`) o de la tienda en línea
 * (canal `web`). Compartir la tabla deja el corte, los reportes y el
 * inventario en un solo lugar.
 *
 * Los artículos guardan nombre y precio del momento de la venta: cambiar o
 * borrar el producto después no altera los tickets viejos.
 */
#[ORM\Entity(repositoryClass: PedidoRepository::class)]
#[ORM\Table(name: 'tienda_pedido')]
#[ORM\UniqueConstraint(name: 'uniq_tienda_pedido_folio', columns: ['folio'])]
#[ORM\Index(name: 'idx_tienda_pedido_creado', columns: ['creado_en'])]
#[ORM\Index(name: 'idx_tienda_pedido_canal_estado', columns: ['canal', 'estado'])]
#[ORM\HasLifecycleCallbacks]
class Pedido
{
    public const CANAL_POS = 'pos';
    public const CANAL_WEB = 'web';

    /** Venta de mostrador: se cobra y se entrega en el acto. */
    public const ESTADO_COMPLETADO = 'completado';
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_CONFIRMADO = 'confirmado';
    public const ESTADO_ENVIADO = 'enviado';
    public const ESTADO_ENTREGADO = 'entregado';
    public const ESTADO_CANCELADO = 'cancelado';

    /** Recorrido de un pedido web; cancelar se puede en cualquier punto antes de entregar. */
    public const ESTADOS_WEB = [self::ESTADO_PENDIENTE, self::ESTADO_CONFIRMADO, self::ESTADO_ENVIADO, self::ESTADO_ENTREGADO, self::ESTADO_CANCELADO];

    public const METODOS_PAGO = ['efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'transferencia' => 'Transferencia'];

    public const ENTREGA_ENVIO = 'envio';
    public const ENTREGA_RECOGER = 'recoger';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** V-000123 (mostrador) o W-000045 (en línea). Se asigna al guardar. */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $folio = null;

    #[ORM\Column(length: 10)]
    private string $canal;

    #[ORM\Column(length: 20)]
    private string $estado;

    #[ORM\Column(length: 120)]
    private string $clienteNombre = '';

    #[ORM\Column(length: 30)]
    private string $clienteTelefono = '';

    #[ORM\Column(length: 180)]
    private string $clienteEmail = '';

    #[ORM\Column(length: 10)]
    private string $entrega = self::ENTREGA_RECOGER;

    #[ORM\Column(type: 'text')]
    private string $direccion = '';

    /** Localidad del envío, como se llamaba al pedir. Vacía si recoge en tienda. */
    #[ORM\Column(length: 80, options: ['default' => ''])]
    private string $localidad = '';

    /**
     * El cliente pidió envío a una localidad fuera de la lista: el costo se
     * acuerda con él y se fija desde el panel (mientras, el envío va en 0).
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $envioPorConfirmar = false;

    #[ORM\Column(type: 'text')]
    private string $notas = '';

    #[ORM\Column(length: 20)]
    private string $metodoPago = 'efectivo';

    #[ORM\Column]
    private int $subtotal = 0;

    #[ORM\Column]
    private int $descuento = 0;

    #[ORM\Column]
    private int $envio = 0;

    #[ORM\Column]
    private int $total = 0;

    /** Efectivo que entregó el cliente en caja; null fuera de efectivo. */
    #[ORM\Column(nullable: true)]
    private ?int $pagoRecibido = null;

    #[ORM\Column(nullable: true)]
    private ?int $cambio = null;

    /** Quien cobró en el punto de venta. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Usuario $usuario = null;

    /** @var Collection<int, PedidoArticulo> */
    #[ORM\OneToMany(targetEntity: PedidoArticulo::class, mappedBy: 'pedido', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $articulos;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct(string $canal)
    {
        $this->canal = $canal;
        $this->estado = self::CANAL_POS === $canal ? self::ESTADO_COMPLETADO : self::ESTADO_PENDIENTE;
        $this->articulos = new ArrayCollection();
        $this->creadoEn = $this->actualizadoEn = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function marcarActualizado(): void
    {
        $this->actualizadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFolio(): ?string
    {
        return $this->folio;
    }

    public function asignarFolio(): void
    {
        $this->folio = (self::CANAL_POS === $this->canal ? 'V-' : 'W-').str_pad((string) $this->id, 6, '0', \STR_PAD_LEFT);
    }

    /** Pedido simulado del modo demostración: nunca se guarda, el folio lo dice. */
    public function asignarFolioDemo(): void
    {
        $this->folio = (self::CANAL_POS === $this->canal ? 'V-' : 'W-').'DEMO-'.strtoupper(bin2hex(random_bytes(3)));
    }

    public function getCanal(): string
    {
        return $this->canal;
    }

    public function getEstado(): string
    {
        return $this->estado;
    }

    public function setEstado(string $estado): static
    {
        $this->estado = $estado;

        return $this;
    }

    public function estaCancelado(): bool
    {
        return self::ESTADO_CANCELADO === $this->estado;
    }

    public function getClienteNombre(): string
    {
        return $this->clienteNombre;
    }

    public function setClienteNombre(string $clienteNombre): static
    {
        $this->clienteNombre = trim($clienteNombre);

        return $this;
    }

    public function getClienteTelefono(): string
    {
        return $this->clienteTelefono;
    }

    public function setClienteTelefono(string $clienteTelefono): static
    {
        $this->clienteTelefono = trim($clienteTelefono);

        return $this;
    }

    public function getClienteEmail(): string
    {
        return $this->clienteEmail;
    }

    public function setClienteEmail(string $clienteEmail): static
    {
        $this->clienteEmail = mb_strtolower(trim($clienteEmail));

        return $this;
    }

    public function getEntrega(): string
    {
        return $this->entrega;
    }

    public function setEntrega(string $entrega): static
    {
        $this->entrega = self::ENTREGA_ENVIO === $entrega ? self::ENTREGA_ENVIO : self::ENTREGA_RECOGER;

        return $this;
    }

    public function getDireccion(): string
    {
        return $this->direccion;
    }

    public function setDireccion(string $direccion): static
    {
        $this->direccion = trim($direccion);

        return $this;
    }

    public function getLocalidad(): string
    {
        return $this->localidad;
    }

    public function setLocalidad(string $localidad): static
    {
        $this->localidad = mb_substr(trim($localidad), 0, 80);

        return $this;
    }

    public function isEnvioPorConfirmar(): bool
    {
        return $this->envioPorConfirmar;
    }

    public function setEnvioPorConfirmar(bool $porConfirmar): static
    {
        $this->envioPorConfirmar = $porConfirmar;

        return $this;
    }

    /** Fija (o corrige) el costo del envío ya acordado y rehace el total. */
    public function fijarEnvio(int $envio): void
    {
        $this->envioPorConfirmar = false;
        $this->calcularTotales($this->descuento, $envio);
    }

    public function getNotas(): string
    {
        return $this->notas;
    }

    public function setNotas(string $notas): static
    {
        $this->notas = trim($notas);

        return $this;
    }

    public function getMetodoPago(): string
    {
        return $this->metodoPago;
    }

    public function setMetodoPago(string $metodoPago): static
    {
        $this->metodoPago = $metodoPago;

        return $this;
    }

    public function getSubtotal(): int
    {
        return $this->subtotal;
    }

    public function getDescuento(): int
    {
        return $this->descuento;
    }

    public function getEnvio(): int
    {
        return $this->envio;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * Fija los importes a partir de los artículos. El descuento nunca deja el
     * total en negativo.
     */
    public function calcularTotales(int $descuento = 0, int $envio = 0): void
    {
        $this->subtotal = 0;
        foreach ($this->articulos as $articulo) {
            $this->subtotal += $articulo->getImporte();
        }

        $this->descuento = min(max(0, $descuento), $this->subtotal);
        $this->envio = max(0, $envio);
        $this->total = $this->subtotal - $this->descuento + $this->envio;
    }

    public function getPagoRecibido(): ?int
    {
        return $this->pagoRecibido;
    }

    public function getCambio(): ?int
    {
        return $this->cambio;
    }

    public function registrarPago(?int $recibido): void
    {
        $this->pagoRecibido = $recibido;
        $this->cambio = null !== $recibido ? $recibido - $this->total : null;
    }

    public function getUsuario(): ?Usuario
    {
        return $this->usuario;
    }

    public function setUsuario(?Usuario $usuario): static
    {
        $this->usuario = $usuario;

        return $this;
    }

    /** @return Collection<int, PedidoArticulo> */
    public function getArticulos(): Collection
    {
        return $this->articulos;
    }

    public function agregarArticulo(PedidoArticulo $articulo): static
    {
        $this->articulos->add($articulo);
        $articulo->setPedido($this);

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    /** `$interno`: con datos sólo para el personal (dónde está cada artículo). */
    public function aArray(bool $interno = false): array
    {
        return [
            'id' => $this->id,
            'folio' => $this->folio,
            'canal' => $this->canal,
            'estado' => $this->estado,
            'cliente' => [
                'nombre' => $this->clienteNombre,
                'telefono' => $this->clienteTelefono,
                'email' => $this->clienteEmail,
            ],
            'entrega' => $this->entrega,
            'direccion' => $this->direccion,
            'localidad' => $this->localidad,
            'envioPorConfirmar' => $this->envioPorConfirmar,
            'notas' => $this->notas,
            'metodoPago' => $this->metodoPago,
            'subtotal' => $this->subtotal,
            'descuento' => $this->descuento,
            'envio' => $this->envio,
            'total' => $this->total,
            'pagoRecibido' => $this->pagoRecibido,
            'cambio' => $this->cambio,
            'cajero' => $this->usuario?->getNombre(),
            'articulos' => array_map(static fn (PedidoArticulo $a) => $a->aArray($interno), $this->articulos->toArray()),
            'creadoEn' => $this->creadoEn->format(\DATE_ATOM),
            'actualizadoEn' => $this->actualizadoEn->format(\DATE_ATOM),
        ];
    }
}

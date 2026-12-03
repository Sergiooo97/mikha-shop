<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * Las ventas se guardan con la hora de PHP y el corte de caja agrupa por
     * día: si la zona dependiera del php.ini del hosting (a menudo UTC), las
     * ventas de la noche caerían en el día siguiente.
     */
    public function boot(): void
    {
        date_default_timezone_set($_SERVER['APP_TIMEZONE'] ?? $_ENV['APP_TIMEZONE'] ?? 'America/Mexico_City');

        parent::boot();
    }
}

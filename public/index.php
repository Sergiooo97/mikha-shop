<?php

use App\Kernel;

// El proyecto está un nivel arriba (el dominio apunta a public/) o, en un
// dominio principal cuya raíz es public_html, en la carpeta hermana
// mikhastore/ (ver DESPLIEGUE.md). Así no queda nada del proyecto dentro de
// la raíz web.
$proyecto = is_file(dirname(__DIR__).'/vendor/autoload_runtime.php') ? dirname(__DIR__) : dirname(__DIR__).'/mikhastore';

require_once $proyecto.'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};

<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Cifrado TLS de la conexión a MySQL, sólo si `MYSQL_SSL_CA` está definida.
 *
 * Hace falta cuando la base es remota (mikha.shop:3306 desde tu equipo): sin
 * TLS, la contraseña de la base, los hashes de los usuarios y los datos del
 * padrón viajan en claro por internet. En el hosting la conexión es local
 * (`localhost`) y no se define, porque nunca sale del servidor.
 *
 * Es configuración de PHP y no YAML porque la opción tiene que desaparecer
 * del todo cuando no se usa; con un valor vacío PDO intentaría TLS igual.
 */
return static function (ContainerConfigurator $container): void {
    $ca = $_SERVER['MYSQL_SSL_CA'] ?? $_ENV['MYSQL_SSL_CA'] ?? '';

    if ('' === $ca) {
        return;
    }

    $verificar = filter_var($_SERVER['MYSQL_SSL_VERIFICAR'] ?? $_ENV['MYSQL_SSL_VERIFICAR'] ?? true, \FILTER_VALIDATE_BOOL);

    $container->extension('doctrine', [
        'dbal' => [
            'options' => [
                PDO::MYSQL_ATTR_SSL_CA => $ca,
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => $verificar,
            ],
        ],
    ]);
};

<?php

$configCache = dirname(__DIR__).'/bootstrap/cache/config.php';

if (is_file($configCache) && ! unlink($configCache)) {
    throw new RuntimeException('No se pudo eliminar la configuración cacheada antes de ejecutar las pruebas.');
}

require dirname(__DIR__).'/vendor/autoload.php';

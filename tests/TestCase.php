<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $configCache = dirname(__DIR__).'/bootstrap/cache/config.php';

        if (is_file($configCache) && ! unlink($configCache)) {
            throw new RuntimeException('No se pudo eliminar la configuración cacheada antes de ejecutar las pruebas.');
        }

        /** @var Application $app */
        $app = parent::createApplication();
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                'Pruebas bloqueadas: la conexión debe ser SQLite en memoria para proteger las bases locales.'
            );
        }

        return $app;
    }
}

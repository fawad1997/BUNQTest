<?php

declare(strict_types=1);

namespace App\Application;

use DI\ContainerBuilder;
use Slim\App;
use Slim\Factory\AppFactory;

/**
 * Build and configure the Slim application.
 */
final class AppBootstrap
{
    public static function create(): App
    {
        $containerBuilder = new ContainerBuilder();
        Dependencies::register($containerBuilder);
        $container = $containerBuilder->build();

        AppFactory::setContainer($container);
        $app = AppFactory::create();

        Routes::register($app);
        Middleware::register($app);

        return $app;
    }
}

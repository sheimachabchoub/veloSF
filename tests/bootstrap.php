<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

/*
 * Base de test (velosf_test) reconstruite à chaque lancement de PHPUnit :
 * suppression, création, migrations puis fixtures. Chaque test tourne ensuite
 * dans une transaction annulée à la fin (DAMADoctrineTestBundle).
 * Pour gagner du temps : VELOSF_TEST_SANS_RESET=1 php bin/phpunit
 */
if (!getenv('VELOSF_TEST_SANS_RESET')) {
    $console = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console');
    foreach ([
        'doctrine:database:drop --force --if-exists',
        'doctrine:database:create',
        'doctrine:migrations:migrate --no-interaction',
        'doctrine:fixtures:load --no-interaction',
    ] as $commande) {
        exec($console.' '.$commande.' --env=test --quiet 2>&1', $sortie, $code);
        if (0 !== $code) {
            fwrite(STDERR, "Préparation de la base de test impossible ($commande) :\n".implode("\n", $sortie)."\n");
            exit(1);
        }
    }
}

<?php
/**
 * Configuration applicative par defaut.
 *
 * Les valeurs sensibles (identifiants MySQL) ne doivent JAMAIS etre stockees
 * ici : elles proviennent du fichier ".env" ou des variables d'environnement.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

return [
    'app' => [
        'name'    => 'TT Smart Choice',
        'env'     => 'production',
        'debug'   => false,
        'timezone'=> 'Africa/Tunis',
        'locale'  => 'fr_TN',
    ],

    'database' => [
        'host'      => '127.0.0.1',
        'port'      => 3306,
        'name'      => 'ttsmartchoice',
        'user'      => '',
        'pass'      => '',
        'charset'   => 'utf8mb4',
        'auto_init' => false,
        'timeout'   => 2,
    ],

    'security' => [
        'csrf_token_ttl'        => 7200,
        'contact_rate_limit'    => 5,
        'contact_rate_window'   => 3600,
        'form_min_fill_seconds' => 2,
    ],

    'storage' => [
        'dir' => 'storage',
    ],
];

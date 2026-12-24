<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Les tests ne dépendent pas des variables d'environnement du conteneur : la configuration est fixée ici.
     * Sans cela, l'application pouvait tourner en « production » (migrate:fresh refusé) avec des sessions en base.
     */
    public function createApplication()
    {
        $app = parent::createApplication();
        $app['env'] = 'testing';
        $app['config']->set([
            'app.env' => 'testing',
            'app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
            'app.locale' => 'fr',
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'lexcabinet_test', // base dédiée : jamais la base réelle
            'session.driver' => 'array',
            'cache.default' => 'array',
            'mail.default' => 'array',
            'queue.default' => 'sync',
            'logging.default' => 'null',
        ]);
        return $app;
    }
}

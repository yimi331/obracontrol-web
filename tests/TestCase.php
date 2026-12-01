<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Freno de seguridad: las pruebas crean y borran datos. Si por error apuntan
        // a la base real (sin "_test" al final), se detienen antes de tocar nada.
        $base = DB::connection()->getDatabaseName();
        if (! str_ends_with($base, '_test')) {
            $this->fail("Las pruebas solo corren en la base de pruebas (*_test), no en '{$base}'. "
                . 'Revise DB_DATABASE en phpunit.xml y cree la base con database/crear_base_pruebas.ps1.');
        }
    }
}

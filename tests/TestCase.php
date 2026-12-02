<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function verificarBaseAislada(): void
    {
        $conexion = DB::connection();
        $this->assertContains(
            [$conexion->getDriverName(), $conexion->getDatabaseName()],
            [['sqlite', ':memory:'], ['pgsql', 'aseis_rbac_testing']],
            'La suite requiere una base de pruebas aislada.'
        );
        $this->assertTrue(app()->environment('testing'));
        if ($conexion->getDriverName() === 'pgsql') {
            $this->assertSame('aseis_rbac_testing', $conexion->scalar('SELECT current_database()'));
        } else {
            $this->assertSame('', $conexion->selectOne('PRAGMA database_list')->file);
        }
    }

    protected function prepararBaseAislada(): void
    {
        $this->verificarBaseAislada();
        $conexion = DB::connection();
        $this->artisan('migrate')->assertSuccessful();
        $conexion->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => $conexion->rollBack());
    }
}

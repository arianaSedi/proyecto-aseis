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
            [['sqlite', ':memory:'], ['mysql', 'aseis_rbac_testing']],
            'La suite requiere una base de pruebas aislada.'
        );
        $this->assertTrue(app()->environment('testing'));
        if ($conexion->getDriverName() === 'mysql') {
            $this->assertSame('aseis_rbac_testing', $conexion->scalar('SELECT DATABASE()'));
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

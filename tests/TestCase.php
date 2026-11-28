<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function prepararBaseAislada(): void
    {
        $conexion = DB::connection();
        $this->assertContains(
            [$conexion->getDriverName(), $conexion->getDatabaseName()],
            [['sqlite', ':memory:'], ['mysql', 'aseis_rbac_testing']],
            'La suite requiere una base de pruebas aislada.'
        );
        $this->artisan('migrate')->assertSuccessful();
        $conexion->beginTransaction();
        $this->beforeApplicationDestroyed(fn () => $conexion->rollBack());
    }
}

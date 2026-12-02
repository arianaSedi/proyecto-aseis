<?php

namespace Tests\Unit;

use App\Services\Depreciacion;
use App\Services\FlujosAnuales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Verificación cruzada: los resultados del sistema deben coincidir con la
 * memoria de cálculo manual hecha con factores de tabla.
 *
 * Datos reales de ASEIS (BloqueASeeder): TMAR 10 %, n = 5 años,
 * salvamento = 10 % de la inversión, ingreso anual I = $330.
 * Factores al 10 % y 5 años: (P/A) = 3.7908, (P/F) = 0.6209.
 *
 *   VPN  = -P + (I - C)(P/A) + S(P/F)
 *   CAUE = -VPN / (P/A)                (negativo = beneficio anual)
 *   B/C  = I(P/A) / [P + C(P/A) - S(P/F)]
 */
class MemoriaCalculoTest extends TestCase
{
    public static function cotizaciones(): array
    {
        //         P (inversión), C (costo anual), VPN manual, CAUE manual, TIR manual, B/C manual
        return [
            'A1 Soluciones Centroamérica' => [450.00, 30, 715.18, -188.66, 0.6108, 2.3348],
            'A2 ACOSA' => [395.00, 30, 766.76, -202.27, 0.7128, 2.5836],
            'B1 Soluciones Centroamérica' => [1119.00, 90, -139.73, 36.86, 0.0524, 0.8995],
            'B2 Varios proveedores' => [1472.22, 90, -471.02, 124.25, -0.0269, 0.7265],
        ];
    }

    #[DataProvider('cotizaciones')]
    public function test_indicadores_coinciden_con_la_memoria_manual(
        float $p, float $c, float $vpn, float $caue, float $tir, float $bc
    ): void {
        $r = FlujosAnuales::evaluar($p, 5, $p * 0.10, 330, $c, 0.10);

        $this->assertEqualsWithDelta($vpn, $r['vpn'], 0.01, 'VPN');
        $this->assertEqualsWithDelta($caue, $r['caue'], 0.01, 'CAUE');
        $this->assertEqualsWithDelta($tir, $r['tir'], 0.0001, 'TIR');
        $this->assertEqualsWithDelta($bc, $r['bc'], 0.0001, 'B/C');
    }

    public function test_la_tir_hace_cero_el_vpn(): void
    {
        $r = FlujosAnuales::evaluar(395, 5, 39.5, 330, 30, 0.10);

        // Por definición, a la tasa de la TIR el VPN vale cero.
        $this->assertEqualsWithDelta(0.0, FlujosAnuales::vpn($r['flujos'], $r['tir']), 0.0001);
    }

    public function test_depreciacion_por_dos_metodos_cotizacion_a2(): void
    {
        // A2: P = $395, S = $39.50, n = 5, base depreciable = $355.50
        $lineaRecta = Depreciacion::tabla('linea_recta', 395, 39.5, 5);
        $sumaDigitos = Depreciacion::tabla('suma_digitos', 395, 39.5, 5);

        // Línea recta: 355.50 / 5 = 71.10 cada año.
        $this->assertEqualsWithDelta(71.10, $lineaRecta[0]['depreciacion'], 0.001);
        $this->assertEqualsWithDelta(71.10, $lineaRecta[4]['depreciacion'], 0.001);

        // Suma de dígitos: SDA = 15. Año 1 = 5/15 × 355.50 = 118.50; año 5 = 1/15 × 355.50 = 23.70.
        $this->assertSame('5/15', $sumaDigitos[0]['fraccion']);
        $this->assertEqualsWithDelta(118.50, $sumaDigitos[0]['depreciacion'], 0.001);
        $this->assertEqualsWithDelta(23.70, $sumaDigitos[4]['depreciacion'], 0.001);

        // Con los dos métodos, el valor en libros final es igual al salvamento.
        $this->assertEqualsWithDelta(39.5, $lineaRecta[4]['valor_libros'], 0.001);
        $this->assertEqualsWithDelta(39.5, $sumaDigitos[4]['valor_libros'], 0.001);
    }
}
<?php

namespace Tests\Unit;

use App\Services\Operacao\Aderencia;
use App\Services\Quilometragem\RegrasKm;
use PHPUnit\Framework\TestCase;

/** Testes sem banco: `php artisan test --filter=OperacaoRegrasTest`. */
class OperacaoRegrasTest extends TestCase
{
    public function test_interpreta_km_digitado(): void
    {
        $this->assertSame(456198, RegrasKm::interpretar('456.198'));
        $this->assertSame(456198, RegrasKm::interpretar('456198'));
        $this->assertSame(456198, RegrasKm::interpretar(' 456 198 km '));
        $this->assertSame(103745, RegrasKm::interpretar('103.745'));
        $this->assertNull(RegrasKm::interpretar('oi'));
        $this->assertNull(RegrasKm::interpretar('RRF0F70'));
        $this->assertNull(RegrasKm::interpretar('45.61'));
        $this->assertNull(RegrasKm::interpretar('0'));
    }

    public function test_km_inicial_nao_pode_voltar(): void
    {
        $this->assertNotNull(RegrasKm::validarInicial(456100, 456198)['erro']);
        $this->assertNull(RegrasKm::validarInicial(456198, 456198)['erro']);
        $this->assertSame([], RegrasKm::validarInicial(456200, 456198)['alertas']);
        $this->assertCount(1, RegrasKm::validarInicial(456300, 456198)['alertas']); // salto > 30 km
        $this->assertNull(RegrasKm::validarInicial(1, null)['erro']);              // veículo sem histórico
    }

    public function test_km_final(): void
    {
        $this->assertNull(RegrasKm::validarFinal(456238, 456198)['erro']);
        $this->assertNotNull(RegrasKm::validarFinal(456100, 456198)['erro']);
        $this->assertNotNull(RegrasKm::validarFinal(466198, 456198)['erro']); // 10.000 km numa partida
    }

    public function test_aderencia(): void
    {
        $this->assertSame(100.0, Aderencia::percentual(7, 7));
        $this->assertSame(80.0, Aderencia::percentual(4, 5));
        $this->assertNull(Aderencia::percentual(0, 0)); // ESPECIAL: era #DIV/0! na planilha
        $this->assertSame('—', Aderencia::formatar(null));
        $this->assertSame('96,6%', Aderencia::formatar(Aderencia::percentual(28, 29)));

        $total = Aderencia::total([
            ['programadas' => 7, 'realizadas' => 7],
            ['programadas' => 5, 'realizadas' => 4],
            ['programadas' => 0, 'realizadas' => 0],
        ]);
        $this->assertSame(['programadas' => 12, 'realizadas' => 11, 'percentual' => 91.7], $total);
    }
}

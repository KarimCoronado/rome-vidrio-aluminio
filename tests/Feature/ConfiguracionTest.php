<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    public function test_la_zona_horaria_es_la_del_negocio(): void
    {
        $this->assertSame('America/Mexico_City', config('app.timezone'));
        $this->assertSame('America/Mexico_City', now()->getTimezone()->getName());
    }

    public function test_los_avisos_de_las_cotizaciones_vienen_de_la_configuracion_del_negocio(): void
    {
        $this->assertStringContainsString('IVA', config('negocio.cotizacion.aviso_precios'));
        $this->assertStringContainsString('WhatsApp', config('negocio.cotizacion.aviso_whatsapp'));
    }
}

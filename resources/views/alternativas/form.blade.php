@extends('layouts.sistema')

@section('titulo', $alternativa ? 'Editar alternativa ' . $alternativa->codigo : 'Nueva alternativa')

@section('contenido')
    @if (request()->routeIs('maqueta.*'))
        <x-tarjeta titulo="Formulario de muestra">
            <p>Los datos del Bloque A son de referencia. Los cambios se realizan en el módulo de alternativas.</p>
            <x-boton :href="\App\Support\NavegacionEconomica::volverAAlternativas()" variante="secundario" class="mt-4">Volver</x-boton>
        </x-tarjeta>
    @else
        <form method="POST"
              action="{{ $alternativa ? route('alternativas.update', $alternativa->id) : route('alternativas.store') }}"
              class="max-w-3xl">
            @csrf
            @if ($alternativa)
                @method('PUT')
            @endif

            <x-tarjeta titulo="Datos de la alternativa" subtitulo="El costo inicial se registra después, en las cotizaciones.">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-campo nombre="codigo" required maxlength="20" etiqueta="Código" :valor="$alternativa->codigo ?? null" ayuda="Ejemplo: A o B" />
                    <x-campo nombre="nombre" required maxlength="255" etiqueta="Nombre" :valor="$alternativa->nombre ?? null" />
                    <x-campo nombre="descripcion" etiqueta="Descripción" tipo="textarea" :valor="$alternativa->descripcion ?? null" class="sm:col-span-2" />
                </div>
            </x-tarjeta>

            <x-tarjeta titulo="Supuestos para la evaluación" subtitulo="Cada dato debe tener su fuente o marcarse como estimación." class="mt-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-campo nombre="vida_util" etiqueta="Vida útil (años)" tipo="number" paso="1" required min="1" max="100"
                             :valor="$alternativa->vida_util ?? 5" :ayuda="$alternativa ? null : 'Supuesto inicial de 5 años. Confirma la vida útil del equipo.'" />
                    <x-campo nombre="porcentaje_salvamento" etiqueta="Valor de salvamento (% de la inversión)" tipo="number" paso="0.0001" required max="100"
                             :valor="$alternativa->porcentaje_salvamento ?? 10" :ayuda="$alternativa ? null : 'Supuesto inicial del 10 %. Confirma el salvamento estimado.'" />
                    <x-campo nombre="costos_anuales" etiqueta="Costo fijo anual ($)" tipo="number" paso="0.01" required max="999999999999.99"
                             :valor="$alternativa->costos_anuales ?? null" />
                    <x-campo nombre="ingresos_anuales" etiqueta="Ahorro o ingreso anual ($)" tipo="number" paso="0.01" required max="999999999999.99"
                             :valor="$alternativa->ingresos_anuales ?? null" />
                </div>
                    <x-campo nombre="fuente_supuestos" etiqueta="Fuente de los supuestos" tipo="textarea" class="sm:col-span-2"
                        :valor="$alternativa->fuente_supuestos ?? null"
                        ayuda="De dónde salen la vida útil, el salvamento, los costos y los ingresos. Ejemplo: entrevista con el tesorero de ASEIS, 23/11/2026 (Anexo 4)." />
            </x-tarjeta>

            <div class="mt-6 flex gap-3">
                <x-boton>Guardar</x-boton>
                <x-boton :href="\App\Support\NavegacionEconomica::volverAAlternativas()" variante="secundario">Cancelar</x-boton>
            </div>
        </form>
    @endif
@endsection
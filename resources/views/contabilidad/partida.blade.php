<fieldset data-partida class="grid min-w-0 items-end gap-3 rounded-xl border border-fondo-300 p-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
    <legend class="sr-only">Partida contable</legend>
    <label class="min-w-0 text-sm text-slate-600">Cuenta
        <select name="partidas[{{ $indice }}][cuenta_id]" data-campo class="mt-1 block w-full rounded-lg border border-fondo-300 p-2" required>
            <option value="">Selecciona una cuenta</option>
            @foreach ($cuentas as $cuenta)
                <option value="{{ $cuenta->id }}" @selected((string) ($partida['cuenta_id'] ?? '') === (string) $cuenta->id)>{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm text-slate-600">Lado
        <select name="partidas[{{ $indice }}][lado]" data-campo data-lado class="mt-1 block w-full rounded-lg border border-fondo-300 p-2" required>
            <option value="D" @selected(($partida['lado'] ?? 'D') === 'D')>Debe</option>
            <option value="H" @selected(($partida['lado'] ?? 'D') === 'H')>Haber</option>
        </select>
    </label>
    <label class="text-sm text-slate-600">Importe ($)
        <input name="partidas[{{ $indice }}][importe]" value="{{ is_scalar($partida['importe'] ?? null) ? $partida['importe'] : '' }}"
               data-campo data-importe type="text" inputmode="decimal" maxlength="12" pattern="[0-9]{1,9}([.][0-9]{1,2})?"
               class="mt-1 block w-full rounded-lg border border-fondo-300 p-2" required>
    </label>
    <button type="button" data-quitar class="rounded-lg px-3 py-2 text-sm text-petroleo-700 hover:bg-fondo-100">Quitar</button>
</fieldset>

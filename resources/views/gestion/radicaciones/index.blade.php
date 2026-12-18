@extends('layouts.app')

@section('title', 'Gestión de radicaciones')

@section('content')
    @php
        $formatoCop = function ($valor) {
            if ($valor === null) return 'Por definir';
            return '$ ' . number_format((float) $valor, 0, ',', '.');
        };
    @endphp

    <div class="page-header">
        <h1>Gestión de radicaciones</h1>
    </div>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    <div class="gestion-stats" aria-label="Resumen de radicaciones">
        <div class="gestion-stat"><span>Total</span><strong>{{ $contadores['total'] }}</strong></div>
        <div class="gestion-stat"><span>Sin asignar</span><strong>{{ $contadores['sin_asignar'] }}</strong></div>
        <div class="gestion-stat"><span>En proceso</span><strong>{{ $contadores['en_proceso'] }}</strong></div>
        <div class="gestion-stat"><span>Finalizadas</span><strong>{{ $contadores['finalizadas'] }}</strong></div>
        <div class="gestion-stat"><span>Con saldo pendiente</span><strong>{{ $contadores['con_saldo_pendiente'] }}</strong></div>
        <div class="gestion-stat"><span>Por revisar</span><strong>{{ $contadores['por_revisar'] }}</strong></div>
    </div>

    <nav class="gestion-tabs" aria-label="Vistas de casos">
        <a href="{{ route('gestion_radicaciones.index', array_merge(request()->except(['vista', 'page']), ['vista' => 'todas'])) }}" class="{{ $filtros['vista'] === 'todas' ? 'active' : '' }}">Todos</a>
        <a href="{{ route('gestion_radicaciones.index', array_merge(request()->except(['vista', 'page']), ['vista' => 'sin_operadora'])) }}" class="{{ $filtros['vista'] === 'sin_operadora' ? 'active' : '' }}">Sin operadora ({{ $contadores['sin_asignar'] }})</a>
        <a href="{{ route('gestion_radicaciones.index', array_merge(request()->except(['vista', 'page']), ['vista' => 'con_operadora'])) }}" class="{{ $filtros['vista'] === 'con_operadora' ? 'active' : '' }}">Con operadora</a>
    </nav>

    @if ($filtros['vista'] === 'con_operadora')
        <div class="card-panel">
            <h2 class="section-title" style="margin-top:0">Firmas por operadora</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Operadora</th><th>Firmas asignadas</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($operadoras as $operadora)
                            <tr>
                                <td>{{ $operadora->nombre }}</td>
                                <td>
                                    @forelse (($firmasPorOperadora[$operadora->id] ?? collect()) as $firma)
                                        <span class="{{ $firma->activa ? 'badge-ok' : 'badge-off' }}">{{ $firma->nombre }}</span>
                                    @empty
                                        <span class="muted">Sin firmas fijas</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="muted">No hay operadoras.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card-panel">
        <form method="GET" action="{{ route('gestion_radicaciones.index') }}" class="filters" role="search">
            <input type="hidden" name="vista" value="{{ $filtros['vista'] }}">
            <div class="field">
                <label for="q">Buscar</label>
                <input id="q" name="q" type="text" value="{{ $filtros['q'] }}" placeholder="Número, titular, cédula, correo o firma">
            </div>
            <div class="field small">
                <label for="estado">Estado del proceso</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="en_proceso" @selected($filtros['estado'] === 'en_proceso')>En proceso</option>
                    <option value="finalizado" @selected($filtros['estado'] === 'finalizado')>Finalizado</option>
                </select>
            </div>
            <div class="field small">
                <label for="estado_pago">Estado de pago</label>
                <select id="estado_pago" name="estado_pago">
                    <option value="">Todos</option>
                    <option value="definir" @selected($filtros['estado_pago'] === 'definir')>Por definir</option>
                    <option value="pendiente" @selected($filtros['estado_pago'] === 'pendiente')>Pendiente</option>
                    <option value="pagado" @selected($filtros['estado_pago'] === 'pagado')>Aprobado</option>
                </select>
            </div>
            <div class="field small">
                <label for="area">Área</label>
                <select id="area" name="area">
                    <option value="">Todas</option>
                    @foreach ($areas as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected($filtros['area'] === $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field small">
                <label><input type="checkbox" name="sin_asignar" value="1" @checked(!empty($filtros['sin_asignar']))> Solo sin asignar</label>
            </div>
            <div class="field small">
                <label for="firma_id">Firma</label>
                <select id="firma_id" name="firma_id">
                    <option value="">Todas</option>
                    @foreach ($firmas as $firma)
                        <option value="{{ $firma->id }}" @selected((int) $filtros['firma_id'] === (int) $firma->id)>
                            {{ $firma->nombre }}{{ $firma->activa ? '' : ' (inactiva)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field small">
                <label for="etapa">Etapa actual</label>
                <select id="etapa" name="etapa">
                    <option value="">Todas</option>
                    @foreach ($etapasFiltro as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected($filtros['etapa'] === (string) $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field small">
                <label for="operador_id">Operadora</label>
                <select id="operador_id" name="operador_id">
                    <option value="">Todas</option>
                    @foreach ($operadoras as $operadora)
                        <option value="{{ $operadora->id }}" @selected((int) $filtros['operador_id'] === (int) $operadora->id)>{{ $operadora->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field small">
                <label for="asesor_id">Asesor</label>
                <select id="asesor_id" name="asesor_id">
                    <option value="">Todos</option>
                    @foreach ($asesores as $asesor)
                        <option value="{{ $asesor->id }}" @selected((int) $filtros['asesor_id'] === (int) $asesor->id)>{{ $asesor->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field small">
                <label for="tipo_proceso">Tipo de proceso</label>
                <select id="tipo_proceso" name="tipo_proceso">
                    <option value="">Todos</option>
                    @foreach ($tiposProceso as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected($filtros['tipo_proceso'] === $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field small">
                <label for="revisar">Revisión</label>
                <select id="revisar" name="revisar">
                    <option value="">Todas</option>
                    <option value="1" @selected($filtros['revisar'] === '1')>Por revisar</option>
                    <option value="0" @selected($filtros['revisar'] === '0')>Sin pendiente</option>
                </select>
            </div>
            <div class="field small">
                <label for="orden">Orden</label>
                <select id="orden" name="orden">
                    <option value="fecha" @selected($filtros['orden'] === 'fecha')>Fecha (más reciente)</option>
                    <option value="saldo" @selected($filtros['orden'] === 'saldo')>Saldo (mayor primero)</option>
                </select>
            </div>
            <div class="field small">
                <button type="submit" class="btn btn-primary">Filtrar</button>
            </div>
        </form>
    </div>

    @puede('gestion_radicaciones', 'editar')
    <div class="card-panel">
        <h2 class="section-title" style="margin-top:0">Asignar seleccionadas</h2>
        <form method="POST" action="{{ route('gestion_radicaciones.asignar_lote') }}" id="form-asignar-lote">
            @csrf
            <div class="filters">
                <div class="field small">
                    <label for="lote_operador_id">Operadora (activa)</label>
                    <select id="lote_operador_id" name="operador_id" required>
                        <option value="">Selecciona</option>
                        @foreach ($operadoras as $op)
                            <option value="{{ $op->id }}">{{ $op->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field small">
                    <label for="lote_asesor_id">Asesor (opcional)</label>
                    <select id="lote_asesor_id" name="asesor_id">
                        <option value="">Sin asignar</option>
                        @foreach ($asesores as $as)
                            <option value="{{ $as->id }}">{{ $as->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field small">
                    <label for="lote_nota">Nota (obligatoria si reasignas)</label>
                    <input id="lote_nota" name="nota" type="text" maxlength="1000" placeholder="Opcional si es primera asignación">
                </div>
                <div class="field small">
                    <button type="submit" class="btn btn-primary">Asignar a seleccionadas</button>
                </div>
            </div>
            <p class="muted" style="margin-top:.5rem">Marca las casillas de las filas y luego aplica. Si alguna ya tenía operadora, escribe nota.</p>
        </form>
    </div>
    @endpuede
    <div class="card-panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        @puede('gestion_radicaciones', 'editar')
                            <th><input type="checkbox" id="chk-all" aria-label="Seleccionar todas"></th>
                        @endpuede
                        <th>Radicado</th>
                        <th>Titular</th>
                        <th>Cédula</th>
                        <th>Celular</th>
                        <th>Abogado</th>
                        <th>Firma</th>
                        <th>Etapa actual</th>
                        <th>Operadora</th>
                        <th>Asesor</th>
                        <th>Tipo de proceso</th>
                        <th>Estado</th>
                        <th>Pago</th>
                        <th>Valor total</th>
                        <th>Pagado</th>
                        <th>Saldo</th>
                        <th>Avance</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($radicaciones as $radicacion)
                        @php
                            $porcentaje = $radicacion->porcentajePago();
                            $estadoPago = $radicacion->estadoPago();
                            $clasePago = $estadoPago === 'Pagado' ? 'badge-ok' : 'badge-off';
                        @endphp
                        <tr>
                            @puede('gestion_radicaciones', 'editar')
                                <td><input type="checkbox" name="radicacion_ids[]" value="{{ $radicacion->id }}" form="form-asignar-lote" class="chk-row"></td>
                            @endpuede
                            <td>
                                <a href="{{ route('gestion_radicaciones.show', $radicacion) }}" class="gestion-numero">{{ $radicacion->numero }}</a>
                                @if ($radicacion->revisar_misma_cedula_otra_firma !== null && $radicacion->revisada_en === null)
                                    <span class="badge-revisar" title="{{ $radicacion->revisar_misma_cedula_otra_firma }}">Revisar</span>
                                @endif
                            </td>
                            <td>{{ $radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—') }}</td>
                            <td>{{ $radicacion->titular_cedula ?: ($radicacion->usuario?->cedula ?? '—') }}</td>
                            <td>{{ $radicacion->titular_celular ?: '—' }}</td>
                            <td>{{ $radicacion->abogado_nombre ?: '—' }}</td>
                            <td>{{ $radicacion->firma?->nombre ?? '—' }}</td>
                            <td>{{ $radicacion->etiquetaEstadoProceso() }}</td>
                            <td>{{ $radicacion->operador?->nombre ?? 'Por asignar' }}</td>
                            <td>{{ $radicacion->asesor?->nombre ?? 'Por asignar' }}</td>
                            <td>
                                {{ $radicacion->etiquetaTipoProceso() }}
                                @if ($radicacion->etiquetaArea())
                                    <br><small class="muted">{{ $radicacion->etiquetaArea() }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="{{ $radicacion->estaFinalizada() ? 'badge-ok' : 'badge-off' }}">
                                    {{ $radicacion->estaFinalizada() ? 'Finalizado' : 'En proceso' }}
                                </span>
                            </td>
                            <td><span class="{{ $clasePago }}">{{ $radicacion->etiquetaEstadoPago() }}</span></td>
                            <td>{{ $formatoCop($radicacion->valor_total) }}</td>
                            <td>{{ $radicacion->valor_total === null ? '—' : $formatoCop($radicacion->totalPagado()) }}</td>
                            <td>{{ $formatoCop($radicacion->saldo()) }}</td>
                            <td class="gestion-avance">
                                <div class="gestion-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $porcentaje !== null ? (int) round($porcentaje) : 0 }}">
                                    <span style="width: {{ $porcentaje !== null ? min(100, max(0, $porcentaje)) : 0 }}%"></span>
                                </div>
                                <small>{{ $porcentaje !== null ? number_format($porcentaje, 0, ',', '.') . ' %' : 'Por definir' }}</small>
                            </td>
                            <td>{{ $radicacion->created_at?->format('d/m/Y') }}</td>
                            <td><a class="btn btn-sm" href="{{ route('gestion_radicaciones.show', $radicacion) }}">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()?->tienePermiso('gestion_radicaciones','editar') ? 20 : 19 }}" class="muted">No hay radicaciones que coincidan con los filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $radicaciones->links() }}</div>
    </div>
@endsection

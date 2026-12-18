@extends('layouts.app')

@section('title', 'Radicación '.$radicacion->numero)

@section('content')
    @php
        $formatoCop = function ($valor) {
            if ($valor === null) return 'Por definir';
            return '$ ' . number_format((float) $valor, 0, ',', '.');
        };
        $porcentaje = $radicacion->porcentajePago();
        $saldo = $radicacion->saldo();
        $totalPagado = $radicacion->totalPagado();
        $valorTexto = function ($valor) {
            if (is_array($valor) || is_object($valor)) {
                return json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            if ($valor === null) return '—';
            return (string) $valor;
        };
    @endphp

    @php
        $partesTitular = preg_split('/\s+/u', trim((string) ($radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '')))) ?: [];
        $inicialesTitular = mb_strtoupper(mb_substr($partesTitular[0] ?? '', 0, 1));
        if (count($partesTitular) > 1) {
            $inicialesTitular .= mb_strtoupper(mb_substr(end($partesTitular), 0, 1));
        }
    @endphp

    <div class="page-header usuarios-header">
        <div>
            <p class="page-eyebrow">Gestión / Radicaciones</p>
            <h1>Radicación {{ $radicacion->numero }}</h1>
            <p class="page-subtitle">Consulta y gestiona el proceso, los pagos y los documentos de esta radicación.</p>
        </div>
        <a href="{{ route('gestion_radicaciones.index') }}" class="btn">← Volver a la lista</a>
    </div>

    <section class="user-hero" aria-label="Resumen de la radicación">
        <span class="user-avatar user-avatar-lg" aria-hidden="true">{{ $inicialesTitular ?: '?' }}</span>
        <div class="user-hero-main">
            <div class="user-hero-title">
                <h2>{{ $radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—') }}</h2>
                <span class="role-chip">{{ $radicacion->etiquetaTipoProceso() }}</span>
                <span class="user-hero-status {{ $radicacion->estaFinalizada() ? 'is-active' : 'is-inactive' }}">
                    <span class="user-status-dot" aria-hidden="true"></span>{{ $radicacion->estaFinalizada() ? 'Finalizado' : 'En proceso' }}
                </span>
            </div>
            <p class="user-hero-mail">{{ $radicacion->titular_correo ?: '—' }}</p>
            <div class="user-hero-meta">
                <span><strong>C.C.</strong> {{ $radicacion->titular_cedula ?: '—' }}</span>
                <span><strong>Firma:</strong> {{ $radicacion->firma?->nombre ?? '—' }}</span>
                <span><strong>Operadora:</strong> {{ $radicacion->operador?->nombre ?? 'Por asignar' }}</span>
                <span><strong>Radicada:</strong> {{ $radicacion->created_at?->format('d/m/Y H:i') }}</span>
            </div>
        </div>
        <div class="user-hero-stats">
            <div class="user-hero-stat">
                <strong>{{ $formatoCop($radicacion->valor_total) }}</strong>
                <span>Valor total</span>
            </div>
            <div class="user-hero-stat">
                <strong>{{ $formatoCop($saldo) }}</strong>
                <span>Saldo</span>
            </div>
        </div>
    </section>

    @if (session('estado'))
        <div class="alert show alert-success alert-inline" role="status">{{ session('estado') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert show alert-error alert-inline" role="alert">
            <ul class="gestion-errores">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @puede('gestion_radicaciones', 'editar')
        <section class="card-panel">
            <h2 class="section-title" style="margin-top:0">Clave de los documentos</h2>
            <p class="muted">Con clave, quien abra el enlace de “Visualiza tu proceso” debe escribirla para ver los PDFs. Dale la clave al externo por fuera del sistema.</p>
            @if (session('clave_generada'))
                <div class="alert show alert-success alert-inline" role="status">
                    Clave nueva generada. Ya aparece abajo.
                </div>
            @endif
            @if ($radicacion->clave_documentos_hash)
                <p>Estado: <span class="badge-ok">Con clave</span>
                    @if ($radicacion->clave_documentos_generada_en)
                        · generada el {{ $radicacion->clave_documentos_generada_en->format('d/m/Y H:i') }}
                    @endif
                </p>
                @if ($claveDocumentos)
                    <p>Clave: <strong style="font-size:1.1rem; letter-spacing:.08em;">{{ $claveDocumentos }}</strong></p>
                @else
                    <p class="muted">Esta clave se generó antes de guardarse visible. Usa “Generar clave nueva” para verla aquí.</p>
                @endif
            @else
                <p>Estado: <span class="badge-off">Sin clave</span> (el enlace se abre sin pedir nada).</p>
            @endif
            <div class="grid-2">
                <form method="POST" action="{{ route('gestion_radicaciones.clave_documentos.generar', $radicacion) }}" data-verificando>
                    @csrf
                    <button type="submit" class="btn btn-primary" data-submit>{{ $radicacion->clave_documentos_hash ? 'Generar clave nueva' : 'Generar clave' }}</button>
                </form>
                @if ($radicacion->clave_documentos_hash)
                    <form method="POST" action="{{ route('gestion_radicaciones.clave_documentos.quitar', $radicacion) }}" data-verificando onsubmit="return confirm('¿Quitar la clave? El enlace quedará abierto.');">
                        @csrf
                        <button type="submit" class="btn" data-submit>Quitar clave</button>
                    </form>
                @endif
            </div>
        </section>
    @endpuede

    @if (auth()->user()?->esProgramador())
        <section class="card-panel">
            <h2 class="section-title" style="margin-top:0">Acciones del programador</h2>
            <p class="muted">Solo el rol programador puede ejecutarlas. Todas quedan registradas en el historial.</p>
            <div class="grid-2">
                @if ($radicacion->etapaActual())
                    <form method="POST" action="{{ route('gestion_radicaciones.etapas.avanzar', $radicacion) }}" enctype="multipart/form-data" data-verificando>
                        @csrf
                        <div class="field">
                            <label for="avanzar_nota">Nota (obligatoria)</label>
                            <textarea id="avanzar_nota" name="nota" rows="2" maxlength="1000" required>{{ old('nota') }}</textarea>
                        </div>
                        <div class="field">
                            <label for="avanzar_documento">PDF de la etapa (opcional)</label>
                            <input id="avanzar_documento" name="documento" type="file" accept="application/pdf">
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit>Avanzar etapa sin esperar</button>
                    </form>
                    <form method="POST" action="{{ route('gestion_radicaciones.etapas.volver', $radicacion) }}" data-verificando onsubmit="return confirm('¿Devolver la última etapa completada a pendiente?');">
                        @csrf
                        <div class="field">
                            <label for="volver_nota">Nota (obligatoria)</label>
                            <textarea id="volver_nota" name="nota" rows="2" maxlength="1000" required>{{ old('nota') }}</textarea>
                        </div>
                        <button type="submit" class="btn" data-submit>Volver etapa</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('gestion_radicaciones.eliminar', $radicacion) }}" data-verificando onsubmit="return confirm('¿Mover esta radicación a la papelera?');">
                    @csrf
                    <div class="field">
                        <label for="eliminar_nota">Motivo de la papelera (obligatorio)</label>
                        <textarea id="eliminar_nota" name="nota" rows="2" maxlength="1000" required>{{ old('nota') }}</textarea>
                    </div>
                    <button type="submit" class="btn" data-submit>Mover a papelera</button>
                </form>
            </div>
            <p><a href="{{ route('gestion_radicaciones.papelera') }}">Ver papelera</a></p>
        </section>
    @endif

    @if ($radicacion->estaFinalizada())
        <div class="card-panel">
            <strong>Proceso finalizado.</strong>
            <p class="muted">Todas las etapas están completas. El pago es independiente del proceso y se puede seguir consultando o registrando.</p>
        </div>
    @endif

    @if ($radicacion->revisar_misma_cedula_otra_firma !== null)
        <section class="card-panel">
            <h2 class="section-title">Revisión de identidad</h2>
            <p><strong>Indicador:</strong> la cédula aparece en radicaciones de otra firma.</p>
            <p class="muted">{{ $radicacion->revisar_misma_cedula_otra_firma }}</p>
            @if ($radicacion->revisada_en !== null)
                <p><strong>Revisada</strong> el {{ $radicacion->revisada_en?->format('d/m/Y H:i') }} por {{ $radicacion->revisadaPor?->nombre ?? '—' }}.</p>
                <p class="muted">{{ $radicacion->revisada_nota }}</p>
            @else
                @puede('gestion_radicaciones', 'editar')
                    <form method="POST" action="{{ route('gestion_radicaciones.revisar', $radicacion) }}">
                        @csrf
                        <div class="field">
                            <label for="revisar_nota">Nota de revisión</label>
                            <textarea id="revisar_nota" name="nota" rows="3" maxlength="1000" required>{{ old('nota') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Marcar como revisada</button>
                    </form>
                @endpuede
            @endif
        </section>
    @endif

    @puede('gestion_radicaciones', 'editar')
    <section class="card-panel">
        <h2 class="section-title" style="margin-top:0">Asignar operadora y asesor</h2>
        <p class="muted">Solo operadoras activas y asesores (administradores/programadores activos). Si ya estaba asignada, la nota es obligatoria al reasignar.</p>
        <form method="POST" action="{{ route('gestion_radicaciones.asignar', $radicacion) }}">
            @csrf
            <div class="field">
                <label for="asig_operador_id">Operadora <span style="color:#c00">*</span></label>
                <select id="asig_operador_id" name="operador_id" required>
                    <option value="">Selecciona</option>
                    @foreach (\App\Models\User::query()->where('activo',true)->whereHas('rol',fn($q)=>$q->where('slug','operador'))->orderBy('nombre')->get(['id','nombre']) as $op)
                        <option value="{{ $op->id }}" @selected((int) old('operador_id', $radicacion->operador_id) === (int) $op->id)>{{ $op->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="asig_asesor_id">Asesor (opcional)</label>
                <select id="asig_asesor_id" name="asesor_id">
                    <option value="">Sin asignar</option>
                    @foreach ($asesores as $as)
                        <option value="{{ $as->id }}" @selected((int) old('asesor_id', $radicacion->asesor_id) === (int) $as->id)>{{ $as->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="asig_nota">Nota {{ $radicacion->operador_id ? '(obligatoria al reasignar)' : '(opcional)' }}</label>
                <textarea id="asig_nota" name="nota" rows="2" maxlength="1000">{{ old('nota') }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">Guardar asignación</button>
        </form>
    </section>
    @endpuede

    <section class="card-panel">
        <h2 class="section-title" style="margin-top:0">Etapas de la radicacion</h2>
        <ol class="gestion-timeline" aria-label="Etapas del proceso">
            @foreach ($radicacion->etapas as $etapa)
                @php
                    $completada = $etapa->completada_en !== null;
                    $actual = ! $completada && $radicacion->etapaActual()?->id === $etapa->id;
                @endphp
                <li class="{{ $completada ? 'is-done' : ($actual ? 'is-current' : 'is-pending') }}"
                    @if ($actual) aria-current="step" @endif>
                    <span class="gestion-timeline-dot" aria-hidden="true">{{ $completada ? '✓' : $etapa->numero }}</span>
                    <div>
                        <p class="gestion-timeline-title">{{ $etapa->nombre }}</p>
                        <p class="gestion-timeline-meta">
                            @if ($completada)
                                Completada el {{ $etapa->completada_en?->format('d/m/Y H:i') }}
                            @elseif ($actual)
                                Etapa actual
                            @else
                                Pendiente
                            @endif
                        </p>
                        @if ($etapa->documentos->isNotEmpty())
                            <ul class="history-list">
                                @foreach ($etapa->documentos as $documento)
                                    <li>
                                        <a href="{{ route('gestion_radicaciones.documentos.descargar', [$radicacion, $documento]) }}">
                                            Versión {{ $documento->version }} · {{ $documento->nombre_original }}
                                        </a>
                                        <span class="history-meta">{{ $documento->created_at?->format('d/m/Y H:i') }}{{ $documento->subidoPor ? ' · '.$documento->subidoPor->nombre : '' }}</span>
                                        @if (auth()->user()?->esProgramador())
                                            <form method="POST" action="{{ route('gestion_radicaciones.documentos.quitar', [$radicacion, $documento]) }}" data-verificando onsubmit="return confirm('¿Quitar este PDF?');">
                                                @csrf
                                                <input type="hidden" name="nota" value="PDF de etapa quitado desde la ficha de la radicación">
                                                <button type="submit" class="btn btn-sm" data-submit>Quitar PDF</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($actual && $etapa->numero > 1)
                            @puede('gestion_radicaciones', 'editar')
                                <form method="POST" action="{{ route('gestion_radicaciones.etapas.documento', [$radicacion, $etapa->numero]) }}" enctype="multipart/form-data">
                                    @csrf
                                    <div class="field">
                                        <label for="documento-{{ $etapa->id }}">Subir PDF de esta etapa</label>
                                        <input id="documento-{{ $etapa->id }}" name="documento" type="file" accept="application/pdf" required>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary">Guardar PDF</button>
                                </form>
                            @endpuede
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
        @if ($radicacion->etapas->isEmpty())
            <p class="muted">Esta radicación no tiene etapas registradas.</p>
        @endif
    </section>

    <div class="grid-2">
        <section class="card-panel">
            <h2 class="section-title">Datos del caso</h2>
            <dl class="gestion-kv">
                <div><dt>Abogado</dt><dd>{{ $radicacion->abogado_nombre ?: '—' }}</dd></div>
                <div><dt>Cédula del abogado</dt><dd>{{ $radicacion->abogado_cedula ?: '—' }}</dd></div>
                <div><dt>Tarjeta profesional</dt><dd>{{ $radicacion->abogado_tarjeta_profesional ?: '—' }}</dd></div>
                <div><dt>Titular (cliente)</dt><dd>{{ $radicacion->titular_nombre ?: ($radicacion->usuario?->nombre ?? '—') }}</dd></div>
                <div><dt>Cédula del cliente</dt><dd>{{ $radicacion->titular_cedula ?: ($radicacion->usuario?->cedula ?? '—') }}</dd></div>
                <div><dt>Correo del cliente</dt><dd>{{ $radicacion->titular_correo ?: ($radicacion->usuario?->correo ?? '—') }}</dd></div>
                <div><dt>Celular del cliente</dt><dd>{{ $radicacion->titular_celular ?: '—' }}</dd></div>
                <div><dt>Correo de acceso de la firma</dt><dd>{{ $radicacion->firma?->cuentaCliente?->correo_acceso ?? '—' }}</dd></div>
                <div><dt>Número de radicado</dt><dd>{{ $radicacion->numero }}</dd></div>
                <div><dt>Fecha de radicación</dt><dd>{{ $radicacion->created_at?->format('d/m/Y H:i') }}</dd></div>
                <div><dt>Última actualización</dt><dd>{{ $radicacion->updated_at?->format('d/m/Y H:i') }}</dd></div>
                <div><dt>Firma</dt><dd>{{ $radicacion->firma?->nombre ?? '—' }}</dd></div>
                <div><dt>Operadora</dt><dd>{{ $radicacion->operador?->nombre ?? 'Por asignar' }}</dd></div>
                <div><dt>Asesor</dt><dd>{{ $radicacion->asesor?->nombre ?? 'Por asignar' }}</dd></div>
                <div><dt>Tipo de proceso</dt><dd>{{ $radicacion->etiquetaTipoProceso() }}</dd></div>
                <div><dt>Área</dt><dd>{{ $radicacion->etiquetaArea() ?? '—' }}</dd></div>
                <div><dt>Estado del proceso</dt><dd>{{ $radicacion->etiquetaEstadoProceso() }}</dd></div>
                <div><dt>Estado de pago</dt><dd>{{ $radicacion->etiquetaEstadoPago() }}</dd></div>
            </dl>
        </section>

        <section class="card-panel">
            <h2 class="section-title">Resumen de pago</h2>
            <div class="rad-payment" aria-label="Estado de pago">
                <div class="rad-payment-head">
                    <span class="rad-payment-label">Avance de pago</span>
                    <span class="rad-payment-pct">{{ $porcentaje !== null ? number_format($porcentaje, 0, ',', '.') . ' %' : 'Por definir' }}</span>
                </div>
                <div class="gestion-bar gestion-bar-grande" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $porcentaje !== null ? (int) round($porcentaje) : 0 }}" aria-label="Porcentaje pagado">
                    <span class="{{ $porcentaje !== null && $porcentaje >= 100 ? 'is-paid' : '' }}" style="width: {{ $porcentaje !== null ? min(100, max(0, $porcentaje)) : 0 }}%"></span>
                </div>
                <div class="rad-payment-amounts">
                    <div class="rad-amount"><span>Valor total</span><strong>{{ $formatoCop($radicacion->valor_total) }}</strong></div>
                    <div class="rad-amount"><span>Total pagado</span><strong>{{ $radicacion->valor_total === null ? '—' : $formatoCop($totalPagado) }}</strong></div>
                    <div class="rad-amount"><span>Saldo</span><strong>{{ $formatoCop($saldo) }}</strong></div>
                </div>
                @if ($porcentaje !== null && $porcentaje >= 100)
                    <div class="rad-approved" role="status">Aprobado</div>
                @endif
            </div>

            <hr class="sep">
            <h3 class="section-title">Deuda total acumulada del titular</h3>
            <p><strong>{{ $formatoCop($deudaTotal) }}</strong> en radicaciones en proceso.</p>
            @if ($conValorPorDefinir)
                <p class="help">Una o más radicaciones en proceso tienen el valor total por definir; su saldo no se incluye en esta suma.</p>
            @endif

            @if ($otrasRadicaciones->isNotEmpty())
                <ul class="history-list">
                    @foreach ($otrasRadicaciones as $otra)
                        <li>
                            <a href="{{ route('gestion_radicaciones.show', $otra) }}">{{ $otra->numero }}</a>
                            <span class="history-meta">{{ $otra->created_at?->format('d/m/Y') }} · {{ $otra->etiquetaEstadoProceso() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="card-panel">
        <h2 class="section-title">Archivos adjuntos</h2>
        @if ($radicacion->archivos->isEmpty())
            <p class="muted">Esta radicación no tiene archivos adjuntos.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Archivo</th><th>Tamaño</th><th>Tipo</th><th>SHA-256</th><th>Recibido</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($radicacion->archivos as $archivo)
                            <tr>
                                <td>{{ $archivo->nombre_original }}</td>
                                <td>{{ $archivo->tamanoLegible() }}</td>
                                <td>{{ $archivo->mime }}</td>
                                <td><code title="{{ $archivo->hash_sha256 }}">{{ substr($archivo->hash_sha256, 0, 12) }}…</code></td>
                                <td>{{ $archivo->created_at?->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a class="btn btn-sm" href="{{ route('gestion_radicaciones.archivos.descargar', [$radicacion, $archivo]) }}">Descargar</a>
                                    @if (auth()->user()?->esProgramador())
                                        <form method="POST" action="{{ route('gestion_radicaciones.archivos.quitar', [$radicacion, $archivo]) }}" data-verificando onsubmit="return confirm('¿Quitar este archivo?');">
                                            @csrf
                                            <input type="hidden" name="nota" value="Archivo adjunto quitado desde la ficha de la radicación">
                                            <button type="submit" class="btn btn-sm" data-submit>Quitar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card-panel">
        <h2 class="section-title">Datos del formulario</h2>
        <p class="muted">Información recibida, presentada tal como llegó (sin interpretar HTML).</p>
        <dl class="gestion-kv">
            @forelse ((array) $radicacion->datos_formulario as $clave => $valor)
                <div><dt>{{ $valorTexto($clave) }}</dt><dd>{{ $valorTexto($valor) }}</dd></div>
            @empty
                <div><dt>—</dt><dd>No hay datos adicionales.</dd></div>
            @endforelse
        </dl>
    </section>

    <div class="grid-2">
        @puede('gestion_radicaciones', 'crear')
                <section class="card-panel">
                    <h2 class="section-title">Registrar pago o ajuste</h2>
                    <form method="POST" action="{{ route('gestion_radicaciones.movimientos', $radicacion) }}" data-verificando>
                        @csrf
                        <input type="hidden" name="token_envio" value="{{ $tokenEnvio }}">
                        <div class="field">
                            <label for="tipo">Tipo de movimiento</label>
                            <select id="tipo" name="tipo">
                                <option value="pago" @selected(old('tipo') === 'pago')>Pago</option>
                                <option value="ajuste" @selected(old('tipo') === 'ajuste')>Ajuste</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="monto">Monto (negativo para restar en ajustes)</label>
                            <input id="monto" name="monto" type="number" step="0.01" value="{{ old('monto') }}" required>
                        </div>
                        <div class="field">
                            <label for="fecha">Fecha</label>
                            <input id="fecha" name="fecha" type="date" max="{{ now()->toDateString() }}" value="{{ old('fecha', now()->toDateString()) }}" required>
                        </div>
                        <div class="field">
                            <label for="nota">Nota (obligatoria en ajustes)</label>
                            <textarea id="nota" name="nota" rows="3" maxlength="500">{{ old('nota') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit>Registrar</button>
                    </form>
                </section>
            @endpuede

            @puede('gestion_radicaciones', 'editar')
                <section class="card-panel">
                    <h2 class="section-title">Editar radicación</h2>
                    <form method="POST" action="{{ route('gestion_radicaciones.update', $radicacion) }}" data-verificando>
                        @csrf
                        @method('PUT')
                        <div class="field">
                            <label for="valor_total">Valor total (pesos colombianos)</label>
                            <input id="valor_total" name="valor_total" type="number" step="0.01" min="0.01" value="{{ old('valor_total', $radicacion->valor_total) }}">
                        </div>
                        <div class="field">
                            <label for="series_tipo_proceso">Tipo de proceso</label>
                            <select id="series_tipo_proceso" name="tipo_proceso" data-tipo-proceso>
                                <option value="">Sin cambiar</option>
                                @foreach ($tiposProceso as $clave => $etiqueta)
                                    <option value="{{ $clave }}" @selected(old('tipo_proceso', $radicacion->tipo_proceso) === $clave)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field" data-campo-area>
                            <label for="area">Área (solo conciliación extrajudicial)</label>
                            <select id="area" name="area">
                                <option value="">Sin área</option>
                                @foreach ($areas as $clave => $etiqueta)
                                    <option value="{{ $clave }}" @selected(old('area', $radicacion->area) === $clave)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="asesor_id">Asesor</label>
                            <select id="asesor_id" name="asesor_id">
                                <option value="">Sin asignar</option>
                                @foreach ($asesores as $asesor)
                                    <option value="{{ $asesor->id }}" @selected((int) old('asesor_id', $radicacion->asesor_id) === (int) $asesor->id)>{{ $asesor->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit>Guardar cambios</button>
                    </form>
                </section>
        @endpuede
    </div>

    <section class="card-panel">
        <h2 class="section-title">Historial de pagos y ajustes</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Tipo</th><th>Monto</th><th>Nota</th><th>Registrado por</th></tr>
                </thead>
                <tbody>
                    @forelse ($movimientos as $movimiento)
                        <tr>
                            <td>{{ $movimiento->fecha?->format('d/m/Y') }}</td>
                            <td>{{ $movimiento->tipo === \App\Models\Pago::TIPO_AJUSTE ? 'Ajuste' : 'Pago' }}</td>
                            <td>{{ $formatoCop($movimiento->monto) }}</td>
                            <td>{{ $movimiento->nota ?? '—' }}</td>
                            <td>{{ $movimiento->registradoPor?->nombre ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Todavía no hay pagos ni ajustes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $movimientos->links() }}</div>
    </section>

    <section class="card-panel">
        <h2 class="section-title">Historial de cambios</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Fecha</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th><th>Nota</th><th>Realizado por</th></tr>
                </thead>
                <tbody>
                    @forelse ($cambios as $cambio)
                        <tr>
                            <td>{{ $cambio->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $cambio->campo }}</td>
                            <td>{{ $valorTexto($cambio->valor_anterior) }}</td>
                            <td>{{ $valorTexto($cambio->valor_nuevo) }}</td>
                            <td>{{ $cambio->motivo ?: '—' }}</td>
                            <td>{{ $cambio->registradoPor?->nombre ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Todavía no hay cambios registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $cambios->links() }}</div>
    </section>
@endsection

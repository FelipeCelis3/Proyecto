@extends('layouts.app')

@section('title', 'Radicación pública')

@section('content')
@php
    $cfg = $configFormulario ?? [];
    $archCfg = (array) ($cfg['archivos'] ?? []);
    $exts = array_values(array_map('strtolower', (array) ($archCfg['extensiones'] ?? [])));
    $maxTotal = (int) ($archCfg['max_total_bytes'] ?? 0);
    $maxArchivo = (int) ($archCfg['max_archivo_bytes'] ?? 0);
    $formatBytes = function (int $bytes): string {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    };
    $erroresDe = function (string $campo) use ($errores): array {
        $v = $errores[$campo] ?? [];
        return is_array($v) ? array_values($v) : ($v ? [$v] : []);
    };
    $textoErrores = fn (string $campo): string => implode(' ', $erroresDe($campo));
    $hayError = fn (string $campo): bool => $erroresDe($campo) !== [];
@endphp
<div class="rad-form-page">
    <header class="rad-form-hero">
        <div class="rad-form-hero__inner">
            <div class="rad-form-hero__copy">
                <p class="rad-form-hero__eyebrow">Radicación</p>
                <h1 class="rad-form-hero__title">Radica tu solicitud</h1>
                <p class="rad-form-hero__lead">Completa tus datos, elige el tipo de proceso y adjunta los documentos. El centro se comunicará contigo para entregarte tu acceso.</p>
            </div>
        </div>
    </header>

    @php
        $etiquetasError = [
            'abogado_nombre' => 'Nombre del abogado',
            'abogado_cedula' => 'Cédula del abogado',
            'abogado_tarjeta_profesional' => 'Tarjeta profesional',
            'nombre' => 'Nombre del cliente',
            'cedula' => 'Cédula del cliente',
            'correo' => 'Correo electrónico',
            'correo_confirmacion' => 'Confirmar correo',
            'celular' => 'Número de celular',
            'tipo_proceso' => 'Tipo de proceso',
            'area' => 'Área',
            'archivos' => 'Archivos adjuntos',
            'general' => 'General',
            'formulario_uuid' => 'Formulario (recarga la página)',
        ];
        $ordenCamposError = array_keys($etiquetasError);
        $camposConErrorOrdenados = [];
        foreach ($ordenCamposError as $campoErr) {
            if (! empty($errores[$campoErr])) {
                $camposConErrorOrdenados[] = $campoErr;
            }
        }
        foreach (array_keys($errores) as $campoErr) {
            if (! in_array($campoErr, $camposConErrorOrdenados, true)) {
                $camposConErrorOrdenados[] = $campoErr;
            }
        }
        $idCampo = function (string $campo) {
            return match ($campo) {
                'abogado_nombre' => 'abogado_nombre',
                'abogado_cedula' => 'abogado_cedula',
                'abogado_tarjeta_profesional' => 'abogado_tarjeta_profesional',
                'nombre' => 'nombre',
                'cedula' => 'cedula',
                'correo' => 'correo',
                'correo_confirmacion' => 'correo_confirmacion',
                'celular' => 'celular',
                'tipo_proceso' => 'tipo_proceso',
                'area' => 'area',
                default => null,
            };
        };
    @endphp
    @if (($radicacionPublicaError ?? '') !== '')
        <div class="rad-alert rad-alert--error" role="alert">
            <strong>No se pudo completar la solicitud.</strong>
            <p>{{ $radicacionPublicaError }}</p>
        </div>
    @endif

    @if ($hayError('general'))
        <div class="rad-alert rad-alert--error" role="alert">
            <strong>No pudimos enviar el formulario.</strong>
            <p>{{ $textoErrores('general') }}</p>
        </div>
    @endif

    @if (! empty($errores))
        <div class="rad-alert rad-alert--warn" role="alert">
            <strong>Revisa el formulario: hay campos por completar o corregir.</strong>
            <p>Los datos que escribiste se conservan. Si el sistema lo pide, vuelve a adjuntar los archivos.</p>
            <ul style="margin:.75rem 0 0 1.25rem;padding:0;list-style:disc;">
                @foreach ($camposConErrorOrdenados as $campoErr)
                    @php $eid = $idCampo($campoErr); @endphp
                    <li>
                        @if ($eid)
                            <a href="#{{ $eid }}" style="color:#92400e;text-decoration:underline;">{{ $etiquetasError[$campoErr] ?? $campoErr }}</a>
                        @else
                            {{ $etiquetasError[$campoErr] ?? $campoErr }}
                        @endif
                        — {{ implode(' ', is_array($errores[$campoErr]) ? $errores[$campoErr] : [$errores[$campoErr]]) }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        class="rad-form-card"
        method="post"
        action="{{ route('radicacion.publica.store') }}"
        enctype="multipart/form-data"
        novalidate
        data-rad-public
        data-max-total="{{ $maxTotal }}"
        data-max-archivo="{{ $maxArchivo }}"
        data-extensiones="{{ implode(',', $exts) }}"
    >
        @csrf
        <input type="hidden" name="formulario_uuid" value="{{ $uuidFormulario }}">



            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Datos del abogado</h2>
                <div class="rad-field{{ $hayError('abogado_nombre') ? ' is-error' : '' }}">
                    <label for="abogado_nombre">Nombre del abogado <span class="req">*</span></label>
                    <input type="text" id="abogado_nombre" name="abogado_nombre" value="{{ $datos['abogado_nombre'] }}" autocomplete="name" maxlength="180" required>
                    <p class="rad-field__error" data-error-para="abogado_nombre">{{ $textoErrores('abogado_nombre') }}</p>
                </div>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('abogado_cedula') ? ' is-error' : '' }}">
                        <label for="abogado_cedula">Cédula del abogado <span class="req">*</span></label>
                        <input type="text" id="abogado_cedula" name="abogado_cedula" value="{{ $datos['abogado_cedula'] }}" inputmode="numeric" autocomplete="off" maxlength="12" required>
                        <p class="rad-field__hint">Solo números, entre 6 y 12 dígitos.</p>
                        <p class="rad-field__error" data-error-para="abogado_cedula">{{ $textoErrores('abogado_cedula') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('abogado_tarjeta_profesional') ? ' is-error' : '' }}">
                        <label for="abogado_tarjeta_profesional">Número tarjeta profesional <span class="req">*</span></label>
                        <input type="text" id="abogado_tarjeta_profesional" name="abogado_tarjeta_profesional" value="{{ $datos['abogado_tarjeta_profesional'] }}" maxlength="80" required>
                        <p class="rad-field__error" data-error-para="abogado_tarjeta_profesional">{{ $textoErrores('abogado_tarjeta_profesional') }}</p>
                    </div>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Datos del cliente</h2>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('nombre') ? ' is-error' : '' }}">
                        <label for="nombre">Nombre del cliente <span class="req">*</span></label>
                        <input type="text" id="nombre" name="nombre" value="{{ $datos['nombre'] }}" autocomplete="name" maxlength="120" required>
                        <p class="rad-field__error" data-error-para="nombre">{{ $textoErrores('nombre') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('cedula') ? ' is-error' : '' }}">
                        <label for="cedula">Cédula <span class="req">*</span></label>
                        <input type="text" id="cedula" name="cedula" value="{{ $datos['cedula'] }}" inputmode="numeric" autocomplete="off" maxlength="12" required>
                        <p class="rad-field__hint">Solo números, entre 6 y 12 dígitos.</p>
                        <p class="rad-field__error" data-error-para="cedula">{{ $textoErrores('cedula') }}</p>
                    </div>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Correo electrónico y celular</h2>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('correo') ? ' is-error' : '' }}">
                        <label for="correo">Correo electrónico <span class="req">*</span></label>
                        <input type="email" id="correo" name="correo" value="{{ $datos['correo'] }}" autocomplete="email" maxlength="150" required>
                        <p class="rad-field__error" data-error-para="correo">{{ $textoErrores('correo') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('correo_confirmacion') ? ' is-error' : '' }}">
                        <label for="correo_confirmacion">Confirmar correo <span class="req">*</span></label>
                        <input type="email" id="correo_confirmacion" name="correo_confirmacion" value="{{ $datos['correo_confirmacion'] }}" autocomplete="email" maxlength="150" required>
                        <p class="rad-field__error" data-error-para="correo_confirmacion">{{ $textoErrores('correo_confirmacion') }}</p>
                    </div>
                </div>
                <div class="rad-field{{ $hayError('celular') ? ' is-error' : '' }}" style="margin-top:1rem;">
                    <label for="celular">Número de celular <span class="req">*</span></label>
                    <input type="text" id="celular" name="celular" value="{{ $datos['celular'] }}" autocomplete="tel" maxlength="30" required>
                    <p class="rad-field__error" data-error-para="celular">{{ $textoErrores('celular') }}</p>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Información del proceso</h2>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('tipo_proceso') ? ' is-error' : '' }}">
                        <label for="tipo_proceso">Tipo de proceso <span class="req">*</span></label>
                        <select id="tipo_proceso" name="tipo_proceso" required data-area-toggle>
                            <option value="">Selecciona una opción</option>
                            <option value="insolvencia_persona_natural" @selected($datos['tipo_proceso'] === 'insolvencia_persona_natural')>Insolvencia de persona natural</option>
                            <option value="insolvencia_persona_no_natural" @selected($datos['tipo_proceso'] === 'insolvencia_persona_no_natural')>Insolvencia de persona no natural</option>
                            <option value="conciliacion_extrajudicial" @selected($datos['tipo_proceso'] === 'conciliacion_extrajudicial')>Conciliación extrajudicial</option>
                        </select>
                        <p class="rad-field__error" data-error-para="tipo_proceso">{{ $textoErrores('tipo_proceso') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('area') ? ' is-error' : '' }}" id="area_wrap" @if($datos['tipo_proceso'] !== 'conciliacion_extrajudicial') hidden @endif>
                        <label for="area">Área <span class="req">*</span></label>
                        <select id="area" name="area" @if($datos['tipo_proceso'] === 'conciliacion_extrajudicial') required @endif>
                            <option value="">Selecciona una opción</option>
                            <option value="laboral" @selected($datos['area'] === 'laboral')>Laboral</option>
                            <option value="civil_comercial" @selected($datos['area'] === 'civil_comercial')>Civil y comercial</option>
                            <option value="familia" @selected($datos['area'] === 'familia')>Familia</option>
                            <option value="penal" @selected($datos['area'] === 'penal')>Penal</option>
                        </select>
                        <p class="rad-field__error" data-error-para="area">{{ $textoErrores('area') }}</p>
                    </div>
                </div>
            </section>



            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Archivos adjuntos</h2>
                <p class="rad-form-section__note">Formatos: {{ strtoupper(implode(', ', $exts)) }}. Máximo {{ $formatBytes($maxTotal) }} en total.</p>
                <div class="rad-field{{ $hayError('archivos') ? ' is-error' : '' }}">
                    <label class="rad-dropzone" for="archivos" data-dropzone>
                        <span class="rad-dropzone__icon" aria-hidden="true">↑</span>
                        <span class="rad-dropzone__title">Arrastra tus archivos aquí</span>
                        <span class="rad-dropzone__text">o haz clic para seleccionarlos</span>
                        <span class="rad-dropzone__limit">Hasta {{ $formatBytes($maxTotal) }}</span>
                        <input type="file" id="archivos" name="archivos[]" multiple data-file-input>
                    </label>
                    <div class="rad-files" data-files-box hidden>
                        <p class="rad-files__summary" data-files-summary></p>
                        <ul class="rad-files__list" data-files-list></ul>
                    </div>
                    <p class="rad-field__error" data-error-para="archivos">{{ $textoErrores('archivos') }}</p>
                    <p class="rad-field__hint">Si hay un error, por seguridad deberás volver a adjuntar los archivos.</p>
                </div>
            </section>

        <div class="rad-form-actions">
            <button class="rad-btn rad-btn--primary rad-btn--lg" type="submit" data-submit-btn>
                <span data-submit-text>Enviar solicitud</span>
            </button>
            <p class="rad-form-status" data-submit-status role="status" aria-live="polite"></p>
        </div>

        <p class="rad-form-privacy">Al enviar, confirmas que la información es veraz. Tus datos y archivos se usan solo para atender tu solicitud.</p>
    </form>
</div>

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/radicar-nuevo.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/radicacion-publica.js') }}" defer></script>
@endpush
@endsection
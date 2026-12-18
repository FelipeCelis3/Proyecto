@extends('layouts.radicacion')

@section('title', 'Radicar solicitud')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/radicar-nuevo.css') }}">
@endpush

@section('content')
@php
    $erroresDe = function (string $campo) use ($errores): array {
        $v = $errores[$campo] ?? [];
        return is_array($v) ? array_values($v) : ($v ? [$v] : []);
    };
    $textoErrores = fn (string $campo): string => implode(' ', $erroresDe($campo));
    $hayError = fn (string $campo): bool => $erroresDe($campo) !== [];
    $mostrarArea = ($datos['tipo_proceso'] ?? '') === 'conciliacion_extrajudicial';
    $aceptados = implode(',', array_map(fn ($e) => '.' . $e, $extensiones));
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
@endphp

<div class="rad-form-page">
    <header class="rad-form-hero">
        <div class="rad-form-hero__inner">
            <div class="rad-form-hero__copy">
                <p class="rad-form-hero__eyebrow">Nueva radicación</p>
                <h1 class="rad-form-hero__title">Radica tu solicitud</h1>
                <p class="rad-form-hero__lead">Completa tus datos, elige el tipo de proceso y adjunta los documentos. Quedará registrada en tu firma para darle seguimiento.</p>
            </div>
            <div class="rad-form-hero__actions">
                <a class="rad-form-hero__back" href="{{ route('radicaciones.index') }}" style="display:inline-flex;align-items:center;gap:.5rem;padding:.65rem 1.4rem;border-radius:999px;text-decoration:none;font-weight:600;font-size:.9rem;color:#003050;background:#fff;border:1.5px solid #b8d4e3;box-shadow:0 2px 10px rgba(0,48,80,.08);transition:all .2s ease;">
                    <span aria-hidden="true" style="font-size:1.1em;line-height:1;">←</span> Volver a mis procesos
                </a>
            </div>
        </div>
    </header>

    @if ($confirmacion)
        <div class="rad-card rad-card--success" role="status">
            <div class="rad-card__icon" aria-hidden="true">✓</div>
            <div class="rad-card__body">
                <p class="rad-card__eyebrow">Radicación completada</p>
                <h2 class="rad-card__title">Tu solicitud fue recibida</h2>
                <p class="rad-card__text">El centro se comunicará contigo para entregarte tu acceso.</p>
                <dl class="rad-dl">
                    <div class="rad-dl__row">
                        <dt>Radicado</dt>
                        <dd>{{ $confirmacion['numero'] ?? '' }}</dd>
                    </div>
                    @if (!empty($confirmacion['firma']))
                        <div class="rad-dl__row">
                            <dt>Firma</dt>
                            <dd>{{ $confirmacion['firma'] }}</dd>
                        </div>
                    @endif
                    @if (!empty($confirmacion['correo']))
                        <div class="rad-dl__row">
                            <dt>Correo</dt>
                            <dd>{{ $confirmacion['correo'] }}</dd>
                        </div>
                    @endif
                </dl>
                <p class="rad-card__hint">Guarda el número de radicado. Si necesitas seguimiento, menciónalo al comunicarte con el centro.</p>
                <a class="rad-btn rad-btn--primary" href="{{ route('radicaciones.index') }}">Volver a mis procesos</a>
            </div>
        </div>
    @else
        @if ($hayError('general'))
            <div class="rad-alert rad-alert--error" role="alert">
                <strong>No pudimos enviar el formulario.</strong>
                <p>{{ $textoErrores('general') }}</p>
            </div>
        @endif

        @if (!empty($errores) && ! $hayError('general'))
            <div class="rad-alert rad-alert--warn" role="alert">
                <strong>Revisa la información marcada.</strong>
                <p>Los datos que escribiste se conservan. Si el sistema lo pide, vuelve a adjuntar los archivos.</p>
            </div>
        @endif

        <form
            class="rad-form-card"
            method="post"
            action="{{ route('radicaciones.radicar.store') }}"
            enctype="multipart/form-data"
            novalidate
            data-rad-form
            data-max-total="{{ $maxTotal }}"
            data-max-archivo="{{ $maxPorArchivo }}"
            data-max-archivos="{{ $maxArchivos }}"
            data-extensiones="{{ implode(',', $extensiones) }}"
            data-max-firma="80"
        >
            @csrf

            <div class="rad-honeypot" aria-hidden="true">
                <label for="rad_hp_web">No llenar</label>
                <input type="text" id="rad_hp_web" name="sitio_web" tabindex="-1" autocomplete="off">
            </div>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Datos del titular</h2>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('nombre') ? ' is-error' : '' }}">
                        <label for="rad_nombre">Nombre completo <span class="req">*</span></label>
                        <input type="text" id="rad_nombre" name="nombre" value="{{ $datos['nombre'] }}" autocomplete="name" maxlength="150" required>
                        <p class="rad-field__error" data-error-para="nombre">{{ $textoErrores('nombre') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('cedula') ? ' is-error' : '' }}">
                        <label for="rad_cedula">Cédula <span class="req">*</span></label>
                        <input type="text" id="rad_cedula" name="cedula" value="{{ $datos['cedula'] }}" inputmode="numeric" autocomplete="off" maxlength="20" required>
                        <p class="rad-field__hint">Entre 6 y 12 dígitos. Puedes usar puntos o espacios.</p>
                        <p class="rad-field__error" data-error-para="cedula">{{ $textoErrores('cedula') }}</p>
                    </div>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Correo electrónico</h2>
                <p class="rad-form-section__note">Te enviaremos la confirmación a este correo.</p>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('correo') ? ' is-error' : '' }}">
                        <label for="rad_correo">Correo electrónico <span class="req">*</span></label>
                        <input type="email" id="rad_correo" name="correo" value="{{ $datos['correo'] }}" autocomplete="email" maxlength="150" required>
                        <p class="rad-field__error" data-error-para="correo">{{ $textoErrores('correo') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('correo_confirmacion') ? ' is-error' : '' }}">
                        <label for="rad_correo_confirmacion">Confirma tu correo <span class="req">*</span></label>
                        <input type="email" id="rad_correo_confirmacion" name="correo_confirmacion" value="{{ $datos['correo_confirmacion'] }}" autocomplete="email" maxlength="150" required>
                        <p class="rad-field__error" data-error-para="correo_confirmacion">{{ $textoErrores('correo_confirmacion') }}</p>
                    </div>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Información del proceso</h2>
                <div class="rad-grid-2">
                    <div class="rad-field{{ $hayError('tipo_proceso') ? ' is-error' : '' }}">
                        <label for="rad_tipo_proceso">Tipo de proceso <span class="req">*</span></label>
                        <select id="rad_tipo_proceso" name="tipo_proceso" required data-area-toggle>
                            <option value="">Selecciona una opción</option>
                            @foreach ($tiposProceso as $valor => $meta)
                                <option value="{{ $valor }}" @selected($datos['tipo_proceso'] === $valor)>{{ $meta['etiqueta'] ?? $valor }}</option>
                            @endforeach
                        </select>
                        <p class="rad-field__error" data-error-para="tipo_proceso">{{ $textoErrores('tipo_proceso') }}</p>
                    </div>
                    <div class="rad-field{{ $hayError('area') ? ' is-error' : '' }}" id="rad_area_wrap" @if(! $mostrarArea) hidden @endif>
                        <label for="rad_area">Área <span class="req">*</span></label>
                        <select id="rad_area" name="area" @if($mostrarArea) required @endif>
                            <option value="">Selecciona una opción</option>
                            @foreach ($areasProceso as $valor => $meta)
                                <option value="{{ $valor }}" @selected($datos['area'] === $valor)>{{ $meta['etiqueta'] ?? $valor }}</option>
                            @endforeach
                        </select>
                        <p class="rad-field__error" data-error-para="area">{{ $textoErrores('area') }}</p>
                    </div>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Firma</h2>
                <div class="rad-field{{ $hayError('firma') ? ' is-error' : '' }}">
                    <label for="rad_firma">Firma <span class="req">*</span></label>
                    <input type="text" id="rad_firma" name="firma" value="{{ $datos['firma'] }}" maxlength="80" autocomplete="off" required>
                    <p class="rad-field__hint">Escríbela igual cada vez. Con ella tú y tu equipo ingresan a ver los casos.</p>
                    <p class="rad-field__error" data-error-para="firma">{{ $textoErrores('firma') }}</p>
                </div>
            </section>

            <section class="rad-form-section">
                <h2 class="rad-form-section__title">Documentos adjuntos</h2>
                <p class="rad-form-section__note">Formatos: {{ strtoupper(implode(', ', $extensiones)) }}. Máximo {{ $maxArchivos }} archivos y {{ $formatBytes($maxTotal) }} en total.</p>

                <div class="rad-field{{ $hayError('archivos') ? ' is-error' : '' }}">
                    <label class="rad-dropzone" for="rad_archivos" data-dropzone>
                        <span class="rad-dropzone__icon" aria-hidden="true">↑</span>
                        <span class="rad-dropzone__title">Arrastra tus archivos aquí</span>
                        <span class="rad-dropzone__text">o haz clic para seleccionarlos</span>
                        <span class="rad-dropzone__limit">Hasta {{ $formatBytes($maxTotal) }}</span>
                        <input type="file" id="rad_archivos" name="archivos[]" multiple accept="{{ $aceptados }}" data-file-input>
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
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/radicar-nuevo.js') }}" defer></script>
@endpush
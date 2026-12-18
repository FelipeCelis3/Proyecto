@extends('layouts.radicacion')

@section('title', 'Documentos del proceso')

@section('content')
    <section class="rad-panel" style="max-width: 960px; margin: 0 auto;">
        <div class="rad-panel-header">
            <div>
                <h1 class="rad-panel-title">Visualiza tu proceso</h1>
                <p class="rad-panel-sub">Radicación {{ $radicacion->numero }}. Todos los documentos de las etapas 2 a 5, en orden de subida, mostrados en esta página.</p>
            </div>
            <a class="rad-doc-link" href="{{ route('radicaciones.index') }}">← Volver a mis procesos</a>
        </div>
        <div class="rad-panel-body">
            @if (! $puedeVer)
                <p class="rad-panel-sub">El enlace estará disponible cuando la etapa 5 esté completada.</p>
            @elseif (empty($documentosPorEtapa))
                <p class="rad-panel-sub">Aún no hay documentos de etapas disponibles.</p>
            @else
                @foreach ($documentosPorEtapa as $index => $item)
                    @php
                        $et = $item['etapa'];
                        $doc = $item['documento'];
                        $urlInline = route('radicaciones.documentos.descargar', [$radicacion, $doc, 'inline' => 1]);
                    @endphp
                    <section id="documento-{{ $index + 1 }}" style="margin-bottom: 2.5rem; scroll-margin-top: 1rem;">
                        <div style="margin-bottom: 0.5rem;">
                            <strong>{{ $index + 1 }}. {{ $et->nombre }}</strong>
                            <span class="muted"> · {{ $doc->nombre_original }}</span>
                            <span> · </span>
                            <a href="{{ $urlInline }}" target="_blank" rel="noopener">Abrir en pestaña</a>
                        </div>
                        <div class="pdf-paginas" data-src="{{ $urlInline }}" style="background: #525659; padding: 12px 0; border-radius: 6px; text-align: center;"></div>
                    </section>
                @endforeach

                <script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
                <script>
                    (function () {
                        if (!window.pdfjsLib) {
                            return;
                        }
                        pdfjsLib.GlobalWorkerOptions.workerSrc = @json(asset('vendor/pdfjs/pdf.worker.min.js'));

                        function renderDocumento(contenedor) {
                            if (contenedor.dataset.renderizado === '1') {
                                return;
                            }
                            contenedor.dataset.renderizado = '1';
                            contenedor.textContent = 'Cargando documento…';

                            pdfjsLib.getDocument({ url: contenedor.dataset.src, withCredentials: true }).promise
                                .then(function (pdf) {
                                    contenedor.textContent = '';
                                    var ancho = Math.min(contenedor.clientWidth || 880, 880) - 24;
                                    var dpr = window.devicePixelRatio || 1;
                                    var sucesion = Promise.resolve();

                                    for (var n = 1; n <= pdf.numPages; n++) {
                                        sucesion = sucesion.then(function (num) {
                                            return function () {
                                                return pdf.getPage(num).then(function (page) {
                                                    var base = page.getViewport({ scale: 1 });
                                                    var vista = page.getViewport({ scale: ancho / base.width });
                                                    var canvas = document.createElement('canvas');
                                                    canvas.width = Math.floor(vista.width * dpr);
                                                    canvas.height = Math.floor(vista.height * dpr);
                                                    canvas.style.width = Math.floor(vista.width) + 'px';
                                                    canvas.style.height = Math.floor(vista.height) + 'px';
                                                    canvas.style.display = 'block';
                                                    canvas.style.margin = '0 auto 12px';
                                                    canvas.style.background = '#fff';
                                                    canvas.style.boxShadow = '0 1px 4px rgba(0,0,0,.4)';
                                                    contenedor.appendChild(canvas);
                                                    return page.render({
                                                        canvasContext: canvas.getContext('2d'),
                                                        viewport: vista,
                                                        transform: [dpr, 0, 0, dpr, 0, 0],
                                                    }).promise;
                                                });
                                            };
                                        }(n));
                                    }
                                    return sucesion;
                                })
                                .catch(function () {
                                    contenedor.dataset.renderizado = '';
                                    contenedor.textContent = 'No se pudo mostrar este documento. Usa “Abrir en pestaña” o “Descargar”.';
                                    contenedor.style.color = '#fff';
                                });
                        }

                        var contenedores = document.querySelectorAll('.pdf-paginas[data-src]');
                        if ('IntersectionObserver' in window) {
                            var observador = new IntersectionObserver(function (entradas) {
                                entradas.forEach(function (entrada) {
                                    if (entrada.isIntersecting) {
                                        renderDocumento(entrada.target);
                                        observador.unobserve(entrada.target);
                                    }
                                });
                            }, { rootMargin: '600px 0px' });
                            contenedores.forEach(function (el) { observador.observe(el); });
                        } else {
                            contenedores.forEach(renderDocumento);
                        }
                    })();
                </script>
            @endif
        </div>
    </section>
@endsection

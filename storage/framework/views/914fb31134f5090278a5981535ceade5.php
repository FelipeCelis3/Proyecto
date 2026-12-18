<?php $__env->startSection('title', 'Documentos del proceso'); ?>

<?php $__env->startSection('content'); ?>
    <section class="rad-panel" style="max-width: 960px; margin: 0 auto;">
        <div class="rad-panel-header">
            <div>
                <h1 class="rad-panel-title">Visualiza tu proceso</h1>
                <p class="rad-panel-sub">Radicación <?php echo e($radicacion->numero); ?>. Todos los documentos de las etapas 2 a 5, en orden de subida, mostrados en esta página.</p>
            </div>
            <a class="rad-doc-link" href="<?php echo e(route('radicaciones.index')); ?>">← Volver a mis procesos</a>
        </div>
        <div class="rad-panel-body">
            <?php if(! $puedeVer): ?>
                <p class="rad-panel-sub">El enlace estará disponible cuando la etapa 5 esté completada.</p>
            <?php elseif(empty($documentosPorEtapa)): ?>
                <p class="rad-panel-sub">Aún no hay documentos de etapas disponibles.</p>
            <?php else: ?>
                <?php $__currentLoopData = $documentosPorEtapa; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $et = $item['etapa'];
                        $doc = $item['documento'];
                        $urlInline = route('radicaciones.documentos.descargar', [$radicacion, $doc, 'inline' => 1]);
                    ?>
                    <section id="documento-<?php echo e($index + 1); ?>" style="margin-bottom: 2.5rem; scroll-margin-top: 1rem;">
                        <div style="margin-bottom: 0.5rem;">
                            <strong><?php echo e($index + 1); ?>. <?php echo e($et->nombre); ?></strong>
                            <span class="muted"> · <?php echo e($doc->nombre_original); ?></span>
                            <span> · </span>
                            <a href="<?php echo e($urlInline); ?>" target="_blank" rel="noopener">Abrir en pestaña</a>
                        </div>
                        <div class="pdf-paginas" data-src="<?php echo e($urlInline); ?>" style="background: #525659; padding: 12px 0; border-radius: 6px; text-align: center;"></div>
                    </section>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <script src="<?php echo e(asset('vendor/pdfjs/pdf.min.js')); ?>"></script>
                <script>
                    (function () {
                        if (!window.pdfjsLib) {
                            return;
                        }
                        pdfjsLib.GlobalWorkerOptions.workerSrc = <?php echo json_encode(asset('vendor/pdfjs/pdf.worker.min.js'), 15, 512) ?>;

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
            <?php endif; ?>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.radicacion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\MATT JURIDICA\Documents\Proyecto\resources\views/radicaciones/documentos_proceso.blade.php ENDPATH**/ ?>
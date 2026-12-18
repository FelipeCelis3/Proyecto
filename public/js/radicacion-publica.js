(function () {
    'use strict';
    var form = document.querySelector('[data-rad-public]');
    if (!form) return;

    var tipoSel = document.querySelector('[data-area-toggle]');
    var areaWrap = document.getElementById('area_wrap');
    var areaSel = document.getElementById('area');
    var fileInput = form.querySelector('[data-file-input]');
    var dropzone = form.querySelector('[data-dropzone]');
    var filesBox = form.querySelector('[data-files-box]');
    var filesList = form.querySelector('[data-files-list]');
    var filesSummary = form.querySelector('[data-files-summary]');
    var submitBtn = form.querySelector('[data-submit-btn]');
    var submitText = form.querySelector('[data-submit-text]');
    var submitStatus = form.querySelector('[data-submit-status]');

    var maxTotal = parseInt(form.getAttribute('data-max-total') || '0', 10);
    var maxArchivo = parseInt(form.getAttribute('data-max-archivo') || '0', 10);
    var extensiones = (form.getAttribute('data-extensiones') || '').split(',').map(function (s) { return s.trim().toLowerCase(); }).filter(Boolean);
    var filesSelected = [];
    var hasDT = typeof window.DataTransfer === 'function';

    function fmt(bytes) {
        if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
        if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2).replace('.', ',') + ' GB';
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
        return bytes + ' B';
    }
    function extOf(name) {
        var p = String(name || '').toLowerCase().split('.');
        return p.length > 1 ? p.pop() : '';
    }
    function totalSize() {
        return filesSelected.reduce(function (a, f) { return a + f.size; }, 0);
    }
    function setErr(field, msg) {
        var el = form.querySelector('[data-error-para="' + field + '"]');
        if (el) el.textContent = msg || '';
    }
    function syncInput() {
        if (!fileInput || !hasDT) return;
        var dt = new DataTransfer();
        filesSelected.forEach(function (f) { dt.items.add(f); });
        fileInput.files = dt.files;
    }
    function renderFiles() {
        if (!filesList || !filesBox || !filesSummary) return;
        filesList.innerHTML = '';
        filesSelected.forEach(function (f, i) {
            var li = document.createElement('li');
            var span = document.createElement('span');
            span.textContent = f.name + ' (' + fmt(f.size) + ')';
            li.appendChild(span);
            if (hasDT) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'rad-files__remove';
                btn.textContent = 'Quitar';
                btn.addEventListener('click', function () {
                    filesSelected.splice(i, 1);
                    syncInput();
                    renderFiles();
                });
                li.appendChild(btn);
            }
            filesList.appendChild(li);
        });
        filesSummary.textContent = filesSelected.length + ' archivo(s) · ' + fmt(totalSize()) + ' de ' + fmt(maxTotal);
        filesBox.hidden = filesSelected.length === 0;
    }
    function addFiles(list) {
        var arr = Array.prototype.slice.call(list || []);
        arr.forEach(function (f) {
            if (extensiones.length && extensiones.indexOf(extOf(f.name)) === -1) return;
            if (f.size > maxArchivo) return;
            if (filesSelected.some(function (e) { return e.name === f.name && e.size === f.size && e.lastModified === f.lastModified; })) return;
            filesSelected.push(f);
        });
        syncInput();
        renderFiles();
    }
    function updateArea() {
        if (!tipoSel || !areaWrap || !areaSel) return;
        var show = tipoSel.value === 'conciliacion_extrajudicial';
        areaWrap.hidden = !show;
        if (show) { areaSel.setAttribute('required', ''); }
        else { areaSel.value = ''; areaSel.removeAttribute('required'); setErr('area', ''); }
    }
    if (tipoSel) {
        tipoSel.addEventListener('change', function () { updateArea(); });
        updateArea();
    }
    if (fileInput) fileInput.addEventListener('change', function () { addFiles(fileInput.files); });
    if (dropzone) {
        ['dragenter', 'dragover'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.add('is-active'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.remove('is-active'); });
        });
        dropzone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files);
        });
    }
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        var t = e.target;
        if (!t || t.tagName === 'TEXTAREA') return;
        if (t.tagName === 'SELECT') return;
        if (t.type === 'submit' || t.type === 'button' || t.type === 'file') return;
        e.preventDefault();
    });

    function resetSubmitState() {
        form.removeAttribute('data-sending');
        if (submitBtn) submitBtn.disabled = false;
        if (submitText) submitText.textContent = 'Enviar solicitud';
        if (submitStatus) submitStatus.textContent = '';
    }

    function focusFirstError() {
        var errores = form.querySelectorAll('[data-error-para]');
        for (var i = 0; i < errores.length; i++) {
            if (!errores[i].textContent || !errores[i].textContent.trim()) continue;
            var campo = document.getElementById(errores[i].getAttribute('data-error-para'));
            if (!campo) continue;
            if (typeof campo.scrollIntoView === 'function') {
                campo.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
            campo.focus();
            break;
        }
    }

    form.addEventListener('submit', function () {
        if (form.getAttribute('data-sending') === '1') return;
        form.setAttribute('data-sending', '1');
        if (submitBtn) submitBtn.disabled = true;
        if (submitText) submitText.textContent = 'Enviando...';
        if (submitStatus) submitStatus.textContent = 'Estamos enviando tu solicitud. No cierres esta página.';
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) resetSubmitState();
    });
    resetSubmitState();
    focusFirstError();
    renderFiles();
})();
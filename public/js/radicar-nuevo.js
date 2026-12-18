(function () {
    "use strict";
    var form = document.querySelector("[data-rad-form]");
    if (!form) return;

    var fileInput = form.querySelector("[data-file-input]");
    var dropzone = form.querySelector("[data-dropzone]");
    var filesBox = form.querySelector("[data-files-box]");
    var filesList = form.querySelector("[data-files-list]");
    var filesSummary = form.querySelector("[data-files-summary]");
    var submitBtn = form.querySelector("[data-submit-btn]");
    var submitText = form.querySelector("[data-submit-text]");
    var submitStatus = form.querySelector("[data-submit-status]");
    var tipoSel = form.querySelector("[data-area-toggle]");
    var areaWrap = document.getElementById("rad_area_wrap");
    var areaSel = document.getElementById("rad_area");

    var maxTotal = parseInt(form.getAttribute("data-max-total") || "0", 10);
    var maxArchivo = parseInt(form.getAttribute("data-max-archivo") || "0", 10);
    var maxArchivos = parseInt(form.getAttribute("data-max-archivos") || "20", 10);
    var extensiones = (form.getAttribute("data-extensiones") || "").split(",").map(function (s) { return s.trim().toLowerCase(); }).filter(Boolean);
    var filesSelected = [];
    var hasDT = typeof window.DataTransfer === "function";

    function fmt(bytes) {
        if (!Number.isFinite(bytes) || bytes <= 0) return "0 B";
        if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2).replace(".", ",") + " GB";
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace(".", ",") + " MB";
        if (bytes >= 1024) return (bytes / 1024).toFixed(1).replace(".", ",") + " KB";
        return bytes + " B";
    }
    function extOf(name) {
        var p = String(name || "").toLowerCase().split(".");
        return p.length > 1 ? p.pop() : "";
    }
    function totalSize() {
        return filesSelected.reduce(function (a, f) { return a + f.size; }, 0);
    }
    function setErr(field, msg) {
        var el = form.querySelector('[data-error-para="' + field + '"]');
        if (el) el.textContent = msg || "";
        var wrap = el ? el.closest(".rad-field") : null;
        if (wrap) wrap.classList.toggle("is-error", Boolean(msg));
    }
    function val(name) {
        var c = form.querySelector("[name='" + name + "']");
        return c ? String(c.value).trim() : "";
    }
    function syncInput() {
        if (!fileInput || !hasDT) return;
        var dt = new DataTransfer();
        filesSelected.forEach(function (f) { dt.items.add(f); });
        fileInput.files = dt.files;
    }
    function renderFiles() {
        if (!filesList || !filesBox || !filesSummary) return;
        filesList.innerHTML = "";
        filesSelected.forEach(function (f, i) {
            var li = document.createElement("li");
            var span = document.createElement("span");
            span.textContent = f.name + " (" + fmt(f.size) + ")";
            li.appendChild(span);
            if (hasDT) {
                var btn = document.createElement("button");
                btn.type = "button";
                btn.className = "rad-files__remove";
                btn.textContent = "Quitar";
                btn.addEventListener("click", function () {
                    filesSelected.splice(i, 1);
                    syncInput();
                    renderFiles();
                    setErr("archivos", validateFiles());
                });
                li.appendChild(btn);
            }
            filesList.appendChild(li);
        });
        filesSummary.textContent = filesSelected.length + " archivo(s) · " + fmt(totalSize()) + " de " + fmt(maxTotal);
        filesBox.hidden = filesSelected.length === 0;
    }
    function addFiles(list) {
        var arr = Array.prototype.slice.call(list || []);
        var rejects = [];
        var t = totalSize();
        arr.forEach(function (f) {
            if (extensiones.indexOf(extOf(f.name)) === -1) { rejects.push("«" + f.name + "» no permitido."); return; }
            if (f.size > maxArchivo) { rejects.push("«" + f.name + "» supera " + fmt(maxArchivo) + "."); return; }
            if (filesSelected.some(function (e) { return e.name === f.name && e.size === f.size && e.lastModified === f.lastModified; })) return;
            if (filesSelected.length >= maxArchivos) { rejects.push("Máximo " + maxArchivos + " archivos."); return; }
            if (t + f.size > maxTotal) { rejects.push("«" + f.name + "» supera el total permitido."); return; }
            filesSelected.push(f);
            t += f.size;
        });
        syncInput();
        renderFiles();
        setErr("archivos", rejects.length ? rejects.slice(0, 3).join(" ") : validateFiles());
    }
    function validateFiles() {
        if (filesSelected.length > maxArchivos) return "Máximo " + maxArchivos + " archivos.";
        if (totalSize() > maxTotal) return "El total supera " + fmt(maxTotal) + ".";
        for (var i = 0; i < filesSelected.length; i++) {
            if (filesSelected[i].size > maxArchivo) return "«" + filesSelected[i].name + "» supera " + fmt(maxArchivo) + ".";
            if (extensiones.indexOf(extOf(filesSelected[i].name)) === -1) return "«" + filesSelected[i].name + "» no tiene extensión permitida.";
        }
        return "";
    }
    function validateNombre() {
        var n = val("nombre").replace(/\s+/g, " ");
        if (!n) return "Escribe tu nombre completo.";
        if (n.length > 150) return "Máximo 150 caracteres.";
        try { if (!/^[\p{L}\p{M}.'\- ]+$/u.test(n)) return "Solo letras, espacios y . ' -"; }
        catch (e) { if (!/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ.'\- ]+$/.test(n)) return "Solo letras, espacios y . ' -"; }
        return "";
    }
    function validateCedula() {
        var orig = val("cedula"), d = orig.replace(/\D+/g, "");
        if (!orig) return "Escribe tu cédula.";
        if (!/^[0-9 .\-]+$/.test(orig)) return "Solo números y separadores.";
        if (!/^\d{6,12}$/.test(d)) return "Debe tener entre 6 y 12 dígitos.";
        return "";
    }
    function validateCorreo() {
        var c = val("correo");
        if (!c) return "Escribe tu correo.";
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(c) || c.length > 150) return "Correo no válido.";
        return "";
    }
    function validateCorreoConf() {
        var c = val("correo"), cf = val("correo_confirmacion");
        if (!cf) return "Confirma tu correo.";
        if (c.toLowerCase() !== cf.toLowerCase()) return "Los correos no coinciden.";
        return "";
    }
    function validateTipo() {
        return val("tipo_proceso") ? "" : "Selecciona el tipo de proceso.";
    }
    function validateArea() {
        if (tipoSel && tipoSel.value === "conciliacion_extrajudicial") {
            return val("area") ? "" : "Selecciona el área.";
        }
        return "";
    }
    function validateFirma() {
        var f = val("firma").replace(/\s+/g, " ").trim();
        if (!f) return "Escribe tu firma.";
        if (f.length < 3) return "Mínimo 3 caracteres.";
        if (f.length > 80) return "Máximo 80 caracteres.";
        return "";
    }
    function updateArea() {
        if (!tipoSel || !areaWrap || !areaSel) return;
        var show = tipoSel.value === "conciliacion_extrajudicial";
        areaWrap.hidden = !show;
        if (show) { areaSel.setAttribute("required", ""); }
        else { areaSel.value = ""; areaSel.removeAttribute("required"); setErr("area", ""); }
    }
    if (tipoSel) {
        tipoSel.addEventListener("change", function () { setErr("tipo_proceso", ""); updateArea(); });
        updateArea();
    }
    if (fileInput) fileInput.addEventListener("change", function () { addFiles(fileInput.files); });
    if (dropzone) {
        ["dragenter", "dragover"].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.add("is-active"); });
        });
        ["dragleave", "drop"].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.remove("is-active"); });
        });
        dropzone.addEventListener("drop", function (e) {
            if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files);
        });
    }
    var checks = [
        ["nombre", validateNombre],
        ["cedula", validateCedula],
        ["correo", validateCorreo],
        ["correo_confirmacion", validateCorreoConf],
        ["tipo_proceso", validateTipo],
        ["area", validateArea],
        ["firma", validateFirma]
    ];
    checks.forEach(function (c) {
        var el = form.querySelector("[name='" + c[0] + "']");
        if (!el) return;
        el.addEventListener("input", function () { setErr(c[0], ""); if (submitStatus) submitStatus.textContent = ""; });
        el.addEventListener("change", function () { setErr(c[0], ""); });
        el.addEventListener("blur", function () {
            if (c[0] === "correo" && val("correo_confirmacion")) setErr("correo_confirmacion", validateCorreoConf());
            setErr(c[0], c[1]());
        });
    });
    form.addEventListener("submit", function (ev) {
        if (form.getAttribute("data-sending") === "1") { ev.preventDefault(); return; }
        var errors = [
            ["nombre", validateNombre()],
            ["cedula", validateCedula()],
            ["correo", validateCorreo()],
            ["correo_confirmacion", validateCorreoConf()],
            ["tipo_proceso", validateTipo()],
            ["area", validateArea()],
            ["firma", validateFirma()],
            ["archivos", validateFiles()]
        ];
        ["nombre", "cedula", "correo", "correo_confirmacion", "tipo_proceso", "area", "firma", "archivos"].forEach(function (k) { setErr(k, ""); });
        var first = null;
        errors.forEach(function (e) {
            if (e[1]) { setErr(e[0], e[1]); if (!first) first = e[0]; }
        });
        if (first) {
            ev.preventDefault();
            var focusEl = form.querySelector("[name='" + first + "']");
            if (focusEl) focusEl.focus();
            if (submitStatus) submitStatus.textContent = "Revisa los campos marcados antes de enviar.";
            return;
        }
        form.setAttribute("data-sending", "1");
        if (submitBtn) submitBtn.disabled = true;
        if (submitText) submitText.textContent = "Enviando…";
        if (submitStatus) submitStatus.textContent = "Estamos subiendo tu solicitud. No cierres esta página.";
    });
    window.addEventListener("pageshow", function () {
        form.removeAttribute("data-sending");
        if (submitBtn) submitBtn.disabled = false;
        if (submitText) submitText.textContent = "Enviar solicitud";
    });
    renderFiles();
})();
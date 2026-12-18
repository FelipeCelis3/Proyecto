<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nueva radicación</title>
</head>
<body>
    <p><strong>Llegó una nueva radicación</strong> enviada desde el portal del cliente.</p>
    <ul>
        <li><strong>Número de radicado:</strong> {{ $radicacion->numero }}</li>
        @if($abogadoNombre !== '')
            <li><strong>Abogado:</strong> {{ $abogadoNombre }}</li>
        @endif
        @if($abogadoCedula !== '')
            <li><strong>Cédula del abogado:</strong> {{ $abogadoCedula }}</li>
        @endif
        @if($abogadoTarjeta !== '')
            <li><strong>Tarjeta profesional:</strong> {{ $abogadoTarjeta }}</li>
        @endif
        <li><strong>Nombre del cliente:</strong> {{ $nombre }}</li>
        <li><strong>Cédula del cliente:</strong> {{ $cedula }}</li>
        <li><strong>Correo del cliente:</strong> {{ $correoPersona }}</li>
        @if($celular !== '')
            <li><strong>Celular del cliente:</strong> {{ $celular }}</li>
        @endif
        <li><strong>Tipo de proceso:</strong> {{ $tipoProcesoTexto }}</li>
        <li><strong>Área:</strong> {{ $areaTexto }}</li>
        <li><strong>Firma de la cuenta:</strong> {{ $firmaTalCual }}</li>
        <li><strong>Asignación:</strong> {{ $operadoraNombre }}</li>
        <li><strong>Fecha y hora (America/Bogotá):</strong> {{ $fechaHoraBogota }}</li>
        <li><strong>IP:</strong> {{ $ip }}</li>
    </ul>
    @if ($adjuntosIncluidos)
        <p><strong>Archivos adjuntos</strong> (incluidos en este correo):</p>
    @else
        <p><strong>Archivos</strong> (no se adjuntaron porque superan el límite total de {{ config('radicacion.correo_centro_max_adjuntos_mb', 100) }} MB; están disponibles en el sistema):</p>
    @endif
    <ul>
        @forelse ($archivosLista as $a)
            <li>{{ $a['nombre_original'] }} — {{ $a['tamano_legible'] }} — {{ $a['tipo'] }} — SHA-256: {{ $a['sha256'] }}</li>
        @empty
            <li>Sin archivos.</li>
        @endforelse
    </ul>
</body>
</html>
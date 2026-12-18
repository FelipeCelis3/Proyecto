Llegó una nueva radicación enviada desde el portal del cliente.

Número de radicado: {{ $radicacion->numero }}
@if($abogadoNombre !== '')
Abogado: {{ $abogadoNombre }}
@endif
@if($abogadoCedula !== '')
Cédula del abogado: {{ $abogadoCedula }}
@endif
@if($abogadoTarjeta !== '')
Tarjeta profesional: {{ $abogadoTarjeta }}
@endif
Nombre del cliente: {{ $nombre }}
Cédula del cliente: {{ $cedula }}
Correo del cliente: {{ $correoPersona }}
@if($celular !== '')
Celular del cliente: {{ $celular }}
@endif
Tipo de proceso: {{ $tipoProcesoTexto }}
Área: {{ $areaTexto }}
Firma de la cuenta: {{ $firmaTalCual }}
Asignación: {{ $operadoraNombre }}
Fecha y hora (America/Bogotá): {{ $fechaHoraBogota }}
IP: {{ $ip }}

Archivos adjuntos (no se envían archivos por correo; se listan para referencia):
@forelse ($archivosLista as $a)
- {{ $a['nombre_original'] }} — {{ $a['tamano_legible'] }} — {{ $a['tipo'] }} — SHA-256: {{ $a['sha256'] }}
@empty
- Sin archivos.
@endforelse
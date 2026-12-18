<?php

namespace App\Mail;

use App\Models\Radicacion;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Services\RadicacionArchivoService;

class NuevaRadicacionCentroMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public bool $adjuntosIncluidos = true;

    /**
     * @param array<int, array<string, mixed>> $archivosLista
     */
    public function __construct(
        public Radicacion $radicacion,
        public string $nombre,
        public string $cedula,
        public string $correoPersona,
        public string $tipoProcesoTexto,
        public string $areaTexto,
        public string $firmaTalCual,
        public string $operadoraNombre,
        public string $fechaHoraBogota,
        public string $ip,
        public array $archivosLista,
        public string $abogadoNombre = '',
        public string $abogadoCedula = '',
        public string $abogadoTarjeta = '',
        public string $celular = '',
    ) {
        $maxBytes = (int) config('radicacion.correo_centro_max_adjuntos_mb', 100) * 1024 * 1024;
        $total = (int) $this->radicacion->archivos()->sum('tamano');
        $this->adjuntosIncluidos = $total <= $maxBytes;
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->adjuntosIncluidos) {
            return [];
        }

        return $this->radicacion->archivos
            ->map(fn ($archivo) => Attachment::fromStorageDisk(RadicacionArchivoService::DISCO, $archivo->ruta)
                ->as($archivo->nombre_original)
                ->withMime($archivo->mime ?: 'application/octet-stream'))
            ->all();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Llegó una nueva radicación — '.$this->radicacion->numero.' — '.$this->nombre,
            replyTo: [$this->correoPersona],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.radicacion_nueva_centro',
            text: 'emails.radicacion_nueva_centro_text',
        );
    }
}

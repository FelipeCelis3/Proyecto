<?php

namespace App\Exceptions;

use RuntimeException;

class RadicacionRecepcionException extends RuntimeException
{
    public function __construct(
        string $message,
        public int $status = 422,
        public array $errores = [],
        public ?string $motivo = null,
        public array $detalle = [],
    ) {
        parent::__construct($message);
    }

    public static function conEstado(
        string $mensaje,
        int $status,
        array $errores = [],
        ?string $motivo = null,
        array $detalle = [],
    ): self {
        return new self($mensaje, $status, $errores, $motivo, $detalle);
    }
}

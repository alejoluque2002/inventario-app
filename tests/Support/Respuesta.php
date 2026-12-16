<?php

namespace Tests\Support;

/** Respuesta HTTP de la aplicación bajo prueba. */
final class Respuesta
{
    public readonly ?array $json;

    /** @param array<string,string> $cabeceras nombres en minúsculas */
    public function __construct(
        public readonly int $estado,
        public readonly array $cabeceras,
        public readonly string $cuerpo
    ) {
        $datos = json_decode($cuerpo, true);
        $this->json = is_array($datos) ? $datos : null;
    }

    public function mensaje(): string
    {
        return (string) ($this->json['message'] ?? '');
    }
}

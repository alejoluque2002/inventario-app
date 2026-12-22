<?php

namespace Tests\Support;

/** Cliente HTTP con su propia cookie de sesión (un "navegador"). */
final class Cliente
{
    private string $cookies;

    public function __construct(private string $urlBase, string $directorio)
    {
        $this->cookies = $directorio . '/cookies-' . bin2hex(random_bytes(4)) . '.txt';
    }

    /** @param array<string,mixed>|string $datos */
    public function post(string $ruta, array|string $datos = [], bool $ajax = true): Respuesta
    {
        $cuerpo = is_string($datos) ? $datos : json_encode($datos);

        return $this->enviar('POST', $ruta, $cuerpo, $ajax);
    }

    /** @param array<string,mixed> $datos */
    public function put(string $ruta, array $datos = [], bool $ajax = true): Respuesta
    {
        return $this->enviar('PUT', $ruta, json_encode($datos), $ajax);
    }

    public function delete(string $ruta, bool $ajax = true): Respuesta
    {
        return $this->enviar('DELETE', $ruta, null, $ajax);
    }

    public function get(string $ruta, bool $ajax = true): Respuesta
    {
        return $this->enviar('GET', $ruta, null, $ajax);
    }

    private function enviar(string $metodo, string $ruta, ?string $cuerpo, bool $ajax): Respuesta
    {
        $cabeceras = [];
        $envio = ['Content-Type: application/json'];

        if ($ajax) {
            $envio[] = 'X-Requested-With: XMLHttpRequest';
        }

        $curl = curl_init($this->urlBase . $ruta);

        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST  => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $envio,
            CURLOPT_COOKIEJAR      => $this->cookies,
            CURLOPT_COOKIEFILE     => $this->cookies,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HEADERFUNCTION => function ($c, $linea) use (&$cabeceras) {
                $partes = explode(':', $linea, 2);

                if (count($partes) === 2) {
                    $cabeceras[strtolower(trim($partes[0]))] = trim($partes[1]);
                }

                return strlen($linea);
            },
        ]);

        if ($cuerpo !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $cuerpo);
        }

        $texto = curl_exec($curl);

        if ($texto === false) {
            $error = curl_error($curl);
            curl_close($curl);
            throw new \RuntimeException("Fallo HTTP en $metodo $ruta: $error");
        }

        $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return new Respuesta($estado, $cabeceras, (string) $texto);
    }
}

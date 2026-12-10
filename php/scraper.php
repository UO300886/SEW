<?php

declare(strict_types=1); // Comprobación estricta de tipos

/**
 * 05040-Scraper-Vuelta.php
 *
 * Scraper para obtener la clasificación de una etapa de La Vuelta.
 * Almacena la información en un archivo CSV.
 *
 * Versión 1.0 - 24/Noviembre/2026
 * Juan Manuel Cueva Lovelle
 * Versión 2.0 - 27/11/2026 - crispelayo
 * solucionados etapa 1, 3 y 21
 * 
 * 
 * Universidad de Oviedo
 */

class Corredor
{
    public function __construct(
        public string $puesto,
        public string $corredor,
        public string $dorsal,
        public string $equipo,
        public string $tiempo,
        public string $diferencia,
        public string $bonificacion,
        public string $penalizacion
    ) {
    }

    public function toArray(): array
    {
        return [
            $this->puesto,
            $this->corredor,
            $this->dorsal,
            $this->equipo,
            $this->tiempo,
            $this->diferencia,
            $this->bonificacion,
            $this->penalizacion,
        ];
    }

    public function __toString(): string
    {
        return sprintf(
            "%3s %-25s %-5s %-35s %-15s %-15s %-10s %-10s",
            $this->puesto,
            $this->corredor,
            $this->dorsal,
            $this->equipo,
            $this->tiempo,
            $this->diferencia,
            $this->bonificacion,
            $this->penalizacion
        );
    }
}

class ScraperVuelta
{
    private array $corredores = [];

    public function __construct(
        private string $url
    ) {
    }

    
    private function descargarHtml(): string
    {
        $context = stream_context_create([
            'http' => [
                'header' => "User-Agent: Mozilla/5.0\r\n",
                'timeout' => 30
            ]
        ]);

        $html = file_get_contents(
            $this->url,
            false,
            $context
        );

        if ($html === false) {
            throw new RuntimeException(
                'No se pudo descargar la página'
            );
        }

       /* echo "Tamaño HTML: " .
             strlen($html) .
             PHP_EOL;
*/
        return $html;
    }

    public function procesar(): array
    {
        $html = $this->descargarHtml();

        libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        $dom->loadHTML($html);

        $xpath = new DOMXPath($dom);

        $filas = $xpath->query(
            "//tr[contains(@class,'rankingTables__row')]"
        );

        foreach ($filas as $fila) {

            $columnas = $xpath->query(
                "./td",
                $fila
            );

            /* Aceptamos tablas de 7 columnas (contrarreloj) y de 9 columnas
            if ($columnas->length < 9) {
                continue;
            } */

            if ($columnas->length < 7) {
                continue;
            }

            $corredorNodo = $xpath->query(
                ".//*[contains(@class,'rankingTables__row__profile--name')]",
                $fila
            )->item(0);

            $corredor = $corredorNodo
                ? trim($corredorNodo->textContent)
                : '';

            $puesto = trim($columnas->item(0)->textContent);

            $dorsal = trim($columnas->item(3)->textContent);

            $equipo = trim(preg_replace('/\s+/',' ',$columnas->item(4)->textContent));

            $tiempo = trim(preg_replace('/\s+/',' ',$columnas->item(5)->textContent));
            $diferencia = trim(preg_replace('/\s+/',' ',$columnas->item(6)->textContent));

            /* Si solo hay 7 columnas, rellenamos bonificación y penalización con '0' */
            $bonificacion = ($columnas->length > 7)
                    ? trim(preg_replace('/\s+/', ' ', $columnas->item(7)->textContent))
                    : '0';

            $penalizacion = ($columnas->length > 8)
                    ? trim(preg_replace('/\s+/', ' ', $columnas->item(8)->textContent))
                    : '0';
          

            $this->corredores[] = new Corredor(
                $puesto,
                $corredor,
                $dorsal,
                $equipo,
                $tiempo,
                $diferencia,
                $bonificacion,
                $penalizacion
            );
        }
        /* Si la etapa no tiene clasificación publicada (ej. etapa-3), devolvemos un registro a '0' */
        if (empty($this->corredores)) {
            $this->corredores[] = new Corredor('0', 'Sin datos', '0', '', '0', '0', '0', '0');
        }

        return $this->corredores;
    }

    public function mostrar(int $limite = 15): void
    {
        echo PHP_EOL;
        echo "Primeros corredores" . PHP_EOL;
        echo str_repeat('-', 120) . PHP_EOL;

        foreach (
            array_slice(
                $this->corredores,
                0,
                $limite
            ) as $corredor
        ) {
            echo $corredor . PHP_EOL;
        }
    }

    public function guardarCsv(
        string $fichero
    ): void {

        $fp = fopen(
            $fichero,
            'w'
        );

        fputcsv(
            $fp,
            [
                'Puesto',
                'Corredor',
                'Dorsal',
                'Equipo',
                'Tiempo',
                'Diferencia',
                'Bonificacion',
                'Penalizacion'
            ],
            ';'
        );

        foreach (
            $this->corredores as $corredor
        ) {
            fputcsv(
                $fp,
                $corredor->toArray(),
                ';'
            );
        }

        fclose($fp);

        echo PHP_EOL;
        echo "CSV creado correctamente: "
            . $fichero
            . PHP_EOL;
    }
}
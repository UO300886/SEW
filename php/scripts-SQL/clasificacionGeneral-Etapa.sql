CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE lavuelta2026;

SELECT          c.dorsal,
                c.nombre AS ciclista,
                c.nacionalidad,
                e.nombre AS equipo,
                SUM(ce.tiempo_segundos - ce.bonificacion_segundos + ce.penalizacion_segundos) AS total_segundos,
                SEC_TO_TIME(SUM(ce.tiempo_segundos - ce.bonificacion_segundos + ce.penalizacion_segundos)) AS tiempo_total
            FROM clasificacion_etapa ce
            JOIN corredores c ON ce.dorsal = c.dorsal
            JOIN equipos e ON c.id_equipo = e.id_equipo
            WHERE ce.etapa <= ?
              AND c.dorsal NOT IN (
                  SELECT dorsal FROM abandonos WHERE etapa_abandono <= ?
              )
            GROUP BY c.dorsal, c.nombre, c.nacionalidad, e.nombre
            ORDER BY total_segundos ASC;

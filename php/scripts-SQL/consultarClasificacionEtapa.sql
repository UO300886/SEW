-- Base de datos LaVuelta2026
-- Consulta la clasificación individual de una etapa concreta
-- v1 - B. Cristina Pelayo García-Bustelo

SELECT 
    ce.posicion,
    c.dorsal,
    c.nombre AS ciclista,
    c.nacionalidad,
    e.nombre AS equipo,
    SEC_TO_TIME(ce.tiempo_segundos) AS tiempo
FROM clasificacion_etapa ce
JOIN corredores c ON ce.dorsal = c.dorsal
JOIN equipos e ON c.id_equipo = e.id_equipo
WHERE ce.etapa = ?
ORDER BY ce.posicion ASC;

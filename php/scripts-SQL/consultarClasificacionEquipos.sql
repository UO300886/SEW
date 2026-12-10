-- Base de datos LaVuelta2026
-- Consulta los tiempos por etapa y equipo hasta una etapa concreta (excluyendo abandonos)
-- v1 - B. Cristina Pelayo García-Bustelo

SELECT 
    ce.etapa,
    e.id_equipo,
    e.codigo_uci,
    e.nombre AS equipo,
    ce.tiempo_segundos
FROM clasificacion_etapa ce
JOIN corredores c ON ce.dorsal = c.dorsal
JOIN equipos e ON c.id_equipo = e.id_equipo
WHERE ce.etapa <= ?
  AND c.dorsal NOT IN (
      SELECT dorsal FROM abandonos WHERE etapa_abandono <= ce.etapa
  )
ORDER BY ce.etapa ASC, e.id_equipo ASC, ce.tiempo_segundos ASC;

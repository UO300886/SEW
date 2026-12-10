-- Base de datos LaVuelta2026
-- Consulta la salida, llegada y fecha de una etapa concreta
-- v1 - B. Cristina Pelayo García-Bustelo

SELECT salida, llegada, fecha 
FROM etapas
WHERE etapa = ?;

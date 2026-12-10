-- Base de datos LaVuelta2026
-- Consulta el número de la última etapa que tiene clasificaciones cargadas
-- v1 - B. Cristina Pelayo García-Bustelo

SELECT MAX(etapa) AS ultima
FROM clasificacion_etapa;

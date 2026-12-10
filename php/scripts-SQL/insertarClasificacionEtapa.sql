-- Base de datos LaVuelta2026
-- Sentencia preparada para insertar la clasificación de un corredor en una etapa
-- v1 - B. Cristina Pelayo García-Bustelo

INSERT INTO clasificacion_etapa (etapa, dorsal, posicion, tiempo_segundos, bonificacion_segundos, penalizacion_segundos)
VALUES (?, ?, ?, ?, ?, ?);

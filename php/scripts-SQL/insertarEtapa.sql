-- Base de datos LaVuelta2026
-- Sentencia preparada para insertar una etapa desde etapas.csv
-- v1 - B. Cristina Pelayo García-Bustelo

INSERT INTO etapas (etapa, fecha, salida, llegada, kilometros)
VALUES (?, ?, ?, ?, ?);

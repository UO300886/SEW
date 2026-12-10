-- Base de datos LaVuelta2026
-- Sentencia preparada para insertar un corredor desde lavuelta.json
-- v1 - B. Cristina Pelayo García-Bustelo

INSERT INTO corredores (dorsal, nombre, nacionalidad, id_equipo)
VALUES (?, ?, ?, ?);

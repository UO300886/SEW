-- Base de datos LaVuelta2026
-- Sentencia preparada para insertar un equipo desde lavuelta.json
-- v1 - B. Cristina Pelayo García-Bustelo

INSERT INTO equipos (id_equipo, codigo_uci, nombre)
VALUES (?, ?, ?);

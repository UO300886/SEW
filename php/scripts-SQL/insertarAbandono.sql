-- Base de datos LaVuelta2026
-- Sentencia preparada para insertar un abandono desde abandonos.xml
-- v1 - B. Cristina Pelayo García-Bustelo

INSERT INTO abandonos (dorsal, etapa_abandono, motivo)
VALUES (?, ?, ?);

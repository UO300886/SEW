-- Base de datos LaVuelta2026
-- Vacía el contenido de todas las tablas manteniendo su estructura
-- v1 - B. Cristina Pelayo García-Bustelo

USE lavuelta2026;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE clasificacion_etapa;
TRUNCATE TABLE abandonos;
TRUNCATE TABLE corredores;
TRUNCATE TABLE etapas;
TRUNCATE TABLE equipos;

SET FOREIGN_KEY_CHECKS = 1;

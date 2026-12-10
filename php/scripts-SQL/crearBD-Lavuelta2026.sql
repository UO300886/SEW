-- Base de datos LaVuelta2026
-- Crea la Base de datos y la estructura de las tablas
-- v1 - B. Cristina Pelayo García-Bustelo
CREATE DATABASE IF NOT EXISTS lavuelta2026
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE lavuelta2026;

-- Tabla EQUIPOS (1 equipo tiene 1..N corredores)
CREATE TABLE equipos (
    id_equipo SMALLINT NOT NULL,
    codigo_uci CHAR(3) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    CONSTRAINT pk_equipos PRIMARY KEY (id_equipo),
    CONSTRAINT uq_equipos_codigo UNIQUE (codigo_uci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla CORREDORES (1 corredor pertenece a 1 único equipo)
CREATE TABLE corredores (
    dorsal SMALLINT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    nacionalidad CHAR(3) NOT NULL,
    id_equipo SMALLINT NOT NULL,
    CONSTRAINT pk_corredores PRIMARY KEY (dorsal),
    CONSTRAINT fk_corredores_equipos
        FOREIGN KEY (id_equipo)
        REFERENCES equipos (id_equipo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla ETAPAS (Las 21 etapas de la carrera)
CREATE TABLE etapas (
    etapa TINYINT NOT NULL,
    fecha DATE NOT NULL,
    salida VARCHAR(100) NOT NULL,
    llegada VARCHAR(100) NOT NULL,
    kilometros DECIMAL(6,2) NOT NULL,
    CONSTRAINT pk_etapas PRIMARY KEY (etapa),
    CONSTRAINT chk_etapa_rango CHECK (etapa BETWEEN 1 AND 21)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Relación N:M CLASIFICACION_ETAPA (Posición y tiempo de cada corredor en cada etapa)
CREATE TABLE clasificacion_etapa (
    etapa TINYINT NOT NULL,
    dorsal SMALLINT NOT NULL,
    posicion SMALLINT NOT NULL,
    tiempo_segundos INT NOT NULL,
    bonificacion_segundos INT NOT NULL DEFAULT 0,
    penalizacion_segundos INT NOT NULL DEFAULT 0,
    CONSTRAINT pk_clasificacion_etapa PRIMARY KEY (etapa, dorsal),
    -- CONSTRAINT uq_etapa_posicion UNIQUE (etapa, posicion), en ciclismo 2 corredores pueden tener la misma posicion
    CONSTRAINT fk_clasificacion_etapas
        FOREIGN KEY (etapa)
        REFERENCES etapas (etapa)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_clasificacion_corredores
        FOREIGN KEY (dorsal)
        REFERENCES corredores (dorsal)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla ABANDONOS (Un corredor puede abandonar como máximo en 1 etapa)
CREATE TABLE abandonos (
    dorsal SMALLINT NOT NULL,
    etapa_abandono TINYINT NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    CONSTRAINT pk_abandonos PRIMARY KEY (dorsal),
    CONSTRAINT fk_abandonos_corredores
        FOREIGN KEY (dorsal)
        REFERENCES corredores (dorsal)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_abandonos_etapas
        FOREIGN KEY (etapa_abandono)
        REFERENCES etapas (etapa)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

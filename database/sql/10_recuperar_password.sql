-- ============================================================
--  OBRA CONTROL · 10_recuperar_password.sql
--  Tabla para "¿Olvidaste tu contraseña?".
--
--  Laravel guarda aquí un token (encriptado) por correo. El enlace que
--  llega al correo trae ese token; vence a los 60 minutos
--  (config/auth.php → passwords.users.expire) y se borra al usarse.
--
--  El nombre de la tabla y de sus columnas son los que espera Laravel
--  (por eso no lleva el prefijo t_ ni se llama "correo").
-- ============================================================

USE obracontrol;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email      VARCHAR(100) NOT NULL,
    token      VARCHAR(255) NOT NULL,
    created_at TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

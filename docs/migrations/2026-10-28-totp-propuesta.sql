-- 2FA opcional con aplicación autenticadora (TOTP).
-- Aplicada a la base local el 28 de octubre de 2026 con autorización del usuario.
-- No se ejecuta automáticamente en otros entornos.
-- La llave de cifrado de los secretos TOTP se configurará fuera del código.

ALTER TABLE configuracion
    ADD COLUMN totp_disponible TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE usuarios
    ADD COLUMN totp_habilitado TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN totp_secreto_cifrado VARBINARY(512) NULL,
    ADD COLUMN totp_confirmado_en DATETIME NULL;

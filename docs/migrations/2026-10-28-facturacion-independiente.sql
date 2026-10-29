-- Migración para emisión de ventas reales fuera de un turno de caja.
-- Aplicada a la base local el 28 de octubre de 2026 con autorización del usuario.
-- No se ejecuta automáticamente en otros entornos.

-- Una venta del POS conserva su sesión de caja. Solo una venta externa puede
-- tener caja_sesion_id NULL. La clave foránea existente admite valores NULL.
ALTER TABLE ventas
    MODIFY COLUMN caja_sesion_id INT(11) NULL,
    ADD COLUMN origen ENUM('POS', 'EXTERNA') NOT NULL DEFAULT 'POS' AFTER caja_sesion_id;

-- Permisos específicos activados por el administrador para cada usuario.
-- La ausencia de una fila equivale a permiso denegado.
CREATE TABLE usuario_permisos (
    usuario_id INT(11) NOT NULL,
    permiso VARCHAR(64) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 0,
    actualizado_por INT(11) NULL,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id, permiso),
    CONSTRAINT fk_usuario_permisos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_usuario_permisos_actualizado_por FOREIGN KEY (actualizado_por) REFERENCES usuarios(id)
);

-- Permisos previstos por la aplicación:
-- facturacion.emitir_externa
-- facturacion.anular

-- Migración manual: recepción y notificaciones de webhooks de facturación.
-- Ejecutar primero en una base de pruebas con datos ficticios. No ejecutar por
-- el endpoint web ni incluirla en un paquete de despliegue.

CREATE TABLE notificaciones_facturacion (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fingerprint CHAR(64) NOT NULL,
    venta_id INT NULL,
    evento VARCHAR(64) NOT NULL,
    tipo_documento CHAR(2) NOT NULL,
    documento_externo_id BIGINT UNSIGNED NOT NULL,
    sunat_estado VARCHAR(40) NOT NULL,
    sunat_codigo VARCHAR(50) NULL,
    mensaje VARCHAR(1000) NOT NULL,
    recibida_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    leida_en DATETIME NULL,
    UNIQUE KEY uq_notificacion_fingerprint (fingerprint),
    KEY idx_notificacion_pendiente (leida_en, recibida_en),
    KEY idx_notificacion_documento (tipo_documento, documento_externo_id),
    CONSTRAINT fk_notificacion_venta FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

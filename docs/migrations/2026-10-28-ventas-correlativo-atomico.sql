-- Migración manual: correlativos atómicos y únicos para ventas.
-- NO ejecutar directamente en producción ni contra datos reales sin una copia
-- de respaldo verificada y una prueba previa con datos ficticios.
-- Requiere MySQL 5.7.6 o superior e InnoDB.

-- 1. Diagnóstico: la API es la fuente de verdad para facturas y boletas.
-- Si esta consulta devuelve filas, conciliar esos vínculos manualmente; esta
-- migración no modifica ni desvincula comprobantes históricos.
SELECT sunat_external_id, COUNT(*) AS duplicados
FROM ventas
WHERE sunat_external_id IS NOT NULL
GROUP BY sunat_external_id
HAVING COUNT(*) > 1;

-- 2. La tabla mantiene un contador por serie bajo bloqueo de fila.
CREATE TABLE venta_correlativos (
    serie VARCHAR(10) NOT NULL,
    ultimo BIGINT UNSIGNED NOT NULL DEFAULT 0,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (serie)
) ENGINE=InnoDB;

-- 3. Inicializar cada contador sin exponer ni modificar ventas existentes.
INSERT INTO venta_correlativos (serie, ultimo)
SELECT COALESCE(serie, 'TICKET'), MAX(CAST(correlativo AS UNSIGNED))
FROM ventas
GROUP BY COALESCE(serie, 'TICKET')
ON DUPLICATE KEY UPDATE ultimo = GREATEST(ultimo, VALUES(ultimo));

-- El cliente envía Idempotency-Key por venta a la API para que los reintentos
-- devuelvan el mismo comprobante oficial. La tabla anterior evita duplicados
-- de correlativos locales en nuevas ventas, incluso para tickets sin serie.

-- Rollback: solo antes de registrar nuevas ventas usando este mecanismo.
-- DROP TABLE venta_correlativos;

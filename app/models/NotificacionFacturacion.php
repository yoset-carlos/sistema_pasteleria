<?php

class NotificacionFacturacion extends Model
{
    public function registrar(array $evento, ?int $ventaId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO notificaciones_facturacion
             (fingerprint, venta_id, evento, tipo_documento, documento_externo_id, sunat_estado, sunat_codigo, mensaje)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $evento['fingerprint'], $ventaId, $evento['evento'], $evento['tipo'],
            $evento['documento_id'], $evento['estado'], $evento['codigo'], $evento['mensaje'],
        ]);
        return $stmt->rowCount() === 1;
    }

    public function contarPendientes(): int
    {
        try {
            return (int)$this->db->query('SELECT COUNT(*) FROM notificaciones_facturacion WHERE leida_en IS NULL')->fetchColumn();
        } catch (Throwable $e) {
            // La interfaz sigue disponible antes de aplicar la migración.
            return 0;
        }
    }

    public function ultimoId(): int
    {
        try {
            return (int)$this->db->query('SELECT COALESCE(MAX(id), 0) FROM notificaciones_facturacion')->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function nuevasDesde(int $ultimoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.id, n.evento, n.tipo_documento, n.sunat_estado, n.venta_id,
                    v.sunat_estado AS venta_sunat_estado, v.serie, v.correlativo
             FROM notificaciones_facturacion n
             LEFT JOIN ventas v ON v.id = n.venta_id
             WHERE n.id > ?
             ORDER BY n.id ASC
             LIMIT 20'
        );
        $stmt->execute([$ultimoId]);
        return $stmt->fetchAll();
    }

    public function listar(): array
    {
        $stmt = $this->db->query(
            'SELECT n.*, v.tipo_comprobante, v.serie, v.correlativo, v.sunat_estado AS venta_sunat_estado,
                    (SELECT MAX(n2.id) FROM notificaciones_facturacion n2
                     WHERE n2.tipo_documento = n.tipo_documento AND n2.documento_externo_id = n.documento_externo_id) AS ultimo_id
             FROM notificaciones_facturacion n
             LEFT JOIN ventas v ON v.id = n.venta_id
             ORDER BY n.recibida_en DESC, n.id DESC
             LIMIT 100'
        );
        return $stmt->fetchAll();
    }

    public function marcarLeida(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE notificaciones_facturacion SET leida_en = COALESCE(leida_en, NOW()) WHERE id = ?');
        return $stmt->execute([$id]);
    }
}

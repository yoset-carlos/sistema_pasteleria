<?php
// app/models/Configuracion.php

class Configuracion extends Model {

    public function get() {
        $stmt = $this->db->query("SELECT * FROM configuracion LIMIT 1");
        return $stmt->fetch();
    }

    public function update($data) {
        // Asumiendo que siempre editamos el ID 1
        $sql = "UPDATE configuracion SET 
                empresa_nombre = :empresa_nombre,
                ruc = :ruc,
                direccion = :direccion,
                telefono = :telefono,
                email = :email,
                igv_porcentaje = :igv_porcentaje,
                impuesto_incluido = :impuesto_incluido,
                sunat_api_url = :sunat_api_url,
                sunat_api_key = :sunat_api_key,
                sunat_api_secret = :sunat_api_secret";

        // La columna de Factiliza fue agregada después de la creación inicial
        // de la tabla. No debe impedir guardar el resto de la configuración
        // mientras una instalación antigua aún no tenga esa migración.
        $params = $data;
        if ($this->hasColumn('factiliza_api_token')) {
            $sql .= ", factiliza_api_token = :factiliza_api_token";
        } else {
            unset($params['factiliza_api_token']);
        }
        
        // Agregar logo solo si se subió
        if (isset($data['logo_path'])) {
            $sql .= ", logo_path = :logo_path";
        }

        $sql .= " WHERE id = 1";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    private function hasColumn($column) {
        // MariaDB no permite parámetros PDO en SHOW COLUMNS ... LIKE.
        // El método solo recibe nombres internos, no valores del usuario.
        $allowedColumns = ['factiliza_api_token'];
        if (!in_array($column, $allowedColumns, true)) {
            return false;
        }

        $stmt = $this->db->query("SHOW COLUMNS FROM configuracion LIKE 'factiliza_api_token'");
        return (bool) $stmt->fetch();
    }
}

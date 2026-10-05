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
                sunat_api_secret = :sunat_api_secret,
                factiliza_api_token = :factiliza_api_token";
        
        // Agregar logo solo si se subió
        if (isset($data['logo_path'])) {
            $sql .= ", logo_path = :logo_path";
        }

        $sql .= " WHERE id = 1";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
}

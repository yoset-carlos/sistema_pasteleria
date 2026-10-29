<?php
// app/core/FactilizaService.php

class FactilizaService {
    private $apiUrl;
    private $apiToken;

    public function __construct() {
        $token = null;
        try {
            if (class_exists('Database')) {
                $db = Database::getInstance();
                $stmt = $db->query("SELECT factiliza_api_token FROM configuracion LIMIT 1");
                $config = $stmt->fetch();
                if ($config) {
                    $token = $config->factiliza_api_token ?? null;
                }
            }
        } catch (\Exception $e) {
            // Fallback
        }
        
        $this->apiUrl = defined('FACTILIZA_API_URL') ? FACTILIZA_API_URL : 'https://api.factiliza.com/v1';
        // Nunca incluir un token de API de respaldo en el código publicado.
        $this->apiToken = $token ?: (defined('FACTILIZA_API_TOKEN') ? FACTILIZA_API_TOKEN : '');
    }

    /**
     * Consulta un DNI en Factiliza
     */
    public function consultarDni($dni) {
        return $this->makeRequest('GET', "/dni/info/{$dni}");
    }

    /**
     * Consulta un RUC en Factiliza
     */
    public function consultarRuc($ruc) {
        return $this->makeRequest('GET', "/ruc/info/{$ruc}");
    }

    private function makeRequest($method, $endpoint, $data = []) {
        if (empty($this->apiToken)) {
            return [
                'success' => false,
                'message' => 'Token de API Factiliza no configurado'
            ];
        }

        $curl = curl_init();
        $url = rtrim($this->apiUrl, '/') . $endpoint;

        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiToken
        ];

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if ($method === 'POST' || $method === 'PUT') {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
        }

        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($err) {
            return [
                'success' => false,
                'message' => 'Error de conexión: ' . $err
            ];
        }

        $decoded = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Factiliza Error: Respuesta JSON inválida - " . substr($response, 0, 100));
            return [
                'success' => false,
                'message' => 'Respuesta inválida de la API'
            ];
        }

        // Normalización de datos para DNI (Factiliza a veces usa nombres diferentes)
        if (isset($decoded['data']) && is_array($decoded['data'])) {
            $data = &$decoded['data'];
            
            // Si es DNI y tiene campos cortos, mapearlos a largos si faltan
            if ($endpoint && strpos($endpoint, '/dni/') !== false) {
                if (!isset($data['apellido_paterno']) && isset($data['paterno'])) $data['apellido_paterno'] = $data['paterno'];
                if (!isset($data['apellido_materno']) && isset($data['materno'])) $data['apellido_materno'] = $data['materno'];
                if (!isset($data['nombres']) && isset($data['nombre'])) $data['nombres'] = $data['nombre'];
                
                // Asegurar nombre_completo
                if (!isset($data['nombre_completo'])) {
                    $data['nombre_completo'] = trim(($data['nombres'] ?? '') . ' ' . ($data['apellido_paterno'] ?? '') . ' ' . ($data['apellido_materno'] ?? ''));
                }
            }
        }

        // Factiliza devuelve status 200 en el JSON si fue exitoso
        $success = (isset($decoded['status']) && $decoded['status'] == 200) || (isset($decoded['success']) && $decoded['success']);
        
        return [
            'success' => $success,
            'data' => $decoded['data'] ?? null,
            'message' => $decoded['message'] ?? ($success ? 'OK' : 'Error en la consulta')
        ];
    }
}

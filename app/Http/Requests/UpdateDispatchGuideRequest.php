<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDispatchGuideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'destinatario_id' => 'sometimes|exists:clients,id',
            'fecha_emision' => 'sometimes|date',
            'version' => 'nullable|string|max:10',

            // Datos del envío
            'cod_traslado' => 'sometimes|string|max:2',
            'des_traslado' => 'nullable|string|max:250',
            'mod_traslado' => 'sometimes|string|in:01,02',
            'fecha_traslado' => 'sometimes|date|after_or_equal:fecha_emision',
            'peso_total' => 'sometimes|numeric|min:0.001',
            'und_peso_total' => 'sometimes|string|max:3',
            'num_bultos' => 'sometimes|integer|min:1',

            // Direcciones - Soporte para formato nested y plano
            'partida' => 'sometimes|array',
            'partida.ubigeo' => 'required_with:partida|string|size:6',
            'partida.direccion' => 'required_with:partida|string|max:255',
            'partida.ruc' => 'nullable|string|max:11',
            'partida.cod_local' => 'nullable|string|max:10',

            'llegada' => 'sometimes|array',
            'llegada.ubigeo' => 'required_with:llegada|string|size:6',
            'llegada.direccion' => 'required_with:llegada|string|max:255',
            'llegada.ruc' => 'nullable|string|max:11',
            'llegada.cod_local' => 'nullable|string|max:10',

            // Formato plano (legacy)
            'partida_ubigeo' => 'sometimes|string|size:6',
            'partida_direccion' => 'sometimes|string|max:255',
            'partida_ruc' => 'nullable|string|max:11',
            'partida_cod_local' => 'nullable|string|max:10',

            'llegada_ubigeo' => 'sometimes|string|size:6',
            'llegada_direccion' => 'sometimes|string|max:255',
            'llegada_ruc' => 'nullable|string|max:11',
            'llegada_cod_local' => 'nullable|string|max:10',

            // Transportista (si es transporte público)
            'transportista_tipo_doc' => 'nullable|string|max:1',
            'transportista_num_doc' => 'nullable|string|max:15',
            'transportista_razon_social' => 'nullable|string|max:255',
            'transportista_nro_mtc' => 'nullable|string|max:15',

            // Conductor (si es transporte privado)
            'conductor_tipo' => 'nullable|string|in:Principal,Secundario',
            'conductor_tipo_doc' => 'nullable|string|max:1',
            'conductor_num_doc' => 'nullable|string|max:15',
            'conductor_licencia' => 'nullable|string|max:15',
            'conductor_nombres' => 'nullable|string|max:100',
            'conductor_apellidos' => 'nullable|string|max:100',

            // Vehículo principal
            'vehiculo_placa' => 'nullable|string|max:10',

            // Vehículos secundarios
            'vehiculos_secundarios' => 'nullable|array',
            'vehiculos_secundarios.*.placa' => 'required_with:vehiculos_secundarios|string|max:10',

            // Indicadores especiales (M1L, etc.)
            'indicadores' => 'nullable|array',
            'indicadores.*' => 'string|max:50',

            // Detalles de productos
            'detalles' => 'sometimes|array|min:1',
            'detalles.*.cantidad' => 'required_with:detalles|numeric|min:0.001',
            'detalles.*.unidad' => 'required_with:detalles|string|max:3',
            'detalles.*.descripcion' => 'required_with:detalles|string|max:500',
            'detalles.*.codigo' => 'required_with:detalles|string|max:50',
            'detalles.*.peso_total' => 'nullable|numeric|min:0',

            // Observaciones
            'observaciones' => 'nullable|string|max:1000',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $modTraslado = $this->input('mod_traslado');

            // Solo validar transporte si se está cambiando la modalidad
            if ($modTraslado === null) {
                return;
            }

            if ($modTraslado === '01') { // Transporte público
                if ($this->has('transportista_tipo_doc') || $this->has('transportista_num_doc') || $this->has('transportista_razon_social')) {
                    if (!$this->input('transportista_tipo_doc')) {
                        $validator->errors()->add('transportista_tipo_doc', 'El tipo de documento del transportista es requerido para transporte público.');
                    }
                    if (!$this->input('transportista_num_doc')) {
                        $validator->errors()->add('transportista_num_doc', 'El número de documento del transportista es requerido para transporte público.');
                    }
                    if (!$this->input('transportista_razon_social')) {
                        $validator->errors()->add('transportista_razon_social', 'La razón social del transportista es requerida para transporte público.');
                    }
                }
            } elseif ($modTraslado === '02') { // Transporte privado
                $indicadores = $this->input('indicadores', []);
                $esM1L = is_array($indicadores) && in_array('SUNAT_Envio_IndicadorTrasladoVehiculoM1L', $indicadores);

                if ($this->input('cod_traslado') !== '04' && !$esM1L) {
                    if ($this->has('conductor_tipo_doc') || $this->has('conductor_num_doc') || $this->has('vehiculo_placa')) {
                        if (!$this->input('conductor_tipo_doc')) {
                            $validator->errors()->add('conductor_tipo_doc', 'El tipo de documento del conductor es requerido para transporte privado.');
                        }
                        if (!$this->input('conductor_num_doc')) {
                            $validator->errors()->add('conductor_num_doc', 'El número de documento del conductor es requerido para transporte privado.');
                        }
                        if (!$this->input('conductor_licencia')) {
                            $validator->errors()->add('conductor_licencia', 'La licencia del conductor es requerida para transporte privado.');
                        }
                        if (!$this->input('conductor_nombres')) {
                            $validator->errors()->add('conductor_nombres', 'Los nombres del conductor son requeridos para transporte privado.');
                        }
                        if (!$this->input('conductor_apellidos')) {
                            $validator->errors()->add('conductor_apellidos', 'Los apellidos del conductor son requeridos para transporte privado.');
                        }
                        if (!$this->input('vehiculo_placa')) {
                            $validator->errors()->add('vehiculo_placa', 'La placa del vehículo es requerida.');
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'destinatario_id.exists' => 'El destinatario seleccionado no existe.',
            'fecha_emision.date' => 'La fecha de emisión debe ser una fecha válida.',
            'mod_traslado.in' => 'La modalidad de traslado debe ser válida (01=Transporte público, 02=Transporte privado).',
            'fecha_traslado.after_or_equal' => 'La fecha de traslado debe ser igual o posterior a la fecha de emisión.',
            'peso_total.min' => 'El peso total debe ser mayor a 0.',
            'num_bultos.min' => 'El número de bultos debe ser mayor a 0.',
            'detalles.min' => 'Debe incluir al menos un detalle.',
            'detalles.*.cantidad.min' => 'La cantidad debe ser mayor a 0.',
            'conductor_tipo.in' => 'El tipo de conductor debe ser Principal o Secundario.',
            'observaciones.max' => 'Las observaciones no pueden exceder 1000 caracteres.',
        ];
    }
}

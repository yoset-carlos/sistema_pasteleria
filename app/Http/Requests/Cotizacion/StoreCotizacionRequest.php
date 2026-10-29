<?php

namespace App\Http\Requests\Cotizacion;

use Illuminate\Foundation\Http\FormRequest;

class StoreCotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Empresa y Sucursal (requeridos)
            'company_id' => 'required|exists:companies,id',
            'branch_id' => 'required|exists:branches,id',

            // Serie y configuración
            'serie' => 'required|string|size:4',
            'fecha_emision' => 'required|date',
            'dias_validez' => 'nullable|integer|min:1|max:365',
            'moneda' => 'nullable|string|in:PEN,USD',
            'tipo_operacion' => 'nullable|string|max:4',

            // Forma de pago
            'forma_pago_tipo' => 'nullable|string|in:Contado,Credito',
            'forma_pago_cuotas' => 'nullable|array|required_if:forma_pago_tipo,Credito',
            'forma_pago_cuotas.*.moneda' => 'required_with:forma_pago_cuotas|string|in:PEN,USD',
            'forma_pago_cuotas.*.monto' => 'required_with:forma_pago_cuotas|numeric|min:0.01',
            'forma_pago_cuotas.*.fecha_pago' => 'required_with:forma_pago_cuotas|date',

            // Cliente
            'client' => 'required|array',
            'client.tipo_documento' => 'required|string|in:0,1,4,6,7,A,B,C,D,E',
            'client.numero_documento' => 'required|string|max:15',
            'client.razon_social' => 'required|string|max:255',
            'client.nombre_comercial' => 'nullable|string|max:255',
            'client.direccion' => 'nullable|string|max:255',
            'client.ubigeo' => 'nullable|string|max:6',
            'client.distrito' => 'nullable|string|max:100',
            'client.provincia' => 'nullable|string|max:100',
            'client.departamento' => 'nullable|string|max:100',
            'client.telefono' => 'nullable|string|max:20',
            'client.email' => 'nullable|email|max:100',

            // Detalles (igual que factura)
            'detalles' => 'required|array|min:1',
            'detalles.*.codigo' => 'nullable|string|max:50',
            'detalles.*.descripcion' => 'required|string|max:500',
            'detalles.*.unidad' => 'required|string|max:10',
            'detalles.*.cantidad' => 'required|numeric|min:0.0001',

            // Precios (uno de los dos)
            'detalles.*.mto_valor_unitario' => 'nullable|numeric|min:0',
            'detalles.*.mto_precio_unitario' => 'nullable|numeric|min:0',
            'detalles.*.mto_valor_gratuito' => 'nullable|numeric|min:0',

            // IGV
            'detalles.*.tip_afe_igv' => 'nullable|string|in:10,11,12,13,14,15,16,17,20,21,30,31,32,33,34,35,36,37,40',
            'detalles.*.porcentaje_igv' => 'nullable|numeric|min:0|max:100',

            // ISC
            'detalles.*.tip_sis_isc' => 'nullable|string|in:01,02,03',
            'detalles.*.porcentaje_isc' => 'nullable|numeric|min:0|max:100',

            // ICBPER
            'detalles.*.factor_icbper' => 'nullable|numeric|min:0',

            // IVAP
            'detalles.*.porcentaje_ivap' => 'nullable|numeric|min:0|max:100',

            // Código producto SUNAT
            'detalles.*.codigo_producto_sunat' => 'nullable|string|max:50',

            // Descuentos por línea
            'detalles.*.descuentos' => 'nullable|array',
            'detalles.*.descuentos.*.cod_tipo' => 'nullable|string|max:5',
            'detalles.*.descuentos.*.factor' => 'nullable|numeric|min:0|max:1',
            'detalles.*.descuentos.*.monto' => 'nullable|numeric|min:0',
            'detalles.*.descuentos.*.monto_base' => 'nullable|numeric|min:0',

            // Descuentos globales
            'descuentos' => 'nullable|array',
            'descuentos.*.cod_tipo' => 'nullable|string|max:5',
            'descuentos.*.factor' => 'nullable|numeric|min:0|max:1',
            'descuentos.*.monto' => 'nullable|numeric|min:0',
            'descuentos.*.monto_base' => 'nullable|numeric|min:0',

            // Leyendas
            'leyendas' => 'nullable|array',
            'leyendas.*.code' => 'nullable|string|max:10',
            'leyendas.*.value' => 'nullable|string',

            // Datos adicionales
            'datos_adicionales' => 'nullable|array',

            // Campos específicos de cotización
            'condiciones' => 'nullable|string|max:2000',
            'notas' => 'nullable|string|max:2000',
            'contacto_cliente' => 'nullable|string|max:100',
            'telefono_contacto' => 'nullable|string|max:20',
            'email_contacto' => 'nullable|email|max:100',
            'observaciones' => 'nullable|string|max:1000',

            // Auditoría
            'usuario_creacion' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'company_id.exists' => 'La empresa seleccionada no existe.',
            'branch_id.exists' => 'La sucursal seleccionada no existe.',
            'serie.required' => 'La serie es obligatoria.',
            'serie.size' => 'La serie debe tener exactamente 4 caracteres.',
            'fecha_emision.required' => 'La fecha de emisión es obligatoria.',
            'dias_validez.min' => 'Los días de validez deben ser al menos 1.',
            'dias_validez.max' => 'Los días de validez no pueden exceder 365.',
            'client.required' => 'Los datos del cliente son obligatorios.',
            'client.tipo_documento.required' => 'El tipo de documento del cliente es obligatorio.',
            'client.numero_documento.required' => 'El número de documento del cliente es obligatorio.',
            'client.razon_social.required' => 'La razón social del cliente es obligatoria.',
            'detalles.required' => 'Debe incluir al menos un detalle/producto.',
            'detalles.min' => 'Debe incluir al menos un detalle/producto.',
            'detalles.*.descripcion.required' => 'La descripción del producto es obligatoria.',
            'detalles.*.unidad.required' => 'La unidad de medida es obligatoria.',
            'detalles.*.cantidad.required' => 'La cantidad es obligatoria.',
            'detalles.*.cantidad.min' => 'La cantidad debe ser mayor a 0.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dias_validez' => $this->input('dias_validez', 15),
            'moneda' => $this->input('moneda', 'PEN'),
            'tipo_operacion' => $this->input('tipo_operacion', '0101'),
            'forma_pago_tipo' => $this->input('forma_pago_tipo', 'Contado'),
        ]);
    }
}

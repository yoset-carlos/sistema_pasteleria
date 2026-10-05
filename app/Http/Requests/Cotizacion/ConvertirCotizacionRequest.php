<?php

namespace App\Http\Requests\Cotizacion;

use Illuminate\Foundation\Http\FormRequest;

class ConvertirCotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Tipo de documento destino: 01 = Factura, 03 = Boleta
            'tipo_documento' => 'required|string|in:01,03',

            // Serie del documento destino
            'serie' => [
                'required',
                'string',
                'size:4',
                function ($attribute, $value, $fail) {
                    $tipoDoc = $this->input('tipo_documento');
                    if ($tipoDoc === '01' && !str_starts_with($value, 'F')) {
                        $fail('Para facturas, la serie debe comenzar con F (ej: F001).');
                    }
                    if ($tipoDoc === '03' && !str_starts_with($value, 'B')) {
                        $fail('Para boletas, la serie debe comenzar con B (ej: B001).');
                    }
                },
            ],

            // Fecha de emisión (opcional, default: hoy)
            'fecha_emision' => 'nullable|date',

            // Si enviar automáticamente a SUNAT
            'enviar_sunat' => 'nullable|boolean',

            // Forma de pago (puede cambiar respecto a la cotización)
            'forma_pago_tipo' => 'nullable|string|in:Contado,Credito',

            // Cuotas para crédito
            'forma_pago_cuotas' => 'nullable|array|required_if:forma_pago_tipo,Credito',
            'forma_pago_cuotas.*.moneda' => 'required_with:forma_pago_cuotas|string|in:PEN,USD',
            'forma_pago_cuotas.*.monto' => 'required_with:forma_pago_cuotas|numeric|min:0.01',
            'forma_pago_cuotas.*.fecha_pago' => 'required_with:forma_pago_cuotas|date|after:today',

            // Medios de pago
            'medios_pago' => 'nullable|array',
            'medios_pago.*.tipo' => 'required|string|max:10',
            'medios_pago.*.monto' => 'required|numeric|min:0.01',
            'medios_pago.*.referencia' => 'nullable|string|max:100',

            // Bancarización (formato antiguo, opcional)
            'bancarizacion' => 'nullable|array',
            'bancarizacion.medio_pago' => 'required_with:bancarizacion|string|max:50',
            'bancarizacion.numero_operacion' => 'nullable|string|max:100',
            'bancarizacion.fecha_pago' => 'nullable|date',
            'bancarizacion.banco' => 'nullable|string|max:100',

            // Observaciones adicionales
            'observaciones' => 'nullable|string|max:500',

            // Usuario que realiza la conversión
            'usuario_id' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_documento.required' => 'Debe especificar el tipo de documento: 01 (Factura) o 03 (Boleta).',
            'tipo_documento.in' => 'El tipo de documento debe ser 01 (Factura) o 03 (Boleta).',
            'serie.required' => 'Debe especificar la serie del documento.',
            'serie.size' => 'La serie debe tener exactamente 4 caracteres (ej: F001 o B001).',
            'forma_pago_cuotas.required_if' => 'Debe especificar las cuotas de pago para pagos a crédito.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'enviar_sunat' => $this->input('enviar_sunat', false),
            'fecha_emision' => $this->input('fecha_emision', now()->toDateString()),
        ]);
    }
}

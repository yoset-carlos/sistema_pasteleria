<?php

namespace App\Http\Requests\NotaVenta;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertirNotaVentaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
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
            'fecha_emision' => 'nullable|date|after_or_equal:today',

            // Si aplicar IGV a los items (default: true)
            'aplicar_igv' => 'nullable|boolean',

            // Porcentaje de IGV (default: 18)
            'porcentaje_igv' => 'nullable|numeric|min:0|max:100',

            // Si enviar automáticamente a SUNAT
            'enviar_sunat' => 'nullable|boolean',

            // Método de envío para boletas (solo aplica si tipo_documento = 03)
            'metodo_envio' => [
                'nullable',
                'string',
                'in:individual,resumen_diario',
                function ($attribute, $value, $fail) {
                    $tipoDoc = $this->input('tipo_documento');
                    if ($tipoDoc === '01' && $value !== null) {
                        $fail('El método de envío solo aplica para boletas (tipo_documento: 03).');
                    }
                },
            ],

            // Forma de pago
            'forma_pago_tipo' => 'nullable|string|in:Contado,Credito',

            // Cuotas para crédito
            'forma_pago_cuotas' => 'nullable|array|required_if:forma_pago_tipo,Credito',
            'forma_pago_cuotas.*.moneda' => 'required_with:forma_pago_cuotas|string|in:PEN,USD',
            'forma_pago_cuotas.*.monto' => 'required_with:forma_pago_cuotas|numeric|min:0.01',
            'forma_pago_cuotas.*.fecha_pago' => 'required_with:forma_pago_cuotas|date|after:today',

            // Medios de pago (opcional)
            'medios_pago' => 'nullable|array',
            'medios_pago.*.tipo' => 'required|string|max:10',
            'medios_pago.*.monto' => 'required|numeric|min:0.01',
            'medios_pago.*.referencia' => 'nullable|string|max:100',

            // Observaciones adicionales
            'observaciones' => 'nullable|string|max:500',

            // Usuario que realiza la conversión
            'usuario_id' => 'nullable|string|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo_documento.required' => 'Debe especificar el tipo de documento: 01 (Factura) o 03 (Boleta).',
            'tipo_documento.in' => 'El tipo de documento debe ser 01 (Factura) o 03 (Boleta).',
            'serie.required' => 'Debe especificar la serie del documento.',
            'serie.size' => 'La serie debe tener exactamente 4 caracteres (ej: F001 o B001).',
            'fecha_emision.after_or_equal' => 'La fecha de emisión no puede ser anterior a hoy.',
            'porcentaje_igv.min' => 'El porcentaje de IGV no puede ser negativo.',
            'porcentaje_igv.max' => 'El porcentaje de IGV no puede ser mayor a 100%.',
            'forma_pago_cuotas.required_if' => 'Debe especificar las cuotas de pago para pagos a crédito.',
            'metodo_envio.in' => 'El método de envío debe ser: individual o resumen_diario.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tipo_documento' => 'tipo de documento',
            'serie' => 'serie',
            'fecha_emision' => 'fecha de emisión',
            'aplicar_igv' => 'aplicar IGV',
            'porcentaje_igv' => 'porcentaje de IGV',
            'enviar_sunat' => 'enviar a SUNAT',
            'metodo_envio' => 'método de envío',
            'forma_pago_tipo' => 'forma de pago',
            'forma_pago_cuotas' => 'cuotas de pago',
            'medios_pago' => 'medios de pago',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Establecer valores por defecto
        $defaults = [
            'aplicar_igv' => $this->input('aplicar_igv', true),
            'porcentaje_igv' => $this->input('porcentaje_igv', 18),
            'enviar_sunat' => $this->input('enviar_sunat', false),
            'forma_pago_tipo' => $this->input('forma_pago_tipo', 'Contado'),
            'fecha_emision' => $this->input('fecha_emision', now()->toDateString()),
        ];

        // Para boletas, establecer método de envío por defecto
        if ($this->input('tipo_documento') === '03') {
            $defaults['metodo_envio'] = $this->input('metodo_envio', 'resumen_diario');
        }

        $this->merge($defaults);
    }
}

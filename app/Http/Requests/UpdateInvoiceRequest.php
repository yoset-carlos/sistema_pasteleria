<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Invoice;
use App\Models\Branch;
use App\Services\BancarizacionService;
use App\Services\DetraccionService;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Datos básicos
            'serie' => 'sometimes|required|string|max:4',
            'fecha_emision' => 'sometimes|required|date',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha_emision',
            'moneda' => 'sometimes|required|string|in:PEN,USD',
            'tipo_operacion' => 'nullable|string|max:4',
            'forma_pago_tipo' => 'sometimes|required|string|in:Contado,Credito',
            'forma_pago_cuotas' => 'nullable|array',
            'forma_pago_cuotas.*.moneda' => 'required_with:forma_pago_cuotas|string',
            'forma_pago_cuotas.*.monto' => 'required_with:forma_pago_cuotas|numeric|min:0',
            'forma_pago_cuotas.*.fecha_pago' => 'required_with:forma_pago_cuotas|date',

            // Cliente
            'client' => 'sometimes|required|array',
            'client.tipo_documento' => 'required_with:client|string|in:1,4,6,0',
            'client.numero_documento' => 'required_with:client|string|max:15',
            'client.razon_social' => 'required_with:client|string|max:255',
            'client.nombre_comercial' => 'nullable|string|max:255',
            'client.direccion' => 'nullable|string|max:255',
            'client.ubigeo' => 'nullable|string|size:6',
            'client.distrito' => 'nullable|string|max:100',
            'client.provincia' => 'nullable|string|max:100',
            'client.departamento' => 'nullable|string|max:100',
            'client.telefono' => 'nullable|string|max:20',
            'client.email' => 'nullable|email|max:100',

            // Detalles
            'detalles' => 'sometimes|required|array|min:1',
            'detalles.*.codigo' => 'required_with:detalles|string|max:50',
            'detalles.*.descripcion' => 'required_with:detalles|string|max:500',
            'detalles.*.unidad' => 'required_with:detalles|string|max:3',
            'detalles.*.cantidad' => 'required_with:detalles|numeric|min:0.001',

            // Precio: Se acepta MODO RETAIL (con IGV) o MODO MAYORISTA (sin IGV)
            'detalles.*.mto_precio_unitario' => 'nullable|numeric|min:0',
            'detalles.*.mto_valor_unitario' => 'nullable|numeric|min:0',

            'detalles.*.porcentaje_igv' => 'nullable|numeric|min:0',
            'detalles.*.porcentaje_ivap' => 'nullable|numeric|min:0|max:100',
            'detalles.*.mto_valor_gratuito' => 'nullable|numeric|min:0',
            'detalles.*.tip_afe_igv' => 'nullable|string|in:10,11,12,13,14,15,16,17,20,21,30,31,32,33,34,35,36,40',
            'detalles.*.codigo_producto_sunat' => 'nullable|string|max:50',

            // ISC (Impuesto Selectivo al Consumo)
            'detalles.*.tip_sis_isc' => 'nullable|string|in:01,02,03',
            'detalles.*.porcentaje_isc' => 'nullable|numeric|min:0|max:1000',

            // ICBPER (Impuesto a las Bolsas Plásticas)
            'detalles.*.factor_icbper' => 'nullable|numeric|min:0',

            // Descuentos por línea
            'detalles.*.descuentos' => 'nullable|array',
            'detalles.*.descuentos.*.cod_tipo' => 'required_with:detalles.*.descuentos|string|in:00,01,02,03',
            'detalles.*.descuentos.*.monto_base' => 'required_with:detalles.*.descuentos|numeric|min:0',
            'detalles.*.descuentos.*.factor' => 'required_with:detalles.*.descuentos|numeric|min:0|max:1',
            'detalles.*.descuentos.*.monto' => 'required_with:detalles.*.descuentos|numeric|min:0',

            // Detracción (opcional)
            'detraccion' => 'nullable|array',
            'detraccion.codigo_bien_servicio' => 'required_with:detraccion|string|max:3',
            'detraccion.codigo_medio_pago' => 'nullable|string|max:3',
            'detraccion.cuenta_banco' => 'required_with:detraccion|string|max:20',
            'detraccion.porcentaje' => 'nullable|numeric|min:0|max:100',
            'detraccion.monto' => 'nullable|numeric|min:0',

            // Percepción (opcional)
            'percepcion' => 'nullable|array',
            'percepcion.cod_regimen' => 'required_with:percepcion|string|max:2',
            'percepcion.tasa' => 'required_with:percepcion|numeric|min:0|max:100',
            'percepcion.monto' => 'required_with:percepcion|numeric|min:0',
            'percepcion.monto_base' => 'required_with:percepcion|numeric|min:0',
            'percepcion.monto_total' => 'required_with:percepcion|numeric|min:0',

            // Retención (opcional)
            'retencion' => 'nullable|array',
            'retencion.cod_regimen' => 'required_with:retencion|string|max:2',
            'retencion.tasa' => 'required_with:retencion|numeric|min:0|max:100',
            'retencion.monto' => 'required_with:retencion|numeric|min:0',
            'retencion.monto_base' => 'required_with:retencion|numeric|min:0',
            'retencion.monto_total' => 'required_with:retencion|numeric|min:0',

            // Descuentos globales
            'descuentos' => 'nullable|array',
            'descuentos.*.cod_tipo' => 'required_with:descuentos|string|in:00,01,02,03,04',
            'descuentos.*.factor' => 'required_with:descuentos|numeric|min:0',
            'descuentos.*.monto' => 'required_with:descuentos|numeric|min:0',
            'descuentos.*.monto_base' => 'required_with:descuentos|numeric|min:0',

            // Anticipos
            'anticipos' => 'nullable|array',
            'anticipos.*.tipo_doc_rel' => 'required_with:anticipos|string|in:02,03',
            'anticipos.*.nro_doc_rel' => 'required_with:anticipos|string|max:50',
            'anticipos.*.total' => 'required_with:anticipos|numeric|min:0',

            // Datos adicionales opcionales
            'guias' => 'nullable|array',
            'documentos_relacionados' => 'nullable|array',
            'datos_adicionales' => 'nullable|array',
            'observaciones' => 'nullable|string|max:1000',
            'usuario_modificacion' => 'nullable|string|max:100',

            // Bancarización (opcional)
            'bancarizacion' => 'nullable|array',
            'bancarizacion.medio_pago' => 'required_with:bancarizacion|string|max:50',
            'bancarizacion.numero_operacion' => 'nullable|string|max:100',
            'bancarizacion.fecha_pago' => 'nullable|date',
            'bancarizacion.banco' => 'nullable|string|max:100',
            'bancarizacion.observaciones' => 'nullable|string|max:500',

            // Múltiples medios de pago
            'medios_pago' => 'nullable|array',
            'medios_pago.*.tipo' => 'required|string|max:10',
            'medios_pago.*.monto' => 'required|numeric|min:0.01',
            'medios_pago.*.referencia' => 'nullable|string|max:100',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Obtener la factura que se está actualizando
            $invoiceId = $this->route('id') ?? $this->route('invoice');
            $invoice = Invoice::find($invoiceId);

            if (!$invoice) {
                $validator->errors()->add('invoice', 'La factura no existe.');
                return;
            }

            // Solo se puede actualizar si está RECHAZADO o PENDIENTE
            $estadosEditables = ['PENDIENTE', 'RECHAZADO'];
            if (!in_array($invoice->estado_sunat, $estadosEditables)) {
                $validator->errors()->add('estado_sunat',
                    "No se puede editar esta factura. Solo se pueden editar facturas con estado PENDIENTE o RECHAZADO. " .
                    "Estado actual: {$invoice->estado_sunat}"
                );
                return;
            }

            // Si se envía branch_id, validar que pertenece a la empresa
            if ($this->has('branch_id')) {
                $companyId = $this->input('company_id', $invoice->company_id);
                $branch = Branch::where('id', $this->input('branch_id'))
                              ->where('company_id', $companyId)
                              ->first();

                if (!$branch) {
                    $validator->errors()->add('branch_id', 'La sucursal no pertenece a la empresa seleccionada.');
                }
            }

            // Validar bancarización si se actualiza el monto (solo para pagos al CONTADO)
            if ($this->has('detalles')) {
                $montoEstimado = $this->calcularMontoEstimado();
                $moneda = $this->input('moneda', $invoice->moneda);
                $formaPagoTipo = $this->input('forma_pago_tipo', $invoice->forma_pago_tipo ?? 'Contado');

                // La bancarización solo aplica para pagos al CONTADO, no para CRÉDITO
                $bancarizacionService = app(BancarizacionService::class);
                $aplicaBancarizacion = $formaPagoTipo === 'Contado' &&
                                       $bancarizacionService->aplicaBancarizacion($montoEstimado, $moneda);

                $tieneBancarizacion = $this->has('bancarizacion') || !empty($invoice->bancarizacion);
                $tieneMediosPago = ($this->has('medios_pago') && count($this->input('medios_pago', [])) > 0) ||
                                   (!empty($invoice->medios_pago) && count($invoice->medios_pago) > 0);

                if ($aplicaBancarizacion && !$tieneBancarizacion && !$tieneMediosPago) {
                    $umbral = $bancarizacionService->getUmbral($moneda);
                    $simbolo = $moneda === 'PEN' ? 'S/' : 'US$';

                    $validator->errors()->add('bancarizacion',
                        "BANCARIZACION OBLIGATORIA: Esta operación supera el umbral de {$simbolo} " . number_format($umbral, 2) .
                        " (Monto estimado: {$simbolo} " . number_format($montoEstimado, 2) . "). " .
                        "Debe proporcionar los datos del medio de pago bancario."
                    );
                }
            }

            // Validar código de detracción si se proporciona
            if ($this->has('detraccion') && $this->input('detraccion.codigo_bien_servicio')) {
                $detraccionService = app(DetraccionService::class);
                $codigoBienServicio = $this->input('detraccion.codigo_bien_servicio');

                if (!$detraccionService->esCodigoValido($codigoBienServicio)) {
                    $validator->errors()->add('detraccion.codigo_bien_servicio',
                        "El código de bien/servicio '{$codigoBienServicio}' no es válido."
                    );
                }
            }
        });
    }

    /**
     * Calcular monto estimado de la factura para validación
     */
    private function calcularMontoEstimado(): float
    {
        $detalles = $this->input('detalles', []);
        $total = 0;

        foreach ($detalles as $detalle) {
            $cantidad = $detalle['cantidad'] ?? 0;
            $valorUnitario = $detalle['mto_valor_unitario'] ?? $detalle['mto_precio_unitario'] ?? 0;
            $tipAfeIgv = $detalle['tip_afe_igv'] ?? '10';
            $porcentajeIgv = $detalle['porcentaje_igv'] ?? 18;

            $subtotal = $cantidad * $valorUnitario;

            // Si se usó precio unitario (con IGV), no multiplicar otra vez
            if (isset($detalle['mto_precio_unitario']) && !isset($detalle['mto_valor_unitario'])) {
                $total += $subtotal;
            } else if ($tipAfeIgv === '10') {
                $subtotal = $subtotal * (1 + ($porcentajeIgv / 100));
                $total += $subtotal;
            } else {
                $total += $subtotal;
            }
        }

        return $total;
    }

    public function messages(): array
    {
        return [
            'serie.max' => 'La serie no puede tener más de 4 caracteres.',
            'fecha_emision.date' => 'La fecha de emisión debe ser una fecha válida.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento debe ser igual o posterior a la fecha de emisión.',
            'moneda.in' => 'La moneda debe ser PEN o USD.',
            'forma_pago_tipo.in' => 'El tipo de forma de pago debe ser Contado o Credito.',
            'client.tipo_documento.in' => 'El tipo de documento del cliente debe ser válido (1=DNI, 4=CE, 6=RUC, 0=Otros).',
            'client.numero_documento.required_with' => 'El número de documento del cliente es requerido.',
            'client.razon_social.required_with' => 'La razón social del cliente es requerida.',
            'detalles.min' => 'Debe incluir al menos un detalle.',
            'detalles.*.codigo.required_with' => 'El código del producto es requerido.',
            'detalles.*.descripcion.required_with' => 'La descripción del producto es requerida.',
            'detalles.*.unidad.required_with' => 'La unidad del producto es requerida.',
            'detalles.*.cantidad.required_with' => 'La cantidad del producto es requerida.',
            'detalles.*.cantidad.min' => 'La cantidad debe ser mayor a 0.',
            'detraccion.codigo_bien_servicio.required_with' => 'El código de bien/servicio es obligatorio para la detracción.',
            'detraccion.cuenta_banco.required_with' => 'La cuenta del Banco de la Nación es obligatoria para la detracción.',
        ];
    }
}

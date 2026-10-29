<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'client_id',
        'tipo_documento',
        'serie',
        'correlativo',
        'numero_completo',
        'fecha_emision',
        'fecha_vencimiento',
        'ubl_version',
        'tipo_operacion',
        'moneda',
        'forma_pago_tipo',
        'forma_pago_cuotas',
        'valor_venta',
        'mto_oper_gravadas',
        'mto_oper_exoneradas',
        'mto_oper_inafectas',
        'mto_oper_exportacion',
        'mto_oper_gratuitas',
        'mto_igv_gratuitas',
        'mto_igv',
        'mto_base_ivap',
        'mto_ivap',
        'mto_isc',
        'mto_icbper',
        'mto_otros_tributos',
        'mto_detraccion',
        'mto_percepcion',
        'mto_retencion',
        'total_impuestos',
        'sub_total',
        'mto_imp_venta',
        'mto_anticipos',
        'mto_descuentos',
        'descuento_global',
        'detalles',
        'leyendas',
        'guias',
        'documentos_relacionados',
        'detraccion',
        'percepcion',
        'retencion',
        'datos_adicionales',
        'xml_path',
        'cdr_path',
        'pdf_path',
        'estado_sunat',
        'anulado',
        'voided_document_id',
        'fecha_anulacion',
        'motivo_anulacion',
        'respuesta_sunat',
        'codigo_hash',
        'usuario_creacion',
        'consulta_cpe_estado',
        'consulta_cpe_respuesta',
        'consulta_cpe_fecha',
        // Bancarización - Ley N° 28194
        'bancarizacion_aplica',
        'bancarizacion_monto_umbral',
        'bancarizacion_medio_pago',
        'bancarizacion_numero_operacion',
        'bancarizacion_fecha_pago',
        'bancarizacion_banco',
        'bancarizacion_validado',
        'bancarizacion_observaciones',
        // Múltiples medios de pago
        'medios_pago',
        // Referencia a nota de venta origen (si fue convertida)
        'nota_venta_id',
        // Referencia a cotización origen (si fue convertida)
        'cotizacion_id',
    ];

    protected $casts = [
        'fecha_emision' => 'datetime',
        'fecha_vencimiento' => 'date',
        'forma_pago_cuotas' => 'array',
        'valor_venta' => 'decimal:2',
        'mto_oper_gravadas' => 'decimal:2',
        'mto_oper_exoneradas' => 'decimal:2',
        'mto_oper_inafectas' => 'decimal:2',
        'mto_oper_exportacion' => 'decimal:2',
        'mto_oper_gratuitas' => 'decimal:2',
        'mto_igv_gratuitas' => 'decimal:2',
        'mto_igv' => 'decimal:2',
        'mto_base_ivap' => 'decimal:2',
        'mto_ivap' => 'decimal:2',
        'mto_isc' => 'decimal:2',
        'mto_icbper' => 'decimal:2',
        'mto_otros_tributos' => 'decimal:2',
        'mto_detraccion' => 'decimal:2',
        'mto_percepcion' => 'decimal:2',
        'mto_retencion' => 'decimal:2',
        'total_impuestos' => 'decimal:2',
        'sub_total' => 'decimal:2',
        'mto_imp_venta' => 'decimal:2',
        'mto_anticipos' => 'decimal:2',
        'mto_descuentos' => 'decimal:2',
        'descuento_global' => 'decimal:2',
        'detalles' => 'array',
        'leyendas' => 'array',
        'guias' => 'array',
        'documentos_relacionados' => 'array',
        'detraccion' => 'array',
        'percepcion' => 'array',
        'retencion' => 'array',
        'datos_adicionales' => 'array',
        // Bancarización casts
        'bancarizacion_aplica' => 'boolean',
        'bancarizacion_monto_umbral' => 'decimal:2',
        'bancarizacion_fecha_pago' => 'date',
        'bancarizacion_validado' => 'boolean',
        // Múltiples medios de pago
        'medios_pago' => 'array',
        'consulta_cpe_respuesta' => 'array',
        'consulta_cpe_fecha' => 'datetime',
        // Anulación casts
        'anulado' => 'boolean',
        'fecha_anulacion' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Relación con la Nota de Venta origen (si fue convertida)
     */
    public function notaVentaOrigen(): BelongsTo
    {
        return $this->belongsTo(NotaVenta::class, 'nota_venta_id');
    }

    /**
     * Verificar si fue generada desde una nota de venta
     */
    public function fueConvertidaDeNotaVenta(): bool
    {
        return !is_null($this->nota_venta_id);
    }

    /**
     * Relación con la Cotización origen (si fue convertida)
     */
    public function cotizacionOrigen(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    /**
     * Verificar si fue generada desde una cotización
     */
    public function fueConvertidaDeCotizacion(): bool
    {
        return !is_null($this->cotizacion_id);
    }

    public function getTipoDocumentoNameAttribute(): string
    {
        return 'Factura Electrónica';
    }

    public function getEstadoSunatColorAttribute(): string
    {
        return match($this->estado_sunat) {
            'PENDIENTE' => 'warning',
            'ENVIADO' => 'info',
            'ACEPTADO' => 'success',
            'RECHAZADO' => 'danger',
            default => 'secondary'
        };
    }

    public function scopePending($query)
    {
        return $query->where('estado_sunat', 'PENDIENTE');
    }

    public function scopeSent($query)
    {
        return $query->where('estado_sunat', 'ENVIADO');
    }

    public function scopeAccepted($query)
    {
        return $query->where('estado_sunat', 'ACEPTADO');
    }

    public function scopeRejected($query)
    {
        return $query->where('estado_sunat', 'RECHAZADO');
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('fecha_emision', [$startDate, $endDate]);
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($invoice) {
            if (empty($invoice->numero_completo)) {
                $invoice->numero_completo = $invoice->serie . '-' . $invoice->correlativo;
            }
        });
    }
}
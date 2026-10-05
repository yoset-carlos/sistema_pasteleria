<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Cotizacion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cotizaciones';

    protected $fillable = [
        'company_id',
        'branch_id',
        'client_id',
        'tipo_documento',
        'serie',
        'correlativo',
        'numero_completo',
        'fecha_emision',
        'fecha_validez',
        'dias_validez',
        'ubl_version',
        'moneda',
        'tipo_operacion',
        'forma_pago_tipo',
        'forma_pago_cuotas',
        // Montos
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
        'total_impuestos',
        'sub_total',
        'mto_imp_venta',
        'mto_anticipos',
        'mto_descuentos',
        'descuento_global',
        'redondeo',
        // Datos JSON
        'detalles',
        'leyendas',
        'datos_adicionales',
        // Campos específicos de cotización
        'estado',
        'condiciones',
        'notas',
        'contacto_cliente',
        'telefono_contacto',
        'email_contacto',
        'motivo_rechazo',
        'fecha_rechazo',
        // Conversión
        'documento_convertido_tipo',
        'documento_convertido_id',
        'fecha_conversion',
        'usuario_conversion',
        // Archivos y auditoría
        'pdf_path',
        'codigo_hash',
        'usuario_creacion',
        'observaciones',
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_validez' => 'date',
        'fecha_rechazo' => 'datetime',
        'fecha_conversion' => 'datetime',
        'forma_pago_cuotas' => 'array',
        'detalles' => 'array',
        'leyendas' => 'array',
        'datos_adicionales' => 'array',
        // Montos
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
        'total_impuestos' => 'decimal:2',
        'sub_total' => 'decimal:2',
        'mto_imp_venta' => 'decimal:2',
        'mto_anticipos' => 'decimal:2',
        'mto_descuentos' => 'decimal:2',
        'descuento_global' => 'decimal:2',
        'redondeo' => 'decimal:4',
        'dias_validez' => 'integer',
    ];

    // ============================================
    // RELACIONES
    // ============================================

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
     * Obtener el documento convertido (Factura o Boleta)
     */
    public function documentoConvertido()
    {
        if ($this->documento_convertido_tipo === 'invoice') {
            return $this->belongsTo(Invoice::class, 'documento_convertido_id');
        } elseif ($this->documento_convertido_tipo === 'boleta') {
            return $this->belongsTo(Boleta::class, 'documento_convertido_id');
        }
        return null;
    }

    /**
     * Obtener la factura si fue convertida a factura
     */
    public function facturaConvertida(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'documento_convertido_id');
    }

    /**
     * Obtener la boleta si fue convertida a boleta
     */
    public function boletaConvertida(): BelongsTo
    {
        return $this->belongsTo(Boleta::class, 'documento_convertido_id');
    }

    // ============================================
    // ACCESSORS
    // ============================================

    /**
     * Días restantes de validez
     */
    public function getDiasRestantesAttribute(): int
    {
        if (!$this->fecha_validez) {
            return 0;
        }

        $hoy = Carbon::today();
        $validez = Carbon::parse($this->fecha_validez);

        if ($hoy->greaterThan($validez)) {
            return 0;
        }

        return $hoy->diffInDays($validez);
    }

    /**
     * Verificar si está vigente
     */
    public function getEstaVigenteAttribute(): bool
    {
        if (in_array($this->estado, ['convertida', 'rechazada', 'vencida'])) {
            return false;
        }

        return $this->dias_restantes > 0;
    }

    /**
     * Total formateado
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->mto_imp_venta, 2, '.', ',');
    }

    /**
     * Fecha formateada
     */
    public function getFormattedDateAttribute(): string
    {
        return $this->fecha_emision->format('d/m/Y');
    }

    /**
     * Obtener el número del documento convertido
     */
    public function getNumeroDocumentoConvertidoAttribute(): ?string
    {
        if (!$this->estaConvertida()) {
            return null;
        }

        if ($this->documento_convertido_tipo === 'invoice') {
            return Invoice::find($this->documento_convertido_id)?->numero_completo;
        } elseif ($this->documento_convertido_tipo === 'boleta') {
            return Boleta::find($this->documento_convertido_id)?->numero_completo;
        }

        return null;
    }

    /**
     * Color del estado para UI
     */
    public function getEstadoColorAttribute(): string
    {
        return match($this->estado) {
            'borrador' => 'secondary',
            'enviada' => 'info',
            'aceptada' => 'success',
            'rechazada' => 'danger',
            'vencida' => 'warning',
            'convertida' => 'primary',
            default => 'secondary'
        };
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('fecha_emision', [$startDate, $endDate]);
    }

    public function scopeByEstado($query, $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeVigentes($query)
    {
        return $query->whereIn('estado', ['borrador', 'enviada', 'aceptada'])
                     ->whereDate('fecha_validez', '>=', now());
    }

    public function scopeVencidas($query)
    {
        return $query->whereNotIn('estado', ['convertida', 'vencida'])
                     ->whereDate('fecha_validez', '<', now());
    }

    public function scopePendientesConversion($query)
    {
        return $query->where('estado', 'aceptada')
                     ->whereDate('fecha_validez', '>=', now());
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('fecha_emision', 'desc')
                     ->orderBy('id', 'desc');
    }

    // ============================================
    // MÉTODOS DE ESTADO
    // ============================================

    /**
     * Verificar si puede ser convertida
     */
    public function puedeConvertirse(): bool
    {
        // Solo se pueden convertir cotizaciones aceptadas y vigentes
        if ($this->estado !== 'aceptada') {
            return false;
        }

        return $this->esta_vigente;
    }

    /**
     * Verificar si ya fue convertida
     */
    public function estaConvertida(): bool
    {
        return $this->estado === 'convertida';
    }

    /**
     * Verificar si está vencida
     */
    public function estaVencida(): bool
    {
        return $this->estado === 'vencida' || (!$this->estaConvertida() && $this->dias_restantes <= 0);
    }

    /**
     * Verificar si puede ser editada
     */
    public function puedeEditarse(): bool
    {
        return in_array($this->estado, ['borrador']);
    }

    /**
     * Verificar si puede ser enviada
     */
    public function puedeEnviarse(): bool
    {
        return $this->estado === 'borrador' && $this->esta_vigente;
    }

    /**
     * Verificar si puede ser aceptada
     */
    public function puedeAceptarse(): bool
    {
        return $this->estado === 'enviada' && $this->esta_vigente;
    }

    /**
     * Verificar si puede ser rechazada
     */
    public function puedeRechazarse(): bool
    {
        return in_array($this->estado, ['enviada', 'aceptada']) && !$this->estaConvertida();
    }

    // ============================================
    // BOOT
    // ============================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($cotizacion) {
            // Generar numero_completo si no existe
            if (empty($cotizacion->numero_completo)) {
                $cotizacion->numero_completo = $cotizacion->serie . '-' . $cotizacion->correlativo;
            }

            // Calcular fecha_validez si no existe
            if (empty($cotizacion->fecha_validez) && $cotizacion->fecha_emision && $cotizacion->dias_validez) {
                $cotizacion->fecha_validez = Carbon::parse($cotizacion->fecha_emision)
                    ->addDays($cotizacion->dias_validez);
            }
        });
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NotaVenta extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'nota_ventas';

    protected $fillable = [
        'company_id',
        'branch_id',
        'client_id',
        'tipo_documento',
        'serie',
        'correlativo',
        'numero_completo',
        'fecha_emision',
        'ubl_version',
        'moneda',
        'tipo_operacion',
        'valor_venta',
        'mto_oper_gravadas',
        'mto_oper_exoneradas',
        'mto_oper_inafectas',
        'mto_igv',
        'mto_isc',
        'total_impuestos',
        'mto_imp_venta',
        'mto_descuentos',
        'mto_cargos',
        'detalles',
        'leyendas',
        'datos_adicionales',
        'pdf_path',
        'codigo_hash',
        'usuario_creacion',
        'observaciones',
        // Campos de conversión
        'estado_conversion',
        'documento_convertido_tipo',
        'documento_convertido_id',
        'fecha_conversion',
        'usuario_conversion',
    ];

    protected $casts = [
        'fecha_emision' => 'datetime',
        'detalles' => 'array',
        'leyendas' => 'array',
        'datos_adicionales' => 'array',
        'valor_venta' => 'decimal:2',
        'mto_oper_gravadas' => 'decimal:2',
        'mto_oper_exoneradas' => 'decimal:2',
        'mto_oper_inafectas' => 'decimal:2',
        'mto_igv' => 'decimal:2',
        'mto_isc' => 'decimal:2',
        'total_impuestos' => 'decimal:2',
        'mto_imp_venta' => 'decimal:2',
        'mto_descuentos' => 'decimal:2',
        'mto_cargos' => 'decimal:2',
        'fecha_conversion' => 'datetime',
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
     * Relación polimórfica manual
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

    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->mto_imp_venta, 2, '.', ',');
    }

    public function getFormattedDateAttribute(): string
    {
        return $this->fecha_emision->format('d/m/Y');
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

    public function scopeRecent($query)
    {
        return $query->orderBy('fecha_emision', 'desc')
                     ->orderBy('created_at', 'desc');
    }

    /**
     * Filtrar notas de venta pendientes de conversión
     */
    public function scopePendienteConversion($query)
    {
        return $query->where('estado_conversion', 'pendiente');
    }

    /**
     * Filtrar notas de venta ya convertidas
     */
    public function scopeConvertida($query)
    {
        return $query->where('estado_conversion', 'convertida');
    }

    /**
     * Filtrar notas de venta anuladas
     */
    public function scopeAnulada($query)
    {
        return $query->where('estado_conversion', 'anulada');
    }

    // ============================================
    // HELPERS
    // ============================================

    /**
     * Verificar si la nota de venta puede ser convertida
     */
    public function puedeConvertirse(): bool
    {
        return $this->estado_conversion === 'pendiente';
    }

    /**
     * Verificar si ya fue convertida
     */
    public function estaConvertida(): bool
    {
        return $this->estado_conversion === 'convertida';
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
}

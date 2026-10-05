<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PlazoAlert extends Model
{
    use HasFactory;

    protected $table = 'plazo_alerts';

    protected $fillable = [
        'company_id',
        'document_type',
        'document_id',
        'numero_completo',
        'fecha_emision',
        'fecha_limite',
        'dias_restantes',
        'nivel_urgencia',
        'alerta_enviada_at',
        'webhook_enviado',
        'email_enviado',
        'metadata',
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_limite' => 'date',
        'alerta_enviada_at' => 'datetime',
        'webhook_enviado' => 'boolean',
        'email_enviado' => 'boolean',
        'metadata' => 'array',
    ];

    /**
     * Niveles de urgencia disponibles
     */
    const NIVEL_VENCIDO = 'vencido';
    const NIVEL_URGENTE = 'urgente';
    const NIVEL_PROXIMO = 'proximo';
    const NIVEL_NORMAL = 'normal';

    /**
     * Tipos de documento soportados
     */
    const TIPOS_DOCUMENTO = [
        'invoice' => 'Factura',
        'boleta' => 'Boleta',
        'credit_note' => 'Nota de Crédito',
        'debit_note' => 'Nota de Débito',
        'retention' => 'Retención',
        'daily_summary' => 'Resumen Diario',
        'voided_document' => 'Comunicación de Baja',
    ];

    /**
     * Colores por nivel de urgencia
     */
    const COLORES_URGENCIA = [
        'vencido' => '#dc3545',   // Rojo
        'urgente' => '#fd7e14',   // Naranja
        'proximo' => '#ffc107',   // Amarillo
        'normal' => '#28a745',    // Verde
    ];

    /**
     * Relación con la empresa
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Obtener el documento relacionado dinámicamente
     */
    public function getDocumentoAttribute()
    {
        $modelClass = $this->getModelClass();

        if (!$modelClass) {
            return null;
        }

        return $modelClass::find($this->document_id);
    }

    /**
     * Obtener la clase del modelo según el tipo de documento
     */
    protected function getModelClass(): ?string
    {
        $mapping = [
            'invoice' => Invoice::class,
            'boleta' => Boleta::class,
            'credit_note' => CreditNote::class,
            'debit_note' => DebitNote::class,
            'retention' => Retention::class,
            'daily_summary' => DailySummary::class,
            'voided_document' => VoidedDocument::class,
        ];

        return $mapping[$this->document_type] ?? null;
    }

    /**
     * Scope: Alertas pendientes de envío
     */
    public function scopePendientes($query)
    {
        return $query->whereNull('alerta_enviada_at');
    }

    /**
     * Scope: Alertas por nivel de urgencia
     */
    public function scopeByNivel($query, string|array $niveles)
    {
        if (is_string($niveles)) {
            $niveles = [$niveles];
        }
        return $query->whereIn('nivel_urgencia', $niveles);
    }

    /**
     * Scope: Alertas urgentes (vencido o urgente)
     */
    public function scopeUrgentes($query)
    {
        return $query->whereIn('nivel_urgencia', [self::NIVEL_VENCIDO, self::NIVEL_URGENTE]);
    }

    /**
     * Scope: Alertas por empresa
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope: Alertas por tipo de documento
     */
    public function scopeByTipoDocumento($query, string|array $tipos)
    {
        if (is_string($tipos)) {
            $tipos = [$tipos];
        }
        return $query->whereIn('document_type', $tipos);
    }

    /**
     * Scope: Alertas sin webhook enviado
     */
    public function scopeSinWebhook($query)
    {
        return $query->where('webhook_enviado', false);
    }

    /**
     * Scope: Alertas sin email enviado
     */
    public function scopeSinEmail($query)
    {
        return $query->where('email_enviado', false);
    }

    /**
     * Scope: Alertas de hoy
     */
    public function scopeDeHoy($query)
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * Marcar alerta como enviada
     */
    public function marcarComoEnviada(): void
    {
        $this->update([
            'alerta_enviada_at' => now(),
        ]);
    }

    /**
     * Marcar webhook como enviado
     */
    public function marcarWebhookEnviado(): void
    {
        $this->update([
            'webhook_enviado' => true,
        ]);
    }

    /**
     * Marcar email como enviado
     */
    public function marcarEmailEnviado(): void
    {
        $this->update([
            'email_enviado' => true,
        ]);
    }

    /**
     * Verificar si la alerta ya fue enviada
     */
    public function fueEnviada(): bool
    {
        return $this->alerta_enviada_at !== null;
    }

    /**
     * Obtener el nombre del tipo de documento
     */
    public function getNombreTipoDocumentoAttribute(): string
    {
        return self::TIPOS_DOCUMENTO[$this->document_type] ?? $this->document_type;
    }

    /**
     * Obtener el color según el nivel de urgencia
     */
    public function getColorUrgenciaAttribute(): string
    {
        return self::COLORES_URGENCIA[$this->nivel_urgencia] ?? '#6c757d';
    }

    /**
     * Obtener acción requerida según nivel
     */
    public function getAccionRequeridaAttribute(): string
    {
        return match ($this->nivel_urgencia) {
            self::NIVEL_VENCIDO => 'PLAZO VENCIDO - No se puede enviar a SUNAT',
            self::NIVEL_URGENTE => 'Enviar HOY antes de las 23:59',
            self::NIVEL_PROXIMO => "Enviar en los próximos {$this->dias_restantes} días",
            default => 'Sin urgencia',
        };
    }

    /**
     * Obtener URL de envío del documento
     */
    public function getUrlEnvioAttribute(): ?string
    {
        if ($this->nivel_urgencia === self::NIVEL_VENCIDO) {
            return null;
        }

        $routes = [
            'invoice' => "/api/v1/invoices/{$this->document_id}/send-sunat",
            'boleta' => "/api/v1/boletas/{$this->document_id}/send-sunat",
            'credit_note' => "/api/v1/credit-notes/{$this->document_id}/send-sunat",
            'debit_note' => "/api/v1/debit-notes/{$this->document_id}/send-sunat",
            'retention' => "/api/v1/retentions/{$this->document_id}/send-sunat",
        ];

        return $routes[$this->document_type] ?? null;
    }

    /**
     * Crear o actualizar alerta para un documento
     */
    public static function crearOActualizar(array $data): self
    {
        return self::updateOrCreate(
            [
                'company_id' => $data['company_id'],
                'document_type' => $data['document_type'],
                'document_id' => $data['document_id'],
                'nivel_urgencia' => $data['nivel_urgencia'],
            ],
            [
                'numero_completo' => $data['numero_completo'] ?? null,
                'fecha_emision' => $data['fecha_emision'],
                'fecha_limite' => $data['fecha_limite'],
                'dias_restantes' => $data['dias_restantes'],
                'metadata' => $data['metadata'] ?? null,
            ]
        );
    }
}

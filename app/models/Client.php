<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'tipo_documento',
        'numero_documento',
        'razon_social',
        'nombre_comercial',
        'direccion',
        'ubigeo',
        'distrito',
        'provincia',
        'departamento',
        'telefono',
        'email',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function boletas(): HasMany
    {
        return $this->hasMany(Boleta::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }

    public function debitNotes(): HasMany
    {
        return $this->hasMany(DebitNote::class);
    }

    public function dispatchGuides(): HasMany
    {
        return $this->hasMany(DispatchGuide::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function getDocumentTypeNameAttribute(): string
    {
        return match($this->tipo_documento) {
            '1' => 'DNI',
            '4' => 'Carnet de Extranjería',
            '6' => 'RUC',
            '0' => 'DOC.TRIB.NO.DOM.SIN.RUC',
            default => 'Desconocido'
        };
    }

    public function getFullDocumentAttribute(): string
    {
        return $this->tipo_documento . '-' . $this->numero_documento;
    }

    public function scopeActive($query)
    {
        return $query->where('activo', true);
    }

    public function scopeByDocument($query, string $tipoDocumento, string $numeroDocumento)
    {
        return $query->where('tipo_documento', $tipoDocumento)
                    ->where('numero_documento', $numeroDocumento);
    }

    /**
     * Búsqueda rápida en múltiples campos (estilo Google)
     * Optimizado para velocidad usando OR con índices
     */
    public function scopeQuickSearch($query, string $term)
    {
        $term = trim($term);
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('numero_documento', 'like', "{$term}%")
              ->orWhere('razon_social', 'like', "%{$term}%")
              ->orWhere('nombre_comercial', 'like', "%{$term}%")
              ->orWhere('telefono', 'like', "{$term}%")
              ->orWhere('email', 'like', "{$term}%")
              ->orWhere('direccion', 'like', "%{$term}%");
        });
    }

    /**
     * Búsqueda por nombre (razón social o nombre comercial)
     */
    public function scopeSearchByName($query, string $name)
    {
        $name = trim($name);
        if (empty($name)) {
            return $query;
        }

        return $query->where(function ($q) use ($name) {
            $q->where('razon_social', 'like', "%{$name}%")
              ->orWhere('nombre_comercial', 'like', "%{$name}%");
        });
    }

    /**
     * Búsqueda por teléfono (prefijo para mayor velocidad)
     */
    public function scopeSearchByPhone($query, string $phone)
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (empty($phone)) {
            return $query;
        }

        return $query->where('telefono', 'like', "{$phone}%");
    }

    /**
     * Búsqueda por email
     */
    public function scopeSearchByEmail($query, string $email)
    {
        $email = trim($email);
        if (empty($email)) {
            return $query;
        }

        return $query->where('email', 'like', "%{$email}%");
    }

    /**
     * Búsqueda por dirección
     */
    public function scopeSearchByAddress($query, string $address)
    {
        $address = trim($address);
        if (empty($address)) {
            return $query;
        }

        return $query->where('direccion', 'like', "%{$address}%");
    }

    /**
     * Filtrar por ubicación geográfica
     */
    public function scopeFilterByLocation($query, ?string $departamento = null, ?string $provincia = null, ?string $distrito = null)
    {
        if ($departamento) {
            $query->where('departamento', 'like', "%{$departamento}%");
        }
        if ($provincia) {
            $query->where('provincia', 'like', "%{$provincia}%");
        }
        if ($distrito) {
            $query->where('distrito', 'like', "%{$distrito}%");
        }

        return $query;
    }

    /**
     * Filtrar por tipo de documento
     */
    public function scopeFilterByDocumentType($query, string $tipoDocumento)
    {
        return $query->where('tipo_documento', $tipoDocumento);
    }

    /**
     * Búsqueda por número de documento (parcial)
     */
    public function scopeSearchByDocumentNumber($query, string $numero)
    {
        $numero = trim($numero);
        if (empty($numero)) {
            return $query;
        }

        return $query->where('numero_documento', 'like', "{$numero}%");
    }
}
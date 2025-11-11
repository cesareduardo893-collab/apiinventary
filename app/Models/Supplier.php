<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo_proveedor',
        'nombre_razon_social',
        'rfc_identificacion_fiscal',
        'tipo_proveedor',
        'telefono_principal',
        'correo_electronico',
        'persona_contacto',
        'telefono_secundario',
        'correo_secundario',
        'informacion_comercial',
        'horarios_atencion',
        'cuenta_bancaria',
        'metodos_pago',
        'plazos_credito',
        'direccion',
        'archivo_adjunto_csf',
        'opinion_cumplimiento',
        'fecha_vigencia_csf',
        'fecha_vigencia_opinion'
    ];

    protected $casts = [
        'fecha_vigencia_csf' => 'date',
        'fecha_vigencia_opinion' => 'date',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
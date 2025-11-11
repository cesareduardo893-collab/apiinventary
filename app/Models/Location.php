<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Product;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'sucursal',
        'seccion_sucursal', 
        'estante',
        'seccion_estante',
        'codigo_ubicacion',
        'descripcion',
        'activo'
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'location_id');
    }

    public function getUbicacionCompletaAttribute()
    {
        return "{$this->sucursal} - {$this->seccion_sucursal} - Estante {$this->estante} - Sección {$this->seccion_estante}";
    }
}
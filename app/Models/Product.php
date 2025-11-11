<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Location;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'model', 'measurement_unit', 'brand', 'quantity', 'description', 
        'price', 'profile_image', 'serie', 'observations', 'location_id',
        'category_id', 'supplier_id'
        // REMOVÍ 'location' del fillable para evitar conflicto
    ];

    // Relación con la categoría
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relación con el proveedor
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // Relación con ubicación - CAMBIÉ el nombre a 'ubicacion'
    public function ubicacion()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function entrances() {
        return $this->hasMany(Entrance::class);
    }

    public function outputs() {
        return $this->hasMany(Output::class);
    }

    public function loans() {
        return $this->hasMany(Loan::class);
    }

    // Accessor para obtener la ubicación completa - CORREGIDO
    public function getUbicacionCompletaAttribute()
    {
        if ($this->ubicacion) {
            return $this->ubicacion->ubicacion_completa;
        }
        return null;
    }

    // Accessor para compatibilidad con el campo antiguo 'location'
    public function getLocationAttribute($value)
    {
        // Si hay una relación de ubicación, usar esa
        if ($this->location_id && $this->ubicacion) {
            return $this->ubicacion->ubicacion_completa;
        }
        // Si no, devolver el valor del campo string (para compatibilidad)
        return $value;
    }
}
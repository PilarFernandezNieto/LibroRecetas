<?php

namespace App\Models;

use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingrediente extends Model
{
    use HasFactory, HasSlug;


    protected $fillable = ['nombre', 'imagen', 'descripcion'];

    public function recetas()
    {
        return $this->belongsToMany(Receta::class, 'receta_ingredientes');
    }
}

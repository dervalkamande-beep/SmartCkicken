<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bloc extends Model
{
    use HasFactory;

    protected $table = 'bloc';

    protected $primaryKey = 'id_bloc';

    protected $fillable = [
        'label_bloc',
    ];

    public function produits(): HasMany
    {
        return $this->hasMany(Produit::class, 'id_bloc', 'id_bloc');
    }

    public function vaccins(): BelongsToMany
    {
        return $this->belongsToMany(Vaccin::class, 'bloc_vaccin', 'id_bloc', 'id_vaccin')->withTimestamps();
    }
}

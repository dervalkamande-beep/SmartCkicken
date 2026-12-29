<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produit extends Model
{
    use HasFactory;
    
    protected $table = 'produit';

    protected $primaryKey = 'id_produit';

    protected $fillable = [
        'label_produit',
        'description_produit',
        'type_produit',
        'quantite_produit',
        'prix_produit',
        'id_user',
        'id_bloc',
    ];

    protected function casts(): array
    {
        return [
            'quantite_produit' => 'integer',
            'prix_produit' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function bloc(): BelongsTo
    {
        return $this->belongsTo(Bloc::class, 'id_bloc', 'id_bloc');
    }
    public function lignes()
{
    return $this->hasMany(LigneCommande::class, 'id_produit');
}

}

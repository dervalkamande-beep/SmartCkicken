<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commande extends Model
{
    use HasFactory;
    
    protected $table = 'commande';

    protected $primaryKey = 'id_commande';

    protected $fillable = [
        'date_commande',
        'total_commande',
        'statut_commande',
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'date_commande' => 'date',
            'total_commande' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
    public function lignes()
{
    return $this->hasMany(LigneCommande::class, 'id_commande');
}

}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LigneCommande extends Model
{
    protected $table = 'ligne_commande';
    public $incrementing = false;
    protected $primaryKey = null; // clé primaire composée (id_commande, id_produit)

    protected $fillable = ['id_commande', 'id_produit', 'quantite', 'prix_unitaire'];

    protected $casts = [
        'quantite' => 'int',
        'prix_unitaire' => 'float',
    ];

    public function commande()
    {
        return $this->belongsTo(Commande::class, 'id_commande');
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class, 'id_produit');
    }

}

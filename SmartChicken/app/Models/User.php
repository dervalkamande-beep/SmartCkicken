<?php

namespace App\Models;

use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

    class User extends Authenticatable implements JWTSubject
    {
        use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'user';
    protected $primaryKey = 'id_user';

    // Le mot de passe est dans la colonne password_user (et non « password »)
    protected $authPasswordName = 'password_user';

    protected $fillable = [
        'nom_user',
        'prenom_user',
        'email_user',
        'phone_user',
        'sexe_user',
        'login_user',
        'password_user',
        'statut_user',
    ];

    // Valeur par défaut (la même que dans la migration), connue dès la création de l'objet
    protected $attributes = [
        'statut_user' => 'ACTIF',
    ];

    // Jamais renvoyé dans les réponses JSON
    protected $hidden = [
        'password_user',
    ];

    protected function casts(): array
    {
        return [
            'password_user' => 'hashed', // hache automatiquement à l'enregistrement
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role', 'id_user', 'id_role')->withTimestamps();
    }

    public function produits()
    {
        return $this->hasMany(Produit::class, 'id_user');
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class, 'id_user');
    }

    /** Libellés des rôles, ex. ['ADMIN'] */
    public function nomsDesRoles(): array
    {
        return $this->roles->pluck('label_role')->all();
    }

    public function aUnRole(string ...$roles): bool
    {
        return $this->roles()->whereIn('label_role', $roles)->exists();
    }

    // ----- JWT -----
    public function getJWTIdentifier()
    {
        return $this->getKey(); // id_user, placé dans le claim « sub »
    }

    public function getJWTCustomClaims(): array
    {
        return ['roles' => $this->nomsDesRoles()]; // visibles par le frontend sans requête supplémentaire
    }

    }
    


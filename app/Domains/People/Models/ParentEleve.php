<?php

namespace App\Domains\People\Models;

use App\Domains\Core\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ParentEleve extends Model
{
    use HasFactory;

    protected $table = 'parents_eleves';

    protected $fillable = [
        'etablissement_id', 'user_id', 'nom', 'prenom', 'telephone', 'telephone2',
        'email', 'adresse', 'profession',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function eleves(): BelongsToMany
    {
        return $this->belongsToMany(Eleve::class, 'eleve_parent', 'parent_id', 'eleve_id')
            ->withPivot('lien', 'est_principal', 'peut_consulter')
            ->withTimestamps();
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }
}

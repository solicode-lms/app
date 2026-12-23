<?php

namespace Modules\PkgCreationProjet\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Modules\PkgCreationProjet\Models\Base\BaseProjet;
use Modules\PkgCreationTache\Models\Tache;

class Projet extends BaseProjet
{
    protected $with = [
        'filiere',
        'formateur',
    ];

    protected $casts = [
        'is_session_formation' => 'boolean',
    ];

    /**
     * Scope pour filtrer les projets qui sont des sessions de formation (ayant au moins une tâche de Live Coding N2).
     */
    public function scopeSessionsFormation($query)
    {
        return $query->whereHas('taches.phaseEvaluation', function ($q) {
            $q->where('code', 'N2');
        });
    }

    /**
     * Détermine si le projet est une session de formation didactique (comporte une tâche de Live Coding N2).
     */
    public function isSessionFormation(): bool
    {
        return $this->taches()->whereHas('phaseEvaluation', function ($q) {
            $q->where('code', 'N2');
        })->exists();
    }

    /**
     * Relation HasMany ordonnée vers Tache.
     */
    public function taches(): HasMany
    {
        return $this->hasMany(Tache::class, 'projet_id', 'id')
            ->orderBy('ordre', 'asc');
    }

    public static $user_column_name = 'formateur_id';

    /**
     * Attribut dynamique total_notes.
     */
    public function getTotalNotesAttribute(): float
    {
        return (float) $this->taches()->sum('note');
    }

    public function generateReference(): string
    {
        return $this->titre . (!empty($this->formateur) ? '-' . $this->formateur->reference : '');
    }

    /**
     * Représentation textuelle du projet (sans suffixes [Formateur] pour le rôle formateur).
     */
    public function __toString()
    {
        $titre = $this->titre ?? '';
        $user = Auth::user();
        if (!$user || !$user->hasRole('formateur')) {
            if ($this->formateur) {
                return $titre . ' [ ' . $this->formateur . ']';
            }
        }

        return $titre;
    }
}

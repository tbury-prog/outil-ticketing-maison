<?php

namespace App\Models;

use Database\Factories\CategorieFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Catégorie (parent_id null) ou sous-catégorie d'une application. Deux niveaux
 * au maximum (§ 6.4).
 */
class Categorie extends Model
{
    /** @use HasFactory<CategorieFactory> */
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = ['application_id', 'parent_id', 'nom', 'ordre', 'active'];

    protected $attributes = ['active' => true, 'ordre' => 0];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ordre' => 'integer'];
    }

    protected static function booted(): void
    {
        // Garde-fou de la contrainte « 2 niveaux max » (la validation de
        // l'API renvoie déjà une 422 avant d'arriver ici).
        static::saving(function (Categorie $categorie) {
            if ($categorie->parent_id === null) {
                return;
            }
            $parent = Categorie::find($categorie->parent_id);
            if ($parent === null || $parent->parent_id !== null) {
                throw new LogicException('Une sous-catégorie ne peut pas avoir de sous-catégorie.');
            }
            if ($parent->application_id !== $categorie->application_id) {
                throw new LogicException('Une sous-catégorie doit appartenir à la même application que son parent.');
            }
            if ($categorie->exists && $categorie->enfants()->exists()) {
                throw new LogicException('Une catégorie qui a des sous-catégories ne peut pas devenir une sous-catégorie.');
            }
        });
    }

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /** @return BelongsTo<Categorie, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'parent_id');
    }

    /** @return HasMany<Categorie, $this> */
    public function enfants(): HasMany
    {
        return $this->hasMany(Categorie::class, 'parent_id')->orderBy('ordre')->orderBy('nom');
    }

    /** « Catégorie › Sous-catégorie », ou le nom seul pour une catégorie. */
    public function cheminComplet(): string
    {
        return $this->parent ? $this->parent->nom.' › '.$this->nom : $this->nom;
    }
}

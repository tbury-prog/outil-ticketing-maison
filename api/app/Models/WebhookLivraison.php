<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Journal d'un envoi de webhook (§ 9) : charge utile, tentatives, résultat. */
class WebhookLivraison extends Model
{
    protected $table = 'webhook_livraisons';

    protected $fillable = ['webhook_id', 'evenement', 'payload', 'statut_http', 'tentatives', 'livre_le', 'derniere_erreur'];

    protected $attributes = ['tentatives' => 0];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'statut_http' => 'integer',
            'tentatives' => 'integer',
            'livre_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Webhook, $this> */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class);
    }

    public function estLivree(): bool
    {
        return $this->livre_le !== null;
    }
}

<?php

namespace App\Models;

use App\Enums\EvenementWebhook;
use Database\Factories\WebhookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Webhook sortant (§ 9). Rattaché à un service, il ne reçoit que les
 * événements des tickets de la source de ce service ; sans service, il reçoit
 * tout. Le secret (signature HMAC) est chiffré avec APP_KEY.
 */
class Webhook extends Model
{
    /** @use HasFactory<WebhookFactory> */
    use HasFactory;

    protected $fillable = ['service_id', 'url', 'evenements', 'secret', 'actif'];

    protected $hidden = ['secret'];

    protected $attributes = ['actif' => true];

    protected function casts(): array
    {
        return [
            'evenements' => 'array',
            'secret' => 'encrypted',
            'actif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return HasMany<WebhookLivraison, $this> */
    public function livraisons(): HasMany
    {
        return $this->hasMany(WebhookLivraison::class);
    }

    /** @return HasOne<WebhookLivraison, $this> */
    public function derniereLivraison(): HasOne
    {
        return $this->hasOne(WebhookLivraison::class)->latestOfMany();
    }

    public function ecoute(EvenementWebhook $evenement): bool
    {
        return in_array($evenement->value, $this->evenements ?? [], true);
    }

    /** Secret aléatoire de 64 caractères hexadécimaux. */
    public static function genererSecret(): string
    {
        return bin2hex(random_bytes(32));
    }
}

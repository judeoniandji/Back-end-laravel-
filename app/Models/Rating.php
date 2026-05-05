<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'order_id',
        'rater_id',
        'rated_id',
        'rater_type',
        'rated_type',
        'rating',
        'punctuality',
        'professionalism',
        'communication',
        'comment',
        'response',
        'responded_at',
        'is_visible',
        'is_approved',
    ];

    protected $casts = [
        'rating' => 'integer',
        'punctuality' => 'integer',
        'professionalism' => 'integer',
        'communication' => 'integer',
        'responded_at' => 'datetime',
        'is_visible' => 'boolean',
        'is_approved' => 'boolean',
    ];

    // ========== RELATIONS ==========

    /**
     * La commande associée à cette note
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * L'utilisateur qui donne la note
     */
    public function rater()
    {
        return $this->belongsTo(User::class, 'rater_id');
    }

    /**
     * L'utilisateur qui reçoit la note
     */
    public function rated()
    {
        return $this->belongsTo(User::class, 'rated_id');
    }

    // ========== SCOPES ==========

    /**
     * Scope pour les notes d'un client à un livreur
     */
    public function scopeClientToDriver($query)
    {
        return $query->where('rater_type', 'client')->where('rated_type', 'driver');
    }

    /**
     * Scope pour les notes d'un livreur à un client
     */
    public function scopeDriverToClient($query)
    {
        return $query->where('rater_type', 'driver')->where('rated_type', 'client');
    }

    /**
     * Scope pour les notes visibles
     */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true)->where('is_approved', true);
    }

    /**
     * Scope pour les hautes notes
     */
    public function scopeHighRating($query, $min = 4)
    {
        return $query->where('rating', '>=', $min);
    }

    // ========== ACCESSORS ==========

    /**
     * Note moyenne arrondie
     */
    public function getRatingFormattedAttribute(): string
    {
        return number_format($this->rating, 1);
    }

    /**
     * Note en étoiles (HTML)
     */
    public function getStarsAttribute(): string
    {
        $full = floor($this->rating);
        $half = ($this->rating - $full) >= 0.5;
        $empty = 5 - ceil($this->rating);

        $stars = str_repeat('★', $full);
        $stars .= $half ? '½' : '';
        $stars .= str_repeat('☆', $empty);

        return $stars;
    }

    // ========== HELPERS ==========

    /**
     * Vérifier si la note peut être modifiée
     */
    public function isEditable(): bool
    {
        return $this->created_at->diffInHours(now()) < 24;
    }

    /**
     * Ajouter une réponse à la note
     */
    public function addResponse(string $response): bool
    {
        return $this->update([
            'response' => $response,
            'responded_at' => now(),
        ]);
    }

    /**
     * Calculer la note globale à partir des sous-notes
     */
    public static function calculateAverage(array $ratings): float
    {
        $validRatings = array_filter($ratings, fn($r) => !is_null($r) && $r >= 1 && $r <= 5);
        if (empty($validRatings)) {
            return 0;
        }
        return round(array_sum($validRatings) / count($validRatings), 1);
    }
}

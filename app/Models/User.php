<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName, HasAvatar, MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable, HasRoles;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'country_id',
        'preferred_currency_id',
        'phone',
        'email',
        'profile_photo_path',
        'is_active',
        'is_approved',
        'is_banned',
        'password',
        'deleted_by',
        'email_verified_at',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'full_name',
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_approved' => 'boolean',
            'is_banned' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime'
        ];
    }
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return (str_ends_with($this->email, '@livrago.ga') || str_ends_with($this->email, '@gmail.com')) && $this->hasVerifiedEmail();
        }

        return true;
    }
    public function sendEmailVerificationNotification()
    {
        $this->notify(new class extends VerifyEmail {
            public function toMail($notifiable)
            {
                return (new MailMessage)
                    ->subject('Vérification de votre compte Upesi')
                    ->greeting('Bonjour ' . $notifiable->first_name . ' !')
                    ->line('Merci de vous être inscrit sur Upesi Market. Il ne vous reste qu\'une étape.')
                    ->line('Veuillez cliquer sur le bouton ci-dessous pour valider votre adresse e-mail.')
                    ->action('Vérifier mon compte', $this->verificationUrl($notifiable))
                    ->line('Si vous n\'avez pas créé de compte, vous pouvez ignorer cet e-mail.')
                    ->salutation('L\'équipe Upesi');
            }
        });
    }

    /**
     * Boot du modèle - Création automatique du wallet
     */
    protected static function booted()
    {
        static::created(function ($user) {
            // 1. On récupère la devise du pays de l'user (ou XAF par défaut)
            if (\Spatie\Permission\Models\Role::where('name', 'customer')->exists()) {
                $user->assignRole('customer');
            }
            $currencyCode = config('app.base_currency');

            $currency = Currency::where('code', $currencyCode)->first();

            if ($currency) {
                // 2. Création du premier portefeuille
                // Note: On suppose que createWalletForCurrency retourne l'objet Wallet créé
                $user->createWalletForCurrency($currency->id);

                // 3. Attribution de la devise préférée
                // On utilise updateQuietly pour ne pas déclencher d'autres événements en boucle
                $user->updateQuietly([
                    'preferred_currency_id' => $currency->id,
                ]);
            }
        });
    }

    /**
     * Crée un wallet pour une devise spécifique
     */
    public function createWalletForCurrency($currencyId)
    {
        return $this->wallet()->create([
            'currency_id' => $currencyId,
            'available_balance' => 0,
            'frozen_balance' => 0,
            'is_active' => true,
        ]);
    }

    /**
     * Cette méthode indique à Filament quelle URL utiliser pour l'avatar
     */
    public function getFilamentAvatarUrl(): ?string
    {
        if ($this->profile_photo_path) {
            return asset('storage/' . $this->profile_photo_path);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->full_name) . '&color=FFFFFF&background=FF9100';
    }

    /**
     * Cette méthode pour Filament
     */
    public function getFilamentName(): string
    {
        return $this->full_name;
    }

    /**
     * Accesseur pour le nom complet
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    // /**
    //  * Accesseur pour l'URL de la photo de profil
    //  */
    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo_path) {
            return asset('storage/' . $this->profile_photo_path);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->full_name) . '&color=FFFFFF&background=FF9100';
    }

    // ==================== RELATIONS ====================

    /**
     * Pays de l'utilisateur
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Devise préférée de l'utilisateur
     */
    public function preferredCurrency()
    {
        return $this->belongsTo(Currency::class, 'preferred_currency_id');
    }

    /**
     * Utilisateur qui a supprimé cet utilisateur
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Profil utilisateur
     */


    /**
     * Portefeuille (un par devise)
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }


    /**
     * Transactions sur tous les wallet
     */
    public function walletTransactions(): HasManyThrough
    {
        return $this->hasManyThrough(
            WalletTransaction::class,
            Wallet::class,
            'user_id',
            'wallet_id',
            'id',
            'id'
        );
    }

    public function isKycCompliant(): bool
    {
        $kyc = $this->kycVerification;

        if (!$kyc || $kyc->status !== 'approved') return false;

        // Logique spécifique :
        if ($this->hasRole('transporteur')) {
            return $kyc->document_type === 'driving_license';
        }

        return true;
    }

    /**
     * Abonnements push
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    // ==================== SCOPES ====================

    /**
     * Scope pour les utilisateurs actifs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope pour les utilisateurs approuvés
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope pour les utilisateurs bannis
     */
    public function scopeBanned($query)
    {
        return $query->where('is_banned', true);
    }

    // App\Models\User.php

// ========== RELATIONS AVEC RATINGS ==========

    /**
     * Notes données par cet utilisateur
     */
    public function ratingsGiven()
    {
        return $this->hasMany(Rating::class, 'rater_id');
    }

    /**
     * Notes reçues par cet utilisateur
     */
    public function ratingsReceived()
    {
        return $this->hasMany(Rating::class, 'rated_id');
    }

    /**
     * Notes données à des livreurs (si client)
     */
    public function ratingsToDrivers()
    {
        return $this->hasMany(Rating::class, 'rater_id')
            ->where('rated_type', 'driver');
    }

    /**
     * Notes données à des clients (si livreur)
     */
    public function ratingsToClients()
    {
        return $this->hasMany(Rating::class, 'rater_id')
            ->where('rated_type', 'client');
    }

    /**
     * Notes reçues en tant que livreur
     */
    public function ratingsAsDriver()
    {
        return $this->hasMany(Rating::class, 'rated_id')
            ->where('rated_type', 'driver');
    }

    /**
     * Notes reçues en tant que client
     */
    public function ratingsAsClient()
    {
        return $this->hasMany(Rating::class, 'rated_id')
            ->where('rated_type', 'client');
    }

// ========== ACCESSOIRES POUR RATING MOYEN ==========

    /**
     * Note moyenne en tant que livreur
     */
    public function getDriverAverageRatingAttribute(): float
    {
        return round($this->ratingsAsDriver()->avg('rating') ?? 0, 1);
    }

    /**
     * Note moyenne en tant que client
     */
    public function getClientAverageRatingAttribute(): float
    {
        return round($this->ratingsAsClient()->avg('rating') ?? 0, 1);
    }

    /**
     * Nombre total de notes reçues
    */
    public function getTotalRatingsReceivedAttribute(): int
    {
        return $this->ratingsReceived()->count();
    }

    /**
     * Pourcentage de recommandation
    */
    public function getRecommendationRateAttribute(): int
    {
        $total = $this->ratingsReceived()->count();
        if ($total === 0) return 0;

        $positive = $this->ratingsReceived()->where('rating', '>=', 4)->count();
        return round(($positive / $total) * 100);
    }

    public function getDocumentStatus($documentType): string
    {
        $document = $this->documents()
            ->where('document_type', $documentType)
            ->latest()
            ->first();

        return $document ? $document->status : 'missing';
    }
}

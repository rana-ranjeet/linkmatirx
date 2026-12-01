<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'email_order_messages',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'role' => UserRole::class,
            'is_suspended' => 'boolean',
            'email_order_messages' => 'boolean',
        ];
    }

    public function advertiserProfile(): HasOne
    {
        return $this->hasOne(AdvertiserProfile::class);
    }

    public function publisherProfile(): HasOne
    {
        return $this->hasOne(PublisherProfile::class);
    }

    public function customQrCode(): HasOne
    {
        return $this->hasOne(PublisherQrCode::class, 'publisher_id');
    }

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class, 'publisher_id');
    }

    public function blogPosts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'author_id');
    }

    public function assignedArticles(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'assigned_writer_id');
    }

    public function favoriteWebsites(): BelongsToMany
    {
        return $this->belongsToMany(Website::class, 'website_favorites', 'advertiser_id', 'website_id')
            ->withTimestamps();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'advertiser_id');
    }

    public function publishedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'publisher_id');
    }

    public function sentOrderMessages(): HasMany
    {
        return $this->hasMany(OrderMessage::class, 'sender_id');
    }

    public function receivedOrderMessages(): HasMany
    {
        return $this->hasMany(OrderMessage::class, 'recipient_id');
    }

    public function publisherEarnings(): HasMany
    {
        return $this->hasMany(PublisherEarning::class, 'publisher_id');
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PublisherPayoutRequest::class, 'publisher_id');
    }

    public function buyerWallets(): HasMany
    {
        return $this->hasMany(BuyerWallet::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }
}

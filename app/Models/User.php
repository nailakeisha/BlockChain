<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use LogicException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    public const UPDATED_AT = 'update_at';

    public function getUpdatedAtColumn()
    {
        $columns = Schema::getColumnListing($this->getTable());

        if (in_array(static::UPDATED_AT, $columns, true)) {
            return static::UPDATED_AT;
        }

        return in_array('updated_at', $columns, true) ? 'updated_at' : static::UPDATED_AT;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_name',
        'user_email',
        'password',
        'role',
        'business_name',
        'nib',
        'nib_document',
        'business_address',
        'business_category',
        'verification_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->user_email;
    }

    public function contracts(): HasMany
    {
        return match ($this->role) {
            'client' => $this->clientContracts(),
            'vendor' => $this->vendorContracts(),
            default => throw new LogicException('Only client and vendor users participate in contracts.'),
        };
    }

    public function clientContracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'client_id', 'user_id');
    }

    public function vendorContracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'vendor_id', 'user_id');
    }
}

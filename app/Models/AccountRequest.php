<?php

namespace App\Models;

use App\Enums\AccountRequestStatus;
use App\Enums\UserRole;
use Database\Factories\AccountRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountRequest extends Model
{
    /** @use HasFactory<AccountRequestFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'requested_role',
        'phone',
        'notes',
        'status',
        'processed_by',
        'admin_notes',
        'processed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_role' => UserRole::class,
            'status' => AccountRequestStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Admin yang memproses pengajuan akun.
     *
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isPending(): bool
    {
        return $this->status === AccountRequestStatus::Diajukan;
    }

    public function isApproved(): bool
    {
        return $this->status === AccountRequestStatus::Disetujui;
    }

    public function isRejected(): bool
    {
        return $this->status === AccountRequestStatus::Ditolak;
    }
}

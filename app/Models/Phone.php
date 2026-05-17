<?php

namespace App\Models;

use App\Enums\PhoneStatus;
use App\Observers\PhoneObserver;
use Database\Factories\PhoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'number', 'contact_name', 'position', 'status'])]
#[ObservedBy(PhoneObserver::class)]
class Phone extends Model
{
    /** @use HasFactory<PhoneFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PhoneStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function callbacks(): HasMany
    {
        return $this->hasMany(Callback::class);
    }

    public function pendingCallbacks(): HasMany
    {
        return $this->hasMany(Callback::class)
            ->whereNull('completed_at')
            ->orderBy('scheduled_at');
    }
}

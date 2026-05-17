<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Enums\PhoneStatus;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'status'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
        ];
    }

    public function phones(): HasMany
    {
        return $this->hasMany(Phone::class);
    }

    public function sectors(): BelongsToMany
    {
        return $this->belongsToMany(Sector::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($term).'%']);
    }

    public function refreshStatus(): void
    {
        $total = $this->phones()->count();
        $contacted = $this->phones()->where('status', PhoneStatus::Contactado->value)->count();

        $newStatus = match (true) {
            $total === 0 || $contacted === 0 => CompanyStatus::NoContactado,
            $contacted === $total => CompanyStatus::Contactado,
            default => CompanyStatus::EnProceso,
        };

        if ($this->status !== $newStatus) {
            $this->status = $newStatus;
            $this->saveQuietly();
        }
    }
}

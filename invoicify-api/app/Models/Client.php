<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\PersonName;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'first_name', 'middle_name', 'last_name', 'email', 'phone'];

    /**
     * `name` is the combined display name used everywhere (lists, search, emails, reports).
     * - Editing first/middle/last rebuilds it.
     * - Setting only `name` (profile rename, old code, tests) fills the three parts from it.
     */
    protected static function booted(): void
    {
        static::saving(function (Client $client) {
            if ($client->isDirty(['first_name', 'middle_name', 'last_name'])) {
                $client->name = PersonName::compose($client->first_name, $client->middle_name, $client->last_name);
            } elseif ($client->isDirty('name')) {
                foreach (PersonName::split($client->name) as $field => $value) {
                    $client->{$field} = $value;
                }
            }
        });
    }

    /** The client's first (original) property. Use properties() for all of them. */
    public function property(): HasOne
    {
        return $this->hasOne(Property::class)->oldestOfMany();
    }

    /** The plan of the first property. Use plans() for all of them. */
    public function plan(): HasOne
    {
        return $this->hasOne(InstallmentPlan::class)->oldestOfMany();
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class)->orderBy('id');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(InstallmentPlan::class)->orderBy('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('due_date')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /* ---- Derived values (computed from the loaded invoices) ---- */

    /** Total still owed across the whole installment schedule. */
    public function getBalanceAttribute(): float
    {
        return round($this->invoices->sum(fn (Invoice $i) => $i->remaining), 2);
    }

    public function getNextDueDateAttribute(): ?\Carbon\Carbon
    {
        return $this->invoices->first(fn (Invoice $i) => ! $i->isPaid())?->due_date;
    }

    /** Overdue | Due Soon | Current | Fully Paid */
    public function getStatusAttribute(): string
    {
        if ($this->invoices->isEmpty()) {
            return 'Current';
        }

        $unpaid = $this->invoices->reject(fn (Invoice $i) => $i->isPaid());

        if ($unpaid->isEmpty()) {
            return 'Fully Paid';
        }
        if ($unpaid->contains(fn (Invoice $i) => $i->status === 'Overdue')) {
            return 'Overdue';
        }
        if ($unpaid->contains(fn (Invoice $i) => $i->status === 'Due Soon')) {
            return 'Due Soon';
        }

        return 'Current';
    }
}

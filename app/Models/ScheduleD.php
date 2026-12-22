<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\ScheduleDFields;

class ScheduleD extends Model
{
    use SoftDeletes;

    protected $table = 'schedule_ds';
    protected $fillable = [
        'reference', 'recipient_tin', 'recipient_name', 'payment_date',
        'gross_minor', 'withheld_minor', 'currency',
    ];
    protected $casts = [
        'payment_date' => 'date:Y-m-d',
        'gross_minor' => 'integer',
        'withheld_minor' => 'integer',
    ];

    public function scopeForCustomer(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customers::class, 'customer_id');
    }

    public function getGrossAmountAttribute(): string
    {
        return ScheduleDFields::formatMinor($this->gross_minor);
    }

    public function getWithheldAmountAttribute(): string
    {
        return ScheduleDFields::formatMinor($this->withheld_minor);
    }

    public function getNetAmountAttribute(): string
    {
        return ScheduleDFields::formatMinor($this->gross_minor - $this->withheld_minor);
    }
}

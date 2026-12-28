<?php

namespace App\Models;

use App\Models\Concerns\HasUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property ?string $currency
 * @property ?string $invoice_details
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class UserBillingInfo extends Model
{
    use HasUser;

    protected $table = 'user_billing_info';

    protected $fillable = [
        'user_id',
        'currency',
        'invoice_details',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $billingInfo): void {
            if ($billingInfo->currency !== null) {
                $normalized = strtolower(trim($billingInfo->currency));
                $billingInfo->currency = $normalized !== '' ? mb_substr($normalized, 0, 3) : null;
            }

            if ($billingInfo->invoice_details !== null) {
                try {
                    $cleaned = trim(mb_substr(strip_tags($billingInfo->invoice_details), 0, 1024));
                    $billingInfo->invoice_details = $cleaned !== '' ? $cleaned : null;
                } catch (\Throwable) {
                    $billingInfo->invoice_details = null;
                }
            }
        });
    }
}

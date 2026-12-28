<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_billing_info', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('currency', 3)->nullable();
            $table->text('invoice_details')->nullable();
            $table->timestamps();
        });

        $now = now();

        DB::table('users')
            ->select(['id', 'settings', 'profile', 'created_at'])
            ->where(function ($query) {
                $query->where('settings', 'like', '%"currency"%')
                    ->orWhere('profile', 'like', '%"billing"%');
            })
            ->orderBy('id')
            ->chunkById(500, function ($users) use ($now): void {
                $inserts = [];

                foreach ($users as $user) {
                    $settings = is_string($user->settings) && $user->settings !== ''
                        ? json_decode($user->settings, true)
                        : null;
                    $profile = is_string($user->profile) && $user->profile !== ''
                        ? json_decode($user->profile, true)
                        : null;

                    $hasCurrencyKey = is_array($settings) && array_key_exists('currency', $settings);
                    $hasBillingKey = is_array($profile) && array_key_exists('billing', $profile);

                    if (! $hasCurrencyKey && ! $hasBillingKey) {
                        continue;
                    }

                    $currency = null;
                    if ($hasCurrencyKey && is_scalar($settings['currency'])) {
                        $normalized = strtolower(trim((string) $settings['currency']));
                        if ($normalized !== '') {
                            $currency = mb_substr($normalized, 0, 3);
                        }
                    }

                    $invoiceDetails = null;
                    if ($hasBillingKey && is_scalar($profile['billing'])) {
                        $trimmed = trim((string) $profile['billing']);
                        if ($trimmed !== '') {
                            $invoiceDetails = $trimmed;
                        }
                    }

                    if ($currency !== null || $invoiceDetails !== null) {
                        $inserts[] = [
                            'user_id' => $user->id,
                            'currency' => $currency,
                            'invoice_details' => $invoiceDetails,
                            'created_at' => $user->created_at ?? $now,
                            'updated_at' => $now,
                        ];
                    }

                    $updates = [];

                    if ($hasCurrencyKey) {
                        unset($settings['currency']);
                        $updates['settings'] = empty($settings) ? null : json_encode($settings);
                    }

                    if ($hasBillingKey) {
                        unset($profile['billing']);
                        $updates['profile'] = empty($profile) ? null : json_encode($profile);
                    }

                    if (! empty($updates)) {
                        DB::table('users')
                            ->where('id', $user->id)
                            ->update($updates);
                    }
                }

                if (! empty($inserts)) {
                    DB::table('user_billing_info')->insertOrIgnore($inserts);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_billing_info');
    }
};

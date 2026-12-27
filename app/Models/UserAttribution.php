<?php

namespace App\Models;

use App\Models\Concerns\HasUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property ?string $source
 * @property ?string $medium
 * @property ?string $campaign
 * @property ?string $utm_id
 * @property bool $invited
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class UserAttribution extends Model
{
    use HasUser;

    protected $fillable = [
        'user_id',
        'source',
        'medium',
        'campaign',
        'utm_id',
        'invited',
    ];

    protected function casts(): array
    {
        return [
            'invited' => 'boolean',
        ];
    }

    /**
     * Normalize raw session/legacy tracking payloads into model attributes.
     *
     * @return array{source: ?string, medium: ?string, campaign: ?string, utm_id: ?string, invited: bool}
     */
    public static function attributesFromTracking(mixed $tracking, bool $invited = false): array
    {
        $source = null;
        $medium = null;
        $campaign = null;
        $utmId = null;

        if (! empty($tracking)) {
            if (is_array($tracking)) {
                $source = self::normalizeValue($tracking['source'] ?? $tracking['utm_source'] ?? null);
                $medium = self::normalizeValue($tracking['medium'] ?? $tracking['utm_medium'] ?? null);
                $campaign = self::normalizeValue($tracking['campaign'] ?? $tracking['utm_campaign'] ?? null);
                $utmId = self::normalizeValue($tracking['id'] ?? $tracking['utm_id'] ?? null);

                if ($source === null && $medium === null && $campaign === null && $utmId === null) {
                    $source = 'cpc';
                }
            } else {
                $source = 'cpc';
            }
        }

        return [
            'source' => $source,
            'medium' => $medium,
            'campaign' => $campaign,
            'utm_id' => $utmId,
            'invited' => $invited,
        ];
    }

    public function hasTracking(): bool
    {
        return ! empty($this->trackingFields());
    }

    /**
     * @return array<string, string>
     */
    public function trackingFields(): array
    {
        return array_filter([
            'source' => $this->source,
            'medium' => $this->medium,
            'campaign' => $this->campaign,
            'id' => $this->utm_id,
        ], fn (?string $value): bool => $value !== null && $value !== '');
    }

    public function summary(): string
    {
        return implode(' ', $this->trackingFields());
    }

    private static function normalizeValue(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, 191);
    }
}

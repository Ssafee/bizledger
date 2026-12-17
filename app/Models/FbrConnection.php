<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/** One company's own FBR Digital Invoicing credentials. Tokens are encrypted at rest. */
class FbrConnection extends Model
{
    use BelongsToCompany;

    public const SANDBOX = 'sandbox';

    public const PRODUCTION = 'production';

    protected $fillable = ['is_enabled', 'environment', 'seller_registration', 'sandbox_token', 'production_token', 'auto_submit'];

    protected $hidden = ['sandbox_token', 'production_token'];

    protected $attributes = ['is_enabled' => false, 'environment' => self::SANDBOX, 'auto_submit' => true];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean', 'auto_submit' => 'boolean', 'tested_at' => 'datetime',
            'sandbox_token' => 'encrypted', 'production_token' => 'encrypted',
        ];
    }

    public function token(?string $environment = null): ?string
    {
        return ($environment ?? $this->environment) === self::PRODUCTION ? $this->production_token : $this->sandbox_token;
    }

    public function isLive(): bool
    {
        return $this->is_enabled && $this->environment === self::PRODUCTION && filled($this->production_token);
    }

    /**
     * The form FBR expects: a 13-digit CNIC, or a 7-character NTN without its
     * check digit ("1234567-8" becomes "1234567"). Null if it is neither.
     */
    public static function normalizeRegistration(?string $value): ?string
    {
        $value = strtoupper(preg_replace('/\s+/', '', (string) $value));

        return match (true) {
            (bool) preg_match('/^\d{5}-?\d{7}-?\d\z/', $value) => str_replace('-', '', $value),
            (bool) preg_match('/^([A-Z0-9]{7})(-?\d)?\z/', $value, $m) => $m[1],
            default => null,
        };
    }
}

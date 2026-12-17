<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/** Log of every invoice call made to FBR. Tokens are never stored here. */
class FbrSubmission extends Model
{
    use BelongsToCompany;

    protected $guarded = ['company_id'];

    protected function casts(): array
    {
        return ['request' => 'array'];
    }
}

<?php

namespace App\Modules\Social\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Tokens criptografados com a APP_KEY. Nunca serializar para o cliente. */
class SocialAccountCredential extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['social_account_id', 'access_token', 'refresh_token', 'service_url'];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return ['access_token' => 'encrypted', 'refresh_token' => 'encrypted'];
    }
}

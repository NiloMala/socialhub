<?php

namespace App\Modules\Brands\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use BelongsToOrganization, HasUlids, SoftDeletes;

    protected $fillable = ['workspace_id', 'name', 'description', 'website'];

    public function kit(): HasOne
    {
        return $this->hasOne(BrandKit::class);
    }
}

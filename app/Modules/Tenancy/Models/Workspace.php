<?php

namespace App\Modules\Tenancy\Models;

use App\Modules\Brands\Models\Brand;
use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    use BelongsToOrganization, HasUlids;

    protected $fillable = ['name', 'slug'];

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }
}

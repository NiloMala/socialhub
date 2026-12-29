<?php

namespace App\Modules\Posts\Events;

use App\Modules\Posts\Models\Post;

/** Disparado quando todos os destinos terminaram (publicado, parcial ou falha). */
final class PostFinished
{
    public function __construct(public readonly Post $post) {}
}

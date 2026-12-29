<?php

namespace App\Modules\Campaigns\Services;

use Illuminate\Database\Eloquent\Model;

/** Saída padrão: campos do model sem as chaves internas. Datas "date" saem como YYYY-MM-DD. */
class Present
{
    public static function model(Model $model): array
    {
        $data = $model->only(['id', ...array_diff($model->getFillable(), ['workspace_id'])]);

        foreach ($model->getCasts() as $field => $cast) {
            if (isset($data[$field]) && in_array($cast, ['date', 'datetime'], true)) {
                $data[$field] = $cast === 'date' ? $data[$field]->toDateString() : $data[$field]->toIso8601ZuluString();
            }
        }

        return $data;
    }
}

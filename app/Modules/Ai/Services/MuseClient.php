<?php

namespace App\Modules\Ai\Services;

/** Meta Model API (modelos Muse), usada para textos e imagens. */
class MuseClient extends ChatClient
{
    public function __construct()
    {
        parent::__construct('muse');
    }
}

<?php

use Illuminate\Support\Facades\Route;

// Cada módulo registra as próprias rotas sob /api/v1.
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    require app_path('Modules/Identity/routes.php');
    require app_path('Modules/Tenancy/routes.php');
    require app_path('Modules/Brands/routes.php');
    require app_path('Modules/Social/routes.php');
    require app_path('Modules/Media/routes.php');
    require app_path('Modules/Posts/routes.php');
    require app_path('Modules/Insights/routes.php');
    require app_path('Modules/Board/routes.php');
    require app_path('Modules/Ai/routes.php');
    require app_path('Modules/Developers/routes.php');
    require app_path('Modules/Billing/routes.php');
    require app_path('Modules/Privacy/routes.php');
    require app_path('Modules/Campaigns/routes.php');
    require app_path('Modules/Automations/routes.php');
    require app_path('Modules/Analytics/routes.php');
});

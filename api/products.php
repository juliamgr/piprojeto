<?php
declare(strict_types=1);
require __DIR__ . '/marketplace-entry.php';

api_run('GET', function (): void {
    marketplace_require_schema();
    if (!query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='agro_moderation_status'")->fetchColumn()) {
        json_out(['success'=>false,'code'=>'MARKETPLACE_21_MIGRATION_MISSING','message'=>'Importe BACKEND/database/marketplace-2.1.sql no banco principal.'],503);
    }
    require_once __DIR__ . '/../BACKEND/app/catalog.php';
    $city = is_string($_GET['city'] ?? null) ? trim($_GET['city']) : 'Porto Alegre';
    json_out(['success' => true, 'city' => $city, 'products' => public_products($city)]);
});

<?php
declare(strict_types=1);
require __DIR__ . '/marketplace-entry.php';

api_run('GET', function (): void {
    marketplace_require_schema();
    $rows = query('SELECT c.ibge_code, c.name, c.region_id, r.name AS region_name
        FROM agro_cities c
        JOIN agro_regions r ON r.id = c.region_id
        ORDER BY r.name, c.name')->fetchAll();
    if (!$rows) {
        json_out([
            'success' => false,
            'code' => 'CITIES_EMPTY',
            'message' => 'A tabela de municípios está vazia. Importe a migração do marketplace e execute o importador de municípios do IBGE.'
        ], 503);
    }
    json_out([
        'success' => true,
        'cities' => array_map(static function (array $city): array {
            return [
                'code' => (int)$city['ibge_code'],
                'name' => $city['name'],
                'region' => $city['region_name']
            ];
        }, $rows)
    ]);
});

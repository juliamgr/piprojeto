<?php
// Cobertura de produtos cadastrados diretamente pelo administrador.
// A região é derivada de agro_cities.region_id; não duplicamos o dado.
function admin_product_regions(): array {
    return query('SELECT id,name FROM agro_regions ORDER BY name')->fetchAll();
}
function admin_product_cities(): array {
    return query("SELECT ibge_code,name,region_id FROM agro_cities WHERE uf='RS' ORDER BY name")->fetchAll();
}
function admin_product_saved_cities(int $id,bool $lock=false): array {
    return array_map('intval',query('SELECT city_ibge FROM agro_product_delivery_areas WHERE product_id=? ORDER BY city_ibge'.($lock?' FOR UPDATE':''),[$id])->fetchAll(PDO::FETCH_COLUMN));
}
function admin_product_validate_coverage(array $data): array {
    $region=integer($data['delivery_region_id'] ?? null,1,255);
    $requested=$data['delivery_cities'] ?? [];
    if (!is_array($requested) || count($requested)<1 || count($requested)>497) {
        throw new DomainException('Selecione pelo menos um município atendido na região.');
    }
    $valid=[];
    foreach(admin_product_cities() as $city) {
        if ((int)$city['region_id']===$region) $valid[(int)$city['ibge_code']]=true;
    }
    $codes=[];
    foreach($requested as $value) {
        $code=integer($value,1000000,9999999);
        if (!isset($valid[$code])) throw new DomainException('Selecione somente municípios cadastrados na região escolhida.');
        $codes[$code]=$code;
    }
    return array_values($codes);
}
// Usado igualmente na vitrine e no checkout. O alias p é da tabela products.
// Produtos legados sem seleção continuam restritos às cidades do config.php.
function admin_product_coverage_sql(): string {
    return '(EXISTS (SELECT 1 FROM agro_product_delivery_areas pa WHERE pa.product_id=p.id AND pa.city_ibge=?)
        OR (?=1 AND NOT EXISTS (SELECT 1 FROM agro_product_delivery_areas pa WHERE pa.product_id=p.id)))';
}

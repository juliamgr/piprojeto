<?php
require_once __DIR__.'/product-coverage.php';
// A partir da versão 2.1, estes métodos antigos não podem modificar anúncios.
// Mantidos como barreira explícita para integrações antigas; os agricultores usam agro_save_product().
function save_product(array $data,int $id): int { throw new DomainException('A administração não publica nem edita anúncios. Use o Portal do Agricultor.'); }
function move_stock(int $id,array $data): void { throw new DomainException('O estoque é administrado pelo agricultor. Cancelamentos de pedidos continuam usando update_order().'); }
function movement_labels(): array { return ['entrada'=>'Entrada','ajuste_entrada'=>'Correção (+)','ajuste_saida'=>'Correção (−)','reserva'=>'Reserva de pedido','cancelamento'=>'Devolução por cancelamento','doacao'=>'Doação','perda'=>'Perda / descarte']; }

function product_categories(): array {
    $defaults = ['Cestas','Folhas','Frutas','Legumes','Mel','Temperos','Ovos','Laticínio','Laticínios','Panificados','Tubérculos'];
    $existing = query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_unique(array_merge($defaults, $existing)));
}

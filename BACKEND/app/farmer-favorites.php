<?php
declare(strict_types=1);
require_once __DIR__.'/profile.php';
function favorite_farmer_ids(int $userId): array {
    return array_map('intval',query("SELECT v.profile_id FROM agro_farmer_favorites v JOIN agro_farmer_profiles f ON f.id=v.profile_id WHERE v.user_id=? AND f.verification_status='aprovado'",[$userId])->fetchAll(PDO::FETCH_COLUMN));
}
function set_farmer_favorite(int $userId,int $profileId,bool $selected): void {
    if (!$selected) { query('DELETE FROM agro_farmer_favorites WHERE user_id=? AND profile_id=?',[$userId,$profileId]); return; }
    query("INSERT INTO agro_farmer_favorites(user_id,profile_id) SELECT ?,id FROM agro_farmer_profiles WHERE id=? AND verification_status='aprovado' ON DUPLICATE KEY UPDATE profile_id=VALUES(profile_id)",[$userId,$profileId]);
    if (!in_array($profileId,favorite_farmer_ids($userId),true)) throw new DomainException('Esta loja não está disponível para favoritar.');
}

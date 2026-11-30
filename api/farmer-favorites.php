<?php
declare(strict_types=1);
require __DIR__.'/marketplace-entry.php';
require_once __DIR__.'/../BACKEND/app/farmer-favorites.php';
$method=$_SERVER['REQUEST_METHOD'];
if (!in_array($method,['GET','POST'],true)) {header('Allow: GET, POST');json_out(['success'=>false,'message'=>'Método não permitido.'],405);}
api_run($method,function() use($method): void {
    $user=current_customer();
    if (!$user) {
        if ($method==='POST') json_out(['success'=>false,'message'=>'Entre na sua conta para favoritar agricultores.'],401);
        json_out(['success'=>true,'loggedIn'=>false,'favorites'=>[]]);
    }
    if ($method==='POST') {
        $data=input_json(); $id=integer($data['profileId']??null,1,4294967295);
        if (!is_bool($data['selected']??null)) throw new DomainException('Selecione a ação desejada.');
        set_farmer_favorite((int)$user['id'],$id,$data['selected']);
    }
    json_out(['success'=>true,'loggedIn'=>true,'csrf'=>$_SESSION['csrf'],'favorites'=>favorite_farmer_ids((int)$user['id'])]);
});

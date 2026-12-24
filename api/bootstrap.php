<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
function respond(int $status, array $body): never { http_response_code($status); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }
function input(): array { $v=json_decode(file_get_contents('php://input'),true); if(!is_array($v)) respond(400,['success'=>false,'message'=>'JSON invalide','errors'=>['body'=>'Objet JSON attendu']]); return $v; }
function required(array $data, array $fields): void { $e=[]; foreach($fields as $f) if(!isset($data[$f]) || !is_string($data[$f]) || trim($data[$f])==='') $e[$f]='Champ obligatoire'; if($e) respond(422,['success'=>false,'message'=>'Validation échouée','errors'=>$e]); }
function user(): array { if(empty($_SESSION['user'])) respond(401,['success'=>false,'message'=>'Connexion requise']); return $_SESSION['user']; }
function creator(): array { $u=user(); if($u['role']!=='createur') respond(403,['success'=>false,'message'=>'Réservé aux créateurs']); return $u; }
function db(): PDO {
 static $pdo=null; if($pdo) return $pdo;
 $env=[]; $file=dirname(__DIR__).'/.env'; if(is_file($file)) foreach(file($file,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){if(str_contains($line,'=')&&!str_starts_with(trim($line),'#')) {[$k,$v]=explode('=',$line,2);$env[trim($k)]=trim($v);}}
 $get=fn($k,$default)=>getenv($k)!==false?getenv($k):($env[$k]??$default);
 $pdo=new PDO('mysql:host='.$get('DB_HOST','127.0.0.1').';port='.$get('DB_PORT','3306').';dbname='.$get('DB_NAME','trace').';charset=utf8mb4',$get('DB_USER','root'),$get('DB_PASSWORD',''),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); return $pdo;
}
function owned(PDO $db,int $id,array $u): array { $s=$db->prepare('SELECT * FROM enquetes WHERE id=?');$s->execute([$id]);$e=$s->fetch();if(!$e)respond(404,['success'=>false,'message'=>'Enquête introuvable']);if((int)$e['auteur_id']!==(int)$u['id'])respond(403,['success'=>false,'message'=>'Vous ne possédez pas cette enquête']);return $e; }

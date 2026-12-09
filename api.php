<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(int $code, array $payload): never { http_response_code($code); echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
$path = __DIR__ . '/private/scores.json';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    $data = is_file($path) ? json_decode((string)file_get_contents($path), true) : [];
    if (!is_array($data)) $data = [];
    $public = array_map(static fn($s) => ['initials'=>$s['initials'], 'score'=>(int)$s['score'], 'website'=>$s['website'] ?? '', 'date'=>$s['date']], $data);
    usort($public, static fn($a,$b) => ($b['score'] <=> $a['score']) ?: strcmp($a['date'],$b['date']));
    respond(200, ['scores'=>array_slice($public,0,100)]);
}
if ($method !== 'POST') { header('Allow: GET, POST'); respond(405,['error'=>'Metodo non consentito']); }
if (strlen((string)($_SERVER['CONTENT_LENGTH'] ?? '0')) > 4096) respond(413,['error'=>'Richiesta troppo grande']);
$input = json_decode((string)file_get_contents('php://input'),true);
if (!is_array($input)) respond(400,['error'=>'JSON non valido']);
$initials = strtoupper(trim((string)($input['initials'] ?? '')));
$score = filter_var($input['score'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>10000]]);
$email = trim((string)($input['email'] ?? ''));
$website = trim((string)($input['website'] ?? ''));
if (!preg_match('/^[A-Z]{3}$/D',$initials)) respond(422,['error'=>'Inserisci esattamente 3 lettere (A-Z)']);
if ($score === false) respond(422,['error'=>'Punteggio non valido']);
if (strlen($email)>254 || ($email !== '' && !filter_var($email,FILTER_VALIDATE_EMAIL))) respond(422,['error'=>'Email non valida']);
if ($website !== '') {
    if (strlen($website)>500 || !filter_var($website,FILTER_VALIDATE_URL)) respond(422,['error'=>'Sito web non valido']);
    $parts=parse_url($website);
    if (!$parts || !in_array(strtolower($parts['scheme']??''),['http','https'],true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) respond(422,['error'=>'Usa un URL http o https valido']);
}
if (!is_dir(dirname($path)) && !mkdir(dirname($path),0700,true)) respond(500,['error'=>'Archivio non disponibile']);
$fp=fopen($path,'c+');
if (!$fp || !flock($fp,LOCK_EX)) respond(500,['error'=>'Impossibile salvare']);
$raw=stream_get_contents($fp);
$data=$raw ? json_decode($raw,true) : [];
if (!is_array($data)) { flock($fp,LOCK_UN); fclose($fp); respond(500,['error'=>'Archivio danneggiato']); }
$data[]=['initials'=>$initials,'score'=>$score,'email'=>$email,'website'=>$website,'date'=>gmdate('c')];
if (count($data)>10000) $data=array_slice($data,-10000);
rewind($fp); ftruncate($fp,0);
$ok=fwrite($fp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE))!==false;
fflush($fp); flock($fp,LOCK_UN); fclose($fp);
if (!$ok) respond(500,['error'=>'Salvataggio fallito']);
respond(201,['ok'=>true]);

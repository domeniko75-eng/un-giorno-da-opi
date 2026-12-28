<?php
/* Riceve i risultati dall'applicativo e aggiunge una riga al registro. */
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function rispondi($codice, $ok, $errore)
{
    http_response_code($codice);
    echo json_encode(array('ok' => $ok, 'errore' => $errore));
    exit;
}

function testo($v, $max)
{
    if (!is_string($v)) {
        return '';
    }
    $v = trim(str_replace("\0", '', $v));
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max * 4);
}

function numero($v, $max)
{
    return is_numeric($v) ? (int) max(0, min($max, round((float) $v))) : 0;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rispondi(405, false, 'Metodo non ammesso');
}
$grezzo = file_get_contents('php://input', false, null, 0, 60001);
if ($grezzo === false || strlen($grezzo) > 60000) {
    rispondi(413, false, 'Dati troppo lunghi');
}
$p = json_decode($grezzo, true);
if (!is_array($p)) {
    rispondi(400, false, 'Dati non validi');
}

$nome = testo(isset($p['n']) ? $p['n'] : '', 60);
$cognome = testo(isset($p['c']) ? $p['c'] : '', 60);
$id = isset($p['id']) && is_string($p['id']) ? $p['id'] : '';
if ($nome === '' || $cognome === '' || !preg_match('/^[a-f0-9]{16,32}$/', $id)) {
    rispondi(400, false, 'Nome o cognome mancanti');
}

$m = array();
foreach ($MISSIONI as $k => $titolo) {
    if (isset($p['m'][$k]) && is_array($p['m'][$k])) {
        $r = $p['m'][$k];
        $m[$k] = array(
            'f' => numero(isset($r['f']) ? $r['f'] : 0, 100),
            'b' => numero(isset($r['b']) ? $r['b'] : 0, 100),
            'n' => numero(isset($r['n']) ? $r['n'] : 0, 999),
            's' => numero(isset($r['s']) ? $r['s'] : 0, 999999),
        );
    }
}
$o = array();
foreach ($APERTE as $k => $titolo) {
    $o[$k] = testo(isset($p['o'][$k]) ? $p['o'][$k] : '', 1500);
}

$riga = json_encode(array(
    'quando' => date('Y-m-d H:i:s'), 'id' => $id, 'nome' => $nome, 'cognome' => $cognome,
    'fine' => empty($p['fine']) ? 0 : 1, 'm' => $m, 'o' => $o,
), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
if ($riga === false) {
    rispondi(400, false, 'Testo non leggibile');
}

if (!is_dir($CARTELLA) && !@mkdir($CARTELLA, 0755) && !is_dir($CARTELLA)) {
    rispondi(500, false, 'Cartella dati non scrivibile');
}
$f = @fopen($REGISTRO, 'ab');
if (!$f) {
    rispondi(500, false, 'Registro non scrivibile');
}
flock($f, LOCK_EX);
$stato = fstat($f);
if ($stato['size'] > 20 * 1024 * 1024) {
    flock($f, LOCK_UN);
    rispondi(507, false, 'Registro pieno');
}
$dati = ($stato['size'] === 0 ? $INTESTAZIONE : '') . $riga . "\n";
$scritti = fwrite($f, $dati);
$chiuso = fflush($f);
flock($f, LOCK_UN);
fclose($f);
if ($scritti !== strlen($dati) || !$chiuso) {
    rispondi(500, false, 'Scrittura non riuscita');
}
rispondi(200, true, '');

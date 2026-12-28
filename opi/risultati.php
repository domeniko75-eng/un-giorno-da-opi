<?php
/* Pagina del docente: tabella dei risultati e scaricamento per Excel. */
require __DIR__ . '/config.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

function h($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function cella($v)
{
    $v = (string) $v;
    if (preg_match('/^\s*[=+\-@]/', $v)) {
        $v = "'" . $v; /* evita che Excel lo interpreti come formula */
    }
    return '"' . str_replace('"', '""', $v) . '"';
}

function media($r)
{
    if (!$r['m']) {
        return '';
    }
    $t = 0;
    foreach ($r['m'] as $x) {
        $t += $x['f'];
    }
    return (int) round($t / count($r['m']));
}

function minuti($r)
{
    $t = 0;
    foreach ($r['m'] as $x) {
        $t += $x['s'];
    }
    return (int) round($t / 60);
}

function dataIta($s)
{
    return date('d/m/Y H:i', strtotime($s));
}

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_name('opi_docente');
session_start();

$configurata = strlen($PASSWORD) >= 10;
$impronta = hash('sha256', $PASSWORD . __DIR__);
$errore = '';
if ($configurata && isset($_POST['password']) && is_string($_POST['password'])) {
    if (hash_equals($PASSWORD, $_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['docente'] = $impronta;
        header('Location: risultati.php');
        exit;
    }
    sleep(2);
    $errore = 'Password non corretta.';
}
if (isset($_POST['esci'])) {
    $_SESSION = array();
    session_destroy();
    header('Location: risultati.php');
    exit;
}
$dentro = $configurata && isset($_SESSION['docente']) && hash_equals($impronta, $_SESSION['docente']);

$tutte = array();
$ultime = array();
if ($dentro && is_file($REGISTRO)) {
    foreach (file($REGISTRO, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $riga) {
        $r = json_decode($riga, true);
        if (!is_array($r) || !isset($r['id'], $r['nome'], $r['cognome'], $r['quando'], $r['m'], $r['o'])) {
            continue;
        }
        $tutte[] = $r;
        $k = $r['id'] . '|' . $r['nome'] . '|' . $r['cognome'];
        if (!empty($ultime[$k]['fine'])) {
            $r['fine'] = 1; /* resta "consegnato" anche se poi rigioca una missione */
        }
        $ultime[$k] = $r;
    }
    uasort($ultime, function ($a, $b) {
        return strcasecmp($a['cognome'] . ' ' . $a['nome'], $b['cognome'] . ' ' . $b['nome']);
    });
}

if ($dentro && isset($_GET['scarica'])) {
    $registro = $_GET['scarica'] === 'registro';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="OPI_Modulo1_' . ($registro ? 'registro' : 'risultati') . '_' . date('Y-m-d') . '.csv"');
    $testa = array('Ultimo invio', 'Cognome', 'Nome', 'Stato');
    foreach ($MISSIONI as $t) {
        $testa[] = $t . ' (primo %)';
        $testa[] = $t . ' (migliore %)';
    }
    $testa = array_merge($testa, array('Media primi tentativi', 'Minuti'), array_values($APERTE));
    echo "\xEF\xBB\xBF" . implode(';', array_map('cella', $testa)) . "\r\n";
    foreach ($registro ? $tutte : $ultime as $r) {
        $c = array(dataIta($r['quando']), $r['cognome'], $r['nome'], $r['fine'] ? 'Consegnato' : 'In corso');
        foreach ($MISSIONI as $k => $t) {
            $c[] = isset($r['m'][$k]) ? $r['m'][$k]['f'] : '';
            $c[] = isset($r['m'][$k]) ? $r['m'][$k]['b'] : '';
        }
        $c[] = media($r);
        $c[] = minuti($r);
        foreach ($APERTE as $k => $t) {
            $c[] = isset($r['o'][$k]) ? $r['o'][$k] : '';
        }
        echo implode(';', array_map('cella', $c)) . "\r\n";
    }
    exit;
}
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Risultati, Un giorno da OPI</title>
<style>
body{font:16px/1.5 system-ui,sans-serif;margin:0;padding:24px;color:#22313a;background:#fbf8f1}
main{max-width:1200px;margin:auto}h1{margin:0 0 4px}
.riga{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin:16px 0}
button,.btn{font:inherit;font-weight:600;padding:10px 16px;border-radius:10px;border:1px solid #1d6a72;background:#1d6a72;color:#fff;text-decoration:none;cursor:pointer}
.sec{background:#fff;color:#1d6a72}input{font:inherit;padding:10px;border:1px solid #6b7b84;border-radius:10px}
.tab{overflow-x:auto;background:#fff;border:1px solid #d9d3c4;border-radius:10px}
table{border-collapse:collapse;width:100%}th,td{padding:8px 10px;border-bottom:1px solid #e8e3d6;text-align:right;white-space:nowrap}
th:first-child,td:first-child{text-align:left}th{font-size:14px;background:#f2ecdd}
details{background:#fff;border:1px solid #d9d3c4;border-radius:10px;padding:12px 16px;margin:8px 0}
summary{cursor:pointer;font-weight:600}.pre{white-space:pre-wrap;overflow-wrap:anywhere;margin:0 0 12px}
.avviso{background:#fde8d8;border-radius:10px;padding:12px 16px}
</style></head><body><main>
<h1>Un giorno da OPI: risultati</h1>
<p id="http" class="avviso" hidden>Stai usando una connessione non protetta (http). Attiva il certificato SSL e usa l'indirizzo che comincia con https.</p>
<script>if(location.protocol==='http:'&&!/^(localhost|127\.)/.test(location.hostname))document.getElementById('http').hidden=false</script>
<?php if (!$configurata) { ?>
<p class="avviso">Manca la password. Apri <b>config.php</b>, scrivi una password di almeno 10 caratteri e ricarica il file sul sito.</p>
<?php } elseif (!$dentro) { ?>
<form method="post" class="riga"><label>Password docente <input type="password" name="password" required autocomplete="current-password"></label><button>Entra</button></form>
<?php if ($errore) { ?><p class="avviso" role="alert"><?php echo h($errore); ?></p><?php } ?>
<?php } else { ?>
<p><?php echo count($ultime); ?> discenti, <?php echo count($tutte); ?> invii registrati. Le percentuali sono quelle del primo tentativo.</p>
<div class="riga"><a class="btn" href="?scarica=risultati">Scarica per Excel</a><a class="btn sec" href="?scarica=registro">Scarica il registro completo</a>
<form method="post"><button class="sec" name="esci" value="1">Esci</button></form></div>
<?php if (!$ultime) { ?><p>Ancora nessun risultato. Gioca una missione di prova e ricarica questa pagina.</p><?php } else { ?>
<div class="tab"><table><thead><tr><th>Discente</th><th>Stato</th><?php foreach ($MISSIONI as $t) { ?><th><?php echo h($t); ?></th><?php } ?><th>Media</th><th>Minuti</th><th>Ultimo invio</th></tr></thead><tbody>
<?php foreach ($ultime as $r) { ?>
<tr><td><?php echo h($r['cognome'] . ' ' . $r['nome']); ?></td><td><?php echo $r['fine'] ? 'Consegnato' : 'In corso'; ?></td>
<?php foreach ($MISSIONI as $k => $t) { ?><td><?php echo isset($r['m'][$k]) ? (int) $r['m'][$k]['f'] . '%' : ''; ?></td><?php } ?>
<td><b><?php echo media($r) === '' ? '' : media($r) . '%'; ?></b></td><td><?php echo minuti($r); ?></td><td><?php echo h(dataIta($r['quando'])); ?></td></tr>
<?php } ?>
</tbody></table></div>
<h2>Risposte aperte</h2>
<?php foreach ($ultime as $r) { ?>
<details><summary><?php echo h($r['cognome'] . ' ' . $r['nome']); ?></summary>
<?php foreach ($APERTE as $k => $t) { ?><p><b><?php echo h($t); ?></b></p><p class="pre"><?php echo !empty($r['o'][$k]) ? h($r['o'][$k]) : 'Non risposta'; ?></p><?php } ?>
</details>
<?php } } } ?>
</main></body></html>

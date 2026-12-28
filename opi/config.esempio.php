<?php
/* UNICA COSA DA MODIFICARE: scrivi una password tra gli apici, almeno 10 caratteri.
   Serve a te per aprire risultati.php. Non usare una password che usi altrove.
   Evita l'apice semplice (') e la barra rovesciata (\). */
$PASSWORD = '';


/* Da qui in giù non serve toccare nulla. */
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Rome');

$CARTELLA = __DIR__ . '/dati';
/* Il registro ha estensione .php e comincia con "exit": chi prova ad aprirlo dal browser vede una pagina vuota. */
$REGISTRO = $CARTELLA . '/registro.php';
$INTESTAZIONE = "<?php exit; ?>\n";

$MISSIONI = array(
    'm1' => 'Accoglienza', 'm2' => 'Caccia ai rischi', 'm3' => 'Osservazione', 'm4' => 'Litigio',
    'm5' => 'Pasto', 'm6' => 'Chiamata 112', 'm7' => 'Chat genitori', 'm8' => 'Escape room',
);
$APERTE = array(
    'm1' => 'Risposta alla mamma', 'm3' => 'Osservazione riscritta',
    'd1' => 'Scelta da rifare', 'd2' => 'Limite del ruolo',
);

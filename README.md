# Un giorno da OPI

Simulazioni pratiche per il Modulo 1 del corso Operatore per l'Infanzia (OPI).
Il discente affronta otto missioni ambientate in un nido inventato, dall'accoglienza all'escape room finale, e i risultati arrivano al docente.

## Contenuto

| File | A cosa serve |
|---|---|
| `docs/index.html` | Demo per GitHub Pages: si gioca, ma i risultati non vengono registrati |
| `opi/index.html` | L'applicativo completo, immagini comprese |
| `opi/invia.php` | Riceve i risultati e li aggiunge al registro |
| `opi/risultati.php` | Pagina del docente, con password e scaricamento per Excel |
| `opi/config.esempio.php` | Modello di configurazione, senza password |

## Installazione

Serve uno spazio web con PHP 7 o successivo. Non serve un database.

1. Copia `opi/config.esempio.php` e chiama la copia `config.php`.
2. In `config.php` scrivi una password di almeno 10 caratteri.
3. Carica la cartella `opi` sul sito, via FTP o dal pannello dell'hosting.
4. Completa una missione di prova e controlla che compaia in `opi/risultati.php`.

GitHub Pages non esegue PHP: per questo la demo in `docs` funziona senza registrare i risultati. Per la classe serve la cartella `opi` su un hosting con PHP.

## Da non pubblicare

- `opi/config.php` contiene la password del docente.
- `opi/dati/` contiene nomi e risposte dei discenti.

Il file `.gitignore` li esclude quando si usa Git. Se si caricano i file dal sito di GitHub, vanno esclusi a mano.

## Avvertenza

Nomi, bambini e servizio sono inventati. Le simulazioni non sostituiscono un corso certificato di primo soccorso né i protocolli del servizio.

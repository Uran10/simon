# Simon PHP — classifica JSON

Requisiti: PHP 8.1+ e server Apache (per la protezione `.htaccess`).

1. Carica la cartella su un hosting PHP con Apache.
2. Apri `index.php` via HTTPS (non come file locale).
3. Consenti a PHP di scrivere nella cartella `private/`.
4. Verifica che `https://tuodominio/private/scores.json` NON sia accessibile pubblicamente (deve restituire 403). Se usi Nginx, aggiungi esplicitamente una regola `location ^~ /private/ { deny all; }`.

Test locale: `php -S localhost:8000` consente di provare il gioco e l'API, ma il server integrato PHP **non applica .htaccess**: non usarlo per pubblicare dati personali.

L'API `GET api.php` restituisce i primi 100 risultati senza email; `POST api.php` registra un punteggio. L'email viene salvata in chiaro nel JSON privato: prevedi informativa privacy, retention e cancellazione dei dati secondo le norme applicabili. La convalida lato server non dimostra che il punteggio sia stato realmente ottenuto giocando: per una classifica competitiva occorre verificare le partite lato server, e introdurre anti-spam/rate limiting.

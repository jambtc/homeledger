# Test browser E2E

## Copertura

La suite Playwright usa esclusivamente utenti, movimenti ed email sintetici:

- Tema, login, dashboard, report, navigazione, pager condiviso, modali,
  contrasto badge, notifiche e modalita' scura a 320/390/768/1280 px.
- Unione duplicati da elenco e grid, selezione vuota, anteprima obsoleta,
  conservazione scelte, conferma e revoca con evidenze email.
- Accesso anonimo, utente ordinario, famiglia estranea e POST senza CSRF.
- Conferma di una bozza di accredito mantenendo `income`, click sulla card,
  associazione/revoca/riassociazione a un pagamento esistente e scarto tramite
  modale, con annullamento prima della conferma. Nessuna doppia transazione.

Questi test non contattano IMAP, SMTP, Telegram, LLM o banche reali. Le bozze
email vengono preparate come fixture gia' analizzate: parser e policy IMAP
restano coperti dai test unitari/funzionali, non da una casella reale in CI.
Non verificano la consegna di messaggi a servizi esterni o il service worker
offline: i contesti browser bloccano i service worker per isolare i flussi UI.

## GitHub Actions

Il job `Browser E2E (isolated fixtures)` del workflow CI parte su push ai
branch configurati e PR verso `develop` o `main`. Nessun segreto produzione.

1. Prepara MySQL dedicato `homeledger_sip41`, dipendenze PHP/Node e asset.
2. Installa Chromium tramite la versione Playwright del lockfile.
3. Applica migrazioni e carica tutte le fixture.
4. Avvia PHP solo su `127.0.0.1:8080` e attende risposta del login.
5. Esegue tutte le suite con flag espliciti e vieta `test.only`.
6. Conserva report HTML e screenshot per sette giorni, anche in caso di errore.
7. Ferma il server temporaneo. Non avvia alcun cron.

Il job PHP esistente continua separatamente a eseguire unitari e funzionali.
Il superamento locale non certifica un run GitHub: l'esito remoto va verificato
dopo pubblicazione del branch.

## Esecuzione locale

Servono PHP e Node con le dipendenze del progetto, oppure container equivalenti.
Preparare un database separato chiamato **esattamente `homeledger_sip41`**.
Impostare `DB_DSN`, `DB_USER` e `DB_PASSWORD` verso quel database, mai quello
personale; le variabili d'ambiente hanno precedenza sul `.env` locale.
I seed richiedono sia il nome del database sia il flag esplicito di consenso.

```bash
export YII_ENV=prod YII_DEBUG=0
export MAIL_USE_FILE_TRANSPORT=1 HL_LLM_ENABLED=0
export HL_EMAIL_IMPORT_MARK_SEEN=0 CRON_ENABLE_EMAIL_IMPORT=0
export HOMELEDGER_E2E_SEED=1
php yii migrate --interactive=0
php tests/e2e/seed.php
php tests/e2e/seed-merges.php
php tests/e2e/seed-emails.php
npm ci
npm run assets:sync
npx playwright install chromium
```

In un terminale con le stesse variabili database:

```bash
php -S 127.0.0.1:8080 -t web
```

In un altro terminale:

```bash
HOMELEDGER_E2E_URL=http://127.0.0.1:8080 \
HOMELEDGER_MERGE_E2E=1 HOMELEDGER_EMAIL_E2E=1 \
PLAYWRIGHT_HTML_OUTPUT_DIR=tests/_output/e2e-report PLAYWRIGHT_HTML_OPEN=never \
npm run test:e2e -- --forbid-only --reporter=line,html
```

Per browser gia' avviato con CDP e' supportata `HOMELEDGER_CDP_URL`.
Non esporre CDP su interfacce pubbliche.

Senza URL o flag richiesti, le relative suite vengono saltate intenzionalmente:
un run con test saltati non equivale alla verifica completa. Il job CI imposta
tutti i flag. `tests/_output/e2e/` contiene gli screenshot.

I test email eliminano le proprie fixture e il movimento creato; prima di
rieseguirli rilanciare `seed-emails.php`. Il saldo conto (SIP-044) e' coperto
dai test funzionali `AccountBalanceCest`, non da questa suite.

## Ultima verifica locale

2026-11-24: suite saldo rimossa con SIP-044; E2E non rieseguiti in locale
(nessun browser installato), da verificare con il job CI.

2026-11-14: 20 E2E superati senza test saltati (Chrome tramite CDP), 63 unitari
e 31 funzionali superati. Validati sintassi JavaScript/PHP, YAML del workflow
e flag di tutte le suite; verificato rifiuto dei quattro seed con database
non E2E o consenso mancante, senza rete. Screenshot mobile controllati.
Il download/avvio Chromium nel runner GitHub e il job remoto completo non
sono stati eseguiti localmente: si verificheranno al primo run del branch.

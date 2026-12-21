# Manuale setup mail, Telegram e LLM

## Stato

- Mail SMTP: operativa — reset password e comunicazioni applicative.
- Mail IMAP (SIP-025): **completato** — ogni utente configura la propria casella IMAP dal profilo; il cron importa le email in bozza per la review admin.
- Telegram: pianificato (post SIP-025).
- LLM: pianificato (classificatore opzionale).

## Mail SMTP

SMTP serve per email in uscita.

Variabili `.env`:

```env
MAIL_USERNAME=noreply@example.test
MAIL_PASSWORD=secret
MAIL_HOST=email-smtp.eu-west-1.amazonaws.com
MAIL_PORT=587
MAIL_SUPPORT=support@example.test
MAIL_FROM_NAME=HomeLedger
MAIL_USE_FILE_TRANSPORT=0
```

Per sviluppo locale:

```env
MAIL_USE_FILE_TRANSPORT=1
```

Con `MAIL_USE_FILE_TRANSPORT=1` Yii non invia email reali — scrive in `runtime/mail`.

## Mail IMAP per import movimenti (SIP-025)

### Architettura

- Ogni utente configura la propria casella IMAP da **Profilo → Email Import → Configura**.
- Le credenziali sono salvate nella tabella `user_imap_settings` (per utente, non per household).
- Il cron legge ogni casella abilitata ogni 5 minuti e crea bozze movimento per la household dell'utente.
- La review delle bozze è gestita dall'admin da **Email Import** nella sidebar.

### Flusso

```text
Utente configura IMAP nel profilo
  → is_enabled = 1
  → Cron ogni 5 min: legge casella via IMAP
  → Salva email in imported_emails (household dell'utente)
  → Parser regex estrae importo / data / merchant
  → Crea bozza in imported_transactions (status: to_review)
  → Admin apre Email Import → conferma o scarta
  → Movimento creato in transactions (source: email_import)
```

### Configurazione per utente (UI)

1. Aprire **Profilo → Email Import → Configura**.
2. Inserire host IMAP, porta, email/username, password.
3. Per Gmail: usare App Password (non la password dell'account).
4. Cliccare **Test connection** — deve riportare il numero di messaggi.
5. Abilitare **Enable automatic import** e salvare.

### Gmail — setup consigliato

1. Abilitare 2FA sull'account Gmail.
2. Creare App Password dedicata (Account Google → Sicurezza → App password).
3. Creare un filtro Gmail che inoltra automaticamente le email rilevanti a questa casella:
   - ricevute carta di credito / debito
   - pagamenti PayPal / Stripe
   - bollette e utenze
   - ricevute PagoPA
   - **non** newsletter o promozioni

Parametri Gmail:

```text
Host: imap.gmail.com
Port: 993
Encryption: SSL/TLS
Mailbox: INBOX
```

### Attivazione cron

Il cron è controllato da variabili `.env` del container `cron`:

```env
CRON_ENABLE_EMAIL_IMPORT=1
CRON_EMAIL_IMPORT_SCHEDULE=*/5 * * * *
```

Impostare `CRON_ENABLE_EMAIL_IMPORT=0` durante test o manutenzione.

### Stessa casella in locale e produzione

Per mantenere il cron locale attivo senza consumare le email non lette:

```env
CRON_ENABLE_EMAIL_IMPORT=1
HL_EMAIL_IMPORT_MARK_SEEN=0
```

Con `HL_EMAIL_IMPORT_MARK_SEEN=0` l'import apre IMAP in sola lettura e non
imposta il flag `\Seen`, anche negli import manuali. Corpo e allegati sono
letti con `FT_PEEK`. La deduplicazione locale evita di salvare nuovamente
messaggi gia' importati. Non occorre abilitare debug o cambiare `YII_ENV`.

In produzione usare `HL_EMAIL_IMPORT_MARK_SEEN=1`: i messaggi salvati vengono
marcati come letti. Se la variabile manca, il default e' 0 con `YII_ENV=dev`,
1 negli altri ambienti. Con `YII_ENV=prod` anche sul PC impostare quindi 0
esplicitamente nel solo `.env` locale, che non va pubblicato.

Se produzione legge per prima, la ricerca locale `UNSEEN` non trovera' piu'
quel messaggio: la sola lettura non garantisce che entrambi gli ambienti
importino tutto. Per copie indipendenti usare caselle distinte o l'import
manuale dell'intera casella. Non eseguire import reali come test automatico.

Le credenziali IMAP **non** vanno più nel `.env` — sono salvate in DB per ogni utente.

### Test manuale

```bash
# Tutti gli utenti abilitati
docker compose exec php php yii email-import/poll

# Utente specifico
docker compose exec php php yii email-import/poll --userId=1

# Solo lettura IMAP (no parsing)
docker compose exec php php yii email-import/read-emails

# Solo parsing email già lette
docker compose exec php php yii email-import/process-pending --householdId=1
```

### Migration

```bash
docker compose exec php php yii migrate --migrationPath=@app/migrations
```

La migration `m000000_000012_household_imap_settings` crea la tabella `user_imap_settings`.

---

## Telegram

Telegram non è fonte primaria. Serve per notifica e azione rapida.

Fase admin-first:

- un solo bot;
- un solo chat admin o gruppo admin;
- notifica quando arrivano nuove bozze;
- comandi rapidi per confermare o scartare;
- nessuna configurazione utente finché E2E admin non è stabile.

Variabili proposte:

```env
HL_TELEGRAM_ENABLED=0
HL_TELEGRAM_BOT_TOKEN=
HL_TELEGRAM_ADMIN_CHAT_ID=
HL_TELEGRAM_WEBHOOK_SECRET=
```

Creazione bot:

1. Aprire Telegram e scrivere a `@BotFather`.
2. Creare bot con `/newbot`.
3. Copiare token in `HL_TELEGRAM_BOT_TOKEN`.
4. Scrivere un messaggio al bot.
5. Recuperare `chat_id` via `getUpdates`.

Esempio test:

```bash
curl "https://api.telegram.org/bot${HL_TELEGRAM_BOT_TOKEN}/getUpdates"
```

Invio manuale:

```bash
curl -X POST "https://api.telegram.org/bot${HL_TELEGRAM_BOT_TOKEN}/sendMessage" \
  -d "chat_id=${HL_TELEGRAM_ADMIN_CHAT_ID}" \
  -d "text=HomeLedger test"
```

Flusso admin previsto:

```text
Email importata
  → bozza movimento
  → notifica Telegram admin
  → admin conferma/modifica/scarta da UI
  → in seguito: bottoni Telegram inline
```

## Telegram per user

Da implementare dopo admin funzionante.

Schema consigliato:

- aggiungere su `users` campi `telegram_chat_id`, `telegram_link_token`, `telegram_enabled`;
- profilo user mostra pulsante "Collega Telegram";
- app genera token one-time;
- user apre bot con `/start HL-{token}`;
- webhook verifica token e salva chat id;
- notifiche filtrate per household e permessi user.

Regola sicurezza:

- admin vede tutte bozze del nucleo;
- user vede solo bozze proprie o assegnate;
- bot non deve confermare movimenti fuori scope user.

---

## Credenziali cifrate (SIP-052)

La password IMAP (`user_imap_settings.imap_password`) e il token del bot (`users.telegram_bot_token`)
sono salvati cifrati, con il prefisso `enc:v1:`. Vengono decifrati solo quando servono: lettura della
casella, prova di connessione, verifica del bot, notifiche.

- Chiave: `APP_SECRET_HASH_KEY` nel `.env`, una per installazione (`openssl rand -hex 32`), diversa da
  `COOKIE_VALIDATION_KEY`. Il cron la riceve insieme alle altre variabili.
- Conservarne una copia fuori dal server, separata dai backup del database: senza la chiave le
  credenziali salvate non sono più leggibili e ogni utente deve reinserirle.
- Senza chiave, o con il valore d'esempio, le pagine IMAP e Telegram avvisano e rifiutano nuove
  credenziali; il resto dell'applicazione funziona.
- Le pagine non mostrano mai password e token: un campo vuoto mantiene il valore salvato; del token si
  vedono solo le ultime 4 cifre.
- Se la chiave cambia, le credenziali risultano da reinserire: nessun errore, solo un avviso nella
  pagina e una riga nel log (senza il valore).

Valori salvati prima della cifratura: restano leggibili finché non si lancia

```bash
docker compose exec php php yii credentials/encrypt
```

Il comando cifra quelli in chiaro e stampa solo i conteggi, compresi i valori rimasti in chiaro, che
devono essere 0. Si può rilanciare senza danni. Senza chiave termina con errore e non cambia niente.

Dopo la conversione conviene rigenerare la password per le app della casella e il token del bot:
quelli vecchi restano in chiaro nei backup già fatti.

---

## LLM

LLM opzionale. Deve migliorare classificazione, non sostituire regole deterministiche.

Pattern preso da Gold Manager:

- switch globale;
- provider configurabile;
- endpoint HTTP;
- modello configurabile;
- timeout alto ma finito;
- fallback se LLM non risponde.

Variabili proposte:

```env
HL_LLM_ENABLED=0
HL_LLM_PROVIDER=ollama
HL_LLM_ENDPOINT=http://ollama:11434/api/generate
HL_LLM_MODEL=qwen2:1.5b
HL_LLM_TIMEOUT_MS=30000
HL_LLM_CLASSIFY_ENABLED=0
```

Uso in HomeLedger:

```text
parser deterministico estrae importo/data/descrizione
  → regole locali cercano macro-categoria/sub-categoria
  → se confidenza bassa e HL_LLM_CLASSIFY_ENABLED=1: chiamata LLM
  → risposta JSON validata
  → se valida: suggerimento categoria
  → se non valida: resta "General / Generic"
```

Prompt deve chiedere solo JSON:

```json
{
  "macro_category": "string",
  "subcategory": "string",
  "confidence": 0.0,
  "reason": "string"
}
```

Vincoli:

- mai inviare credenziali, token, IBAN completo o dati sensibili non necessari;
- mascherare numeri carta e codici;
- timeout corto per non bloccare UI;
- chiamata asincrona in job, non in request web;
- loggare solo metadati, non corpo email completo.

---

## Ordine di lavoro

1. ✅ SMTP funzionante.
2. ✅ IMAP per-user: configurazione, test, import, review bozze.
3. ⬜ Telegram admin (notifica + confirm/discard inline).
4. ⬜ LLM classificazione opzionale.
5. ⬜ Telegram per user con permessi granulari.

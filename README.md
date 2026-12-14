# HomeLedger

PWA Yii2 per bilancio familiare.

Obiettivo: registrare entrate e uscite da smartphone, classificarle per macroarea e subcategoria, poi consultare riepiloghi annuali in tabella e grafici.

## Documentazione

- [Indice documentazione](docs/README.md)

## Scelte iniziali

- Nome progetto: `HomeLedger`
- Base tecnica: Yii2 + AdminLTE 3 + Bootstrap.
- Dati core: una tabella movimenti con tipo (`income` / `expense`), data, importo, macroarea, subcategoria, note.
- UI: mobile-first, installabile come PWA.

## Docker e persistenza dati

- `docker-compose.yml` include servizio `db` MySQL con volume nominato `homeledger-db-data`.
- I dati restano dopo `docker compose down` e `docker compose up`.
- I dati vengono rimossi solo con `docker compose down -v` (rimuove anche i volumi).
- Config default in `.env.example`: `DB_HOST=db`.

## Licenza

HomeLedger è distribuito con licenza GPL-3.0-or-later: vedi [LICENSE](LICENSE).

# Saldo conto

## Ambito

La dashboard mostra il saldo del conto nella barra con entrate, uscite e
netto dell'anno. Cambiare anno nei report non cambia il saldo conto.
Un solo conto nella valuta del nucleo familiare; nessuna sincronizzazione
con la banca.

## Inserire o aggiornare il saldo

1. In dashboard toccare la card "Saldo conto". Se il saldo non e' ancora
   impostato la card mostra "Imposta saldo".
   Serve il ruolo amministratore o capofamiglia; gli altri membri vedono
   il saldo ma non possono cambiarlo.
2. Inserire il saldo che si legge sul conto in quel momento, anche negativo.
   Virgola o punto per i decimali, senza separatori delle migliaia.
3. Salvare. Il saldo non crea movimenti e non modifica i report.

Ogni aggiornamento riparte da zero: data e ora sono quelle del salvataggio.
I saldi precedenti restano nel database come storico.

## Come si calcola

Saldo mostrato = saldo inserito + entrate - spese registrate dopo.

- Contano i movimenti con data successiva al giorno dell'aggiornamento e
  quelli dello stesso giorno inseriti dopo il salvataggio del saldo.
- Non contano i movimenti con data precedente, anche se inseriti dopo:
  si considerano gia' compresi nel saldo letto sul conto.
- I movimenti con data futura (per esempio rate) contano dal loro giorno.
- I duplicati uniti contano una volta sola.

Se cambia la valuta del nucleo, il saldo va inserito di nuovo.

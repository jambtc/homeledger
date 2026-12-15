# Saldo conto

## Ambito

La dashboard e i report mostrano il saldo del conto accanto a entrate, uscite
e netto. E' sempre il saldo di oggi: cambiare anno o filtri non lo cambia.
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
- Le spese "Da pagare" non contano: la card le mostra a parte, sotto il saldo.
  Quando risultano pagate contano dal giorno del pagamento, anche se la
  bolletta e' precedente all'ultimo aggiornamento del saldo.

## Pagato o da pagare

Ogni movimento ha uno stato. Le entrate risultano "Incassato". Le spese
inserite a mano, importate o generate da una rata risultano "Pagato" dal loro
giorno; prima sono "Da pagare". Una bolletta arrivata via email e' "Da pagare"
finche' non le si collega la ricevuta o non la si unisce al movimento del conto.

Se lo stato non e' giusto, toccare il badge nell'elenco dei movimenti: si puo'
segnare la spesa come pagata, indicando il giorno, o di nuovo da pagare.
Eliminare un'email importata non cambia lo stato del movimento.
Il filtro "Stato" dell'elenco mostra solo i movimenti pagati, da pagare o
incassati.

Se cambia la valuta del nucleo, il saldo va inserito di nuovo.

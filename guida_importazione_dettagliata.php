<?php
/**
 * GUIDA COMPLETA ALL'IMPORTAZIONE CSV
 * Spiega dettagliatamente come funziona il sistema di importazione
 */

include_once 'connessione.php';

// Verifica autenticazione
session_start();
if (!isset($_SESSION['ruolo'])) {
    header('Location: login.php');
    exit();
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guida Completa Importazione CSV</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .guida-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .sezione {
            margin: 30px 0;
            padding: 20px;
            border-left: 4px solid #007bff;
            background: #f8f9fa;
        }
        
        .importante {
            background: #fff3cd;
            border-left-color: #ffc107;
            border: 1px solid #ffeeba;
        }
        
        .attenzione {
            background: #f8d7da;
            border-left-color: #dc3545;
            border: 1px solid #f5c6cb;
        }
        
        .successo {
            background: #d4edda;
            border-left-color: #28a745;
            border: 1px solid #c3e6cb;
        }
        
        .code-block {
            background: #f4f4f4;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
            overflow-x: auto;
        }
        
        .csv-example {
            background: #e7f3ff;
            border: 1px solid #b3d7ff;
            border-radius: 4px;
            padding: 15px;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
        }
        
        .flow-step {
            display: flex;
            align-items: center;
            margin: 15px 0;
            padding: 15px;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
        }
        
        .step-number {
            background: #007bff;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .table-comparison {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        
        .table-comparison th,
        .table-comparison td {
            border: 1px solid #dee2e6;
            padding: 12px;
            text-align: left;
        }
        
        .table-comparison th {
            background: #f8f9fa;
            font-weight: bold;
        }
        
        .modalita-box {
            display: flex;
            gap: 20px;
            margin: 20px 0;
        }
        
        .modalita {
            flex: 1;
            padding: 20px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
        }
        
        .modalita-id {
            border-color: #007bff;
            background: #f0f8ff;
        }
        
        .modalita-nomi {
            border-color: #28a745;
            background: #f0fff0;
        }
        
        .toc {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .toc ul {
            list-style-type: none;
            padding-left: 0;
        }
        
        .toc li {
            margin: 8px 0;
        }
        
        .toc a {
            color: #007bff;
            text-decoration: none;
            padding: 5px 10px;
            display: block;
            border-radius: 4px;
            transition: background 0.2s;
        }
        
        .toc a:hover {
            background: #e9ecef;
        }
        
        .back-button {
            background: #6c757d;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            margin: 20px 0;
            transition: background 0.2s;
        }
        
        .back-button:hover {
            background: #5a6268;
            color: white;
        }
    </style>
</head>
<body>
    <div class="guida-container">
        <h1>📋 Guida Completa all'Importazione CSV</h1>
        <p><strong>Tutto quello che devi sapere per importare dati correttamente nel sistema</strong></p>

        <!-- Indice -->
        <div class="toc">
            <h3>📑 Indice dei Contenuti</h3>
            <ul>
                <li><a href="#concetti-base">1. Concetti Base dell'Importazione</a></li>
                <li><a href="#due-modalita">2. Le Due Modalità di Importazione</a></li>
                <li><a href="#priorita-id-nomi">2.1. Priorità ID vs Nomi: Comportamento Critico</a></li>
                <li><a href="#ordine-importazione">3. Ordine Corretto di Importazione</a></li>
                <li><a href="#modalita-id">4. Modalità ID: Come e Quando Usarla</a></li>
                <li><a href="#modalita-nomi">5. Modalità Nomi: Creazione Automatica</a></li>
                <li><a href="#esempi-pratici">6. Esempi Pratici Completi</a></li>
                <li><a href="#errori-comuni">7. Errori Comuni da Evitare</a></li>
                <li><a href="#risoluzione-problemi">8. Risoluzione Problemi</a></li>
            </ul>
        </div>

        <!-- Sezione 1: Concetti Base -->
        <div class="sezione" id="concetti-base">
            <h2>1. 🎯 Concetti Base dell'Importazione</h2>
            
            <div class="importante">
                <h4>⚠️ IMPORTANTE</h4>
                <p><strong>"Se usi ID esistenti, devono corrispondere a record già presenti. Se usi codici/nomi, il sistema creerà automaticamente i record nelle tabelle correlate."</strong></p>
            </div>

            <p>Il sistema di importazione è progettato per essere <strong>intelligente e flessibile</strong>. Può funzionare in due modi diversi a seconda dei dati che inserisci nel CSV:</p>

            <div class="flow-step">
                <div class="step-number">1</div>
                <div>
                    <strong>Analisi Automatica:</strong> Il sistema esamina ogni riga del CSV e determina automaticamente quale modalità usare in base ai dati presenti.
                </div>
            </div>

            <div class="flow-step">
                <div class="step-number">2</div>
                <div>
                    <strong>Gestione Intelligente:</strong> Se trova ID numerici li usa direttamente. Se trova nomi/codici, cerca prima se esistono, altrimenti li crea.
                </div>
            </div>

            <div class="flow-step">
                <div class="step-number">3</div>
                <div>
                    <strong>Collegamento Automatico:</strong> Indipendentemente dalla modalità usata, il risultato finale è sempre un collegamento tramite ID numerico nel database.
                </div>
            </div>
        </div>

        <!-- Sezione 2: Due Modalità -->
        <div class="sezione" id="due-modalita">
            <h2>2. 🔄 Le Due Modalità di Importazione</h2>

            <div class="modalita-box">
                <div class="modalita modalita-id">
                    <h4>📊 Modalità ID</h4>
                    <p><strong>Quando usarla:</strong> Hai già tutti i record nelle tabelle secondarie</p>
                    <p><strong>Cosa inserisci:</strong> ID numerici esistenti</p>
                    <p><strong>Cosa fa il sistema:</strong> Usa direttamente gli ID</p>
                    <div class="csv-example">
                        codice,descrizione,fornitore_id<br>
                        PROD001,Prodotto A,25<br>
                        PROD002,Prodotto B,26
                    </div>
                </div>

                <div class="modalita modalita-nomi">
                    <h4>📝 Modalità Nomi</h4>
                    <p><strong>Quando usarla:</strong> Vuoi creare/aggiornare tabelle automaticamente (non aggiorna il valore usato come chiave univoca es.codice_fornitore)</p>
                    <p><strong>Cosa inserisci:</strong> Nomi e codici testuali</p>
                    <p><strong>Cosa fa il sistema:</strong> Cerca o crea automaticamente</p>
                    <div class="csv-example">
                        codice,descrizione,codice_fornitore,ragione_sociale<br>
                        PROD001,Prodotto A,FOR001,"ACME Corp"<br>
                        PROD002,Prodotto B,FOR002,"Tech Solutions"
                    </div>
                </div>
            </div>

            <div class="importante">
                <h4>🔑 Regola di Priorità FONDAMENTALE</h4>
                <p>Se nel CSV sono presenti sia ID che nomi, il sistema <strong>usa sempre l'ID per primo</strong>. Solo se l'ID è vuoto, utilizza i nomi.</p>
                
                <div style="margin: 15px 0; padding: 15px; background: #fff; border: 2px solid #ffc107; border-radius: 6px;">
                    <h5 style="color: #856404; margin: 0 0 10px 0;">⚠️ ATTENZIONE: Comportamento con ID + Nomi</h5>
                    <p style="margin: 0;"><strong>Se fornisci sia fornitore_id che codice_fornitore/ragione_sociale, il sistema:</strong></p>
                    <ul style="margin: 8px 0;">
                        <li>✅ <strong>Usa l'ID</strong> per collegare il prodotto</li>
                        <li>❌ <strong>IGNORA completamente</strong> codice_fornitore e ragione_sociale</li>
                        <li>❌ <strong>NON aggiorna</strong> i dati del fornitore esistente</li>
                    </ul>
                    <p style="margin: 8px 0 0 0; font-weight: bold; color: #856404;">Per aggiornare i dati, lascia l'ID vuoto e usa solo i nomi!</p>
                </div>
            </div>
        </div>

        <!-- Sezione 2.1: Priorità ID vs Nomi -->
        <div class="sezione" id="priorita-id-nomi">
            <h2>2.1 🚨 Priorità ID vs Nomi: Comportamento Critico</h2>

            <div class="attenzione">
                <h4>⚠️ CASO CRITICO: CSV con ID + Nomi</h4>
                <p>Questo è uno dei comportamenti più fraintesi del sistema. Vediamo cosa succede:</p>
            </div>

            <h4>📋 Esempio Pratico Dettagliato:</h4>

            <p><strong>Database esistente (fornitori):</strong></p>
            <table class="table-comparison">
                <tr><th>id_fornitore</th><th>codice_fornitore</th><th>ragione_sociale</th></tr>
                <tr><td>1</td><td>FOR001</td><td>ACME Corporation</td></tr>
            </table>

            <p><strong>Il tuo CSV con ENTRAMBI ID e nomi:</strong></p>
            <div class="csv-example">
                codice,descrizione,fornitore_id,codice_fornitore,ragione_sociale<br>
                PROD001,Prodotto A,1,FOR002,"ACME Corp. S.r.l. NUOVO NOME"
            </div>

            <p><strong>Cosa ti aspetti (SBAGLIATO):</strong></p>
            <div class="code-block" style="background: #ffebee; border-color: #f44336;">
                ❌ Che il sistema aggiorni codice_prodotto e ragione_sociale a "FOR002" e "ACME Corp. S.r.l." i NUOVI NOMI<br>
                ❌ Che usi l'ID per verificare la corrispondenza
            </div>

            <p><strong>Cosa succede REALMENTE:</strong></p>
            <div class="code-block">
                <strong>Step 1:</strong> Sistema vede fornitore_id = 1
                <strong>Step 2:</strong> return 1; // ESCE SUBITO, non controlla altro!
                <strong>Step 3:</strong> codice_fornitore e ragione_sociale vengono IGNORATI
                <strong>Step 4:</strong> Prodotto collegato a fornitore ID 1
                <strong>Step 5:</strong> Fornitori rimane: "FOR001" e "ACME Corporation" (nomi vecchi)
            </div>

            <p><strong>Database finale (NESSUN aggiornamento):</strong></p>
            <table class="table-comparison">
                <tr><th>id_fornitore</th><th>codice_fornitore</th><th>ragione_sociale</th></tr>
                <tr><td>1</td><td>FOR001</td><td>ACME Corporation</td></tr>
            </table>

            <div class="importante">
                <h4>✅ Come Ottenere l'Aggiornamento</h4>
                <p><strong>Per aggiornare i dati del fornitore, usa questo CSV:</strong><br>
                ⚠️Visto che il primo dato (in questo caso codice_fornitore) viene usato come chiave univoca NON verrà modificato<br>
                ✅I dati dopo invece come ad esempio ragione_sociale verranno aggiornati</p>
                <div class="csv-example">
                    codice,descrizione,fornitore_id,codice_fornitore,ragione_sociale<br>
                    PROD001,Prodotto A,,FOR001,"ACME Corp. S.r.l. NUOVO NOME"
                </div>
                <p><strong>Nota:</strong> fornitore_id è <strong>vuoto</strong>, così il sistema usa i nomi e fa l'aggiornamento.</p>
            </div>

            <div class="successo">
                <h4>🎯 Regola Pratica</h4>
                <ul>
                    <li><strong>Vuoi solo collegare?</strong> → Usa solo ID</li>
                    <li><strong>Vuoi aggiornare/creare?</strong> → Usa solo nomi (lascia ID vuoto)</li>
                    <li><strong>Mai mescolare</strong> ID e nomi se vuoi aggiornamenti</li>
                </ul>
            </div>
        </div>

        <!-- Sezione 3: Ordine -->
        <div class="sezione" id="ordine-importazione">
            <h2>3. 📅 Ordine Corretto di Importazione</h2>

            <div class="attenzione">
                <h4>🚨 FONDAMENTALE: Rispetta Sempre Questo Ordine</h4>
                <p>L'ordine di importazione è <strong>critico</strong> per evitare errori e conflitti nei dati.</p>
            </div>

            <h4>✅ Sequenza Corretta:</h4>
            <div class="flow-step">
                <div class="step-number">1</div>
                <div><strong>Tabelle Secondarie</strong> - Senza dipendenze da altre tabelle (materiali, marche, fornitori, dettagli, allegati ecc...)</div>
            </div>
            <div class="flow-step">
                <div class="step-number">2</div>
                <div><strong>prodotti.csv</strong> - Tabella principale (dove ci sono tutti gli ID di riferimento relativi alle altre tabelle)</div>
            </div>

            <div class="successo">
                <h4>💡 Perché Questo Ordine?</h4>
                <p>La tabella <strong>prodotti</strong> contiene riferimenti (ID) alle altre tabelle. Se importi prima i prodotti, potresti tentare di collegare ID che non esistono ancora, causando errori.</p>
            </div>
        </div>

        <!-- Sezione 4: Modalità ID -->
        <div class="sezione" id="modalita-id">
            <h2>4. 🎯 Modalità ID: Come e Quando Usarla</h2>

            <h4>📋 Caratteristiche della Modalità ID:</h4>
            <ul>
                <li><strong>Veloce:</strong> Non deve cercare o creare nulla</li>
                <li><strong>Precisa:</strong> Collegamento diretto tramite ID</li>
                <li><strong>Sicura:</strong> Nessun rischio di duplicati o sovrascritture</li>
                <li><strong>Limitata:</strong> Richiede che i record esistano già</li>
            </ul>

            <h4>📊 Esempio Completo Modalità ID:</h4>
            <p><strong>Database esistente (fornitori):</strong></p>
            <table class="table-comparison">
                <tr><th>id_fornitore</th><th>codice_fornitore</th><th>ragione_sociale</th></tr>
                <tr><td>1</td><td>FOR001</td><td>ACME Corporation</td></tr>
                <tr><td>2</td><td>FOR002</td><td>Tech Solutions SpA</td></tr>
            </table>

            <p><strong>Il tuo CSV prodotti:</strong></p>
            <div class="csv-example">
                codice,descrizione,prezzo,fornitore_id<br>
                PROD001,Prodotto Alpha,25.50,1<br>
                PROD002,Prodotto Beta,18.00,2<br>
                PROD003,Prodotto Gamma,32.75,1
            </div>

            <p><strong>Risultato nel database (prodotti):</strong></p>
            <table class="table-comparison">
                <tr><th>id_prodotto</th><th>codice</th><th>descrizione</th><th>prezzo</th><th>id_fornitore</th></tr>
                <tr><td>10</td><td>PROD001</td><td>Prodotto Alpha</td><td>25.50</td><td>1</td></tr>
                <tr><td>11</td><td>PROD002</td><td>Prodotto Beta</td><td>18.00</td><td>2</td></tr>
                <tr><td>12</td><td>PROD003</td><td>Prodotto Gamma</td><td>32.75</td><td>1</td></tr>
            </table>

            <div class="attenzione">
                <h4>⚠️ Cosa Succede se l'ID Non Esiste?</h4>
                <p>Se usi <code>fornitore_id = 99</code> ma nel database non esiste un fornitore con ID 99, l'importazione <strong>fallirà con errore</strong>.</p>
            </div>
        </div>

        <!-- Sezione 5: Modalità Nomi -->
        <div class="sezione" id="modalita-nomi">
            <h2>5. 📝 Modalità Nomi: Creazione Automatica</h2>

            <h4>🔍 Come Funziona la Ricerca e Creazione:</h4>
            
            <div class="flow-step">
                <div class="step-number">1</div>
                <div><strong>Ricerca:</strong> Il sistema cerca se esiste già un record con quel codice_fornitore</div>
            </div>
            <div class="flow-step">
                <div class="step-number">2</div>
                <div><strong>Se Trovato:</strong> Usa l'ID esistente e aggiorna la ragione_sociale se diversa</div>
            </div>
            <div class="flow-step">
                <div class="step-number">3</div>
                <div><strong>Se Non Trovato:</strong> Crea un nuovo fornitore con codice e ragione sociale</div>
            </div>
            <div class="flow-step">
                <div class="step-number">4</div>
                <div><strong>Collegamento:</strong> Usa l'ID (esistente o nuovo) per collegare il prodotto</div>
            </div>

            <h4>📋 Esempio Dettagliato Modalità Nomi:</h4>

            <p><strong>Database iniziale (fornitori):</strong></p>
            <table class="table-comparison">
                <tr><th>id_fornitore</th><th>codice_fornitore</th><th>ragione_sociale</th></tr>
                <tr><td>1</td><td>FOR001</td><td>ACME Corporation</td></tr>
            </table>

            <p><strong>Il tuo CSV prodotti:</strong></p>
            <div class="csv-example">
                codice,descrizione,codice_fornitore,ragione_sociale<br>
                PROD001,Prodotto A,FOR001,"ACME Corporation"<br>
                PROD002,Prodotto B,FOR002,"Nuovo Fornitore SpA"<br>
                PROD003,Prodotto C,FOR001,"ACME Corp. S.r.l."
            </div>

            <p><strong>Processo step-by-step:</strong></p>

            <div class="code-block">
                <strong>PROD001:</strong> 
                - Cerca FOR001 → TROVATO (ID 1)
                - Ragione sociale uguale → Usa ID 1

                <strong>PROD002:</strong>
                - Cerca FOR002 → NON TROVATO
                - Crea nuovo: INSERT INTO fornitori (codice_fornitore, ragione_sociale) VALUES ('FOR002', 'Nuovo Fornitore SpA')
                - Nuovo ID generato: 2
                - Usa ID 2

                <strong>PROD003:</strong>
                - Cerca FOR001 → TROVATO (ID 1)  
                - Ragione sociale diversa → UPDATE fornitori SET ragione_sociale = 'ACME Corp. S.r.l.' WHERE id_fornitore = 1
                - Usa ID 1
            </div>

            <p><strong>Database finale (fornitori):</strong></p>
            <table class="table-comparison">
                <tr><th>id_fornitore</th><th>codice_fornitore</th><th>ragione_sociale</th></tr>
                <tr><td>1</td><td>FOR001</td><td>ACME Corp. S.r.l.</td></tr>
                <tr><td>2</td><td>FOR002</td><td>Nuovo Fornitore SpA</td></tr>
            </table>

            <p><strong>Database finale (prodotti):</strong></p>
            <table class="table-comparison">
                <tr><th>id_prodotto</th><th>codice</th><th>descrizione</th><th>id_fornitore</th></tr>
                <tr><td>10</td><td>PROD001</td><td>Prodotto A</td><td>1</td></tr>
                <tr><td>11</td><td>PROD002</td><td>Prodotto B</td><td>2</td></tr>
                <tr><td>12</td><td>PROD003</td><td>Prodotto C</td><td>1</td></tr>
            </table>

            <div class="importante">
                <h4>🔑 Punto Chiave: Aggiornamento vs Creazione</h4>
                <p>Il sistema usa <strong>codice_fornitore</strong> come chiave univoca. Se il codice esiste, aggiorna gli altri dati. Se non esiste, crea un nuovo record.</p>
            </div>
        </div>

        <!-- Sezione 6: Esempi Pratici -->
        <div class="sezione" id="esempi-pratici">
            <h2>6. 💼 Esempi Pratici</h2>

            <h4>🎯 Scenario Reale: Import Completo</h4>

            <p><strong>Passo 1: Importa tabelle secondarie per esempio fornitori.csv</strong></p>
            <div class="csv-example">
                codice_fornitore,ragione_sociale<br>
                FOR001,"ACME Corporation S.r.l."<br>
                FOR002,"Tech Solutions SpA"<br>
                FOR003,"Global Supplies Ltd"
            </div>

            <p><strong>Passo 2: Importa prodotti.csv (con modalità ID)</strong></p>
            <div class="csv-example">
                codice,descrizione,prezzo,fornitore_id,categoria_id<br>
                PROD001,"Componente Elettronico",25.50,1,1<br>
                PROD002,"Software Gestionale",299.00,2,3<br>
                PROD003,"Pezzo Meccanico",18.75,3,2
            </div>

            <p><strong>Alternativa Passo 2: prodotti.csv (con modalità nomi)</strong></p>
            <div class="csv-example">
                codice,descrizione,prezzo,codice_fornitore,ragione_sociale,nome_marca<br>
                PROD001,"Componente Elettronico",25.50,FOR001,"ACME Corporation S.r.l.","Euronics"<br>
                PROD002,"Software Gestionale",299.00,FOR002,"Tech Solutions SpA","Kanva"<br>
                PROD003,"Pezzo Meccanico",18.75,FOR003,"Global Supplies Ltd","TecnoBeast"
            </div>

            <div class="successo">
                <h4>✅ Risultato Finale</h4>
                <p>Entrambi gli approcci producono lo stesso risultato: prodotti correttamente collegati a fornitori e categorie tramite ID numerici nel database.</p>
            </div>
        </div>

        <!-- Sezione 7: Errori Comuni -->
        <div class="sezione errori-comuni" id="errori-comuni">
            <h2>7. ⚠️ Errori Comuni da Evitare</h2>

            <div class="attenzione">
                <h4>❌ Errore 1: Ordine di Importazione Sbagliato</h4>
                <p><strong>Problema:</strong> Importi prodotti prima dei fornitori</p>
                <p><strong>Conseguenza:</strong> Errori di chiave esterna o creazione di dati inconsistenti</p>
                <p><strong>Soluzione:</strong> Sempre tabelle secondarie prima, prodotti dopo</p>
            </div>

            <div class="attenzione">
                <h4>❌ Errore 2: ID Inesistenti</h4>
                <p><strong>Problema:</strong> Usi <code>fornitore_id = 99</code> ma non esiste</p>
                <p><strong>Conseguenza:</strong> Errore di importazione</p>
                <p><strong>Soluzione:</strong> Verifica che tutti gli ID esistano o usa la modalità nomi</p>
            </div>

            <div class="attenzione">
                <h4>❌ Errore 3: Modalità Mista Inconsistente</h4>
                <p><strong>Problema:</strong> Alcune righe con ID, altre con nomi nello stesso CSV</p>
                <p><strong>Conseguenza:</strong> Comportamento imprevedibile</p>
                <p><strong>Soluzione:</strong> Usa una modalità coerente per tutto il CSV</p>
            </div>

            <div class="attenzione">
                <h4>❌ Errore 4: Sovrascrittura Accidentale</h4>
                <p><strong>Problema:</strong> Usi modalità nomi e sovrascrivi dati esistenti</p>
                <p><strong>Esempio:</strong> Fornitore FOR001 passa da "ACME Corp" a "ACME SpA"</p>
                <p><strong>Soluzione:</strong> Controlla i dati esistenti prima dell'import</p>
            </div>

            <div class="attenzione">
                <h4>❌ Errore 5: Campi Obbligatori Vuoti</h4>
                <p><strong>Problema:</strong> Modalità nomi ma <code>codice_fornitore</code> vuoto</p>
                <p><strong>Conseguenza:</strong> Record non importato</p>
                <p><strong>Soluzione:</strong> Verifica che tutti i campi richiesti siano compilati</p>
            </div>
        </div>

        <!-- Sezione 8: Risoluzione Problemi -->
        <div class="sezione" id="risoluzione-problemi">
            <h2>8. 🔧 Risoluzione Problemi</h2>

            <h4>🚨 Se l'Importazione Fallisce:</h4>

            <div class="flow-step">
                <div class="step-number">1</div>
                <div><strong>Controlla l'ordine:</strong> Hai importato le tabelle secondarie prima dei prodotti?</div>
            </div>

            <div class="flow-step">
                <div class="step-number">2</div>
                <div><strong>Verifica gli ID:</strong> Se usi modalità ID, esistono tutti i record referenziati?</div>
            </div>

            <div class="flow-step">
                <div class="step-number">3</div>
                <div><strong>Controlla i nomi delle colonne:</strong> Corrispondono esattamente a quelli attesi?</div>
            </div>

            <div class="flow-step">
                <div class="step-number">4</div>
                <div><strong>Verifica l'encoding:</strong> Il file CSV ha caratteri speciali? Usa UTF-8.</div>
            </div>

            <div class="flow-step">
                <div class="step-number">5</div>
                <div><strong>Controlla i campi obbligatori:</strong> Tutti i campi richiesti sono compilati?</div>
            </div>

            <h4>🎯 Strategia di Test Raccomandata:</h4>

            <div class="successo">
                <ol>
                    <li><strong>Test con pochi record:</strong> Importa prima 2-3 righe di prova</li>
                    <li><strong>Verifica il risultato:</strong> Controlla che i dati siano corretti</li>
                    <li><strong>Import completo:</strong> Solo dopo aver verificato, procedi con tutti i dati</li>
                    <li><strong>Backup preventivo:</strong> Fai sempre un backup prima di import massivi</li>
                </ol>
            </div>

            <h4> 🚨 Cosa fare in caso di Errori:</h4>
            <div class="importante">
                <p>Se hai problemi persistenti, raccogli queste informazioni:</p>
                <ul>
                    <li>File CSV che stai cercando di importare</li>
                    <li>Messaggio di errore completo</li>
                    <li>Ordine di importazione che hai seguito</li>
                    <li>Modalità utilizzata (ID o nomi)</li>
                </ul>
            </div>
        </div>

        <!-- Footer -->
        <div class="sezione">
            <h3>🎯 Riepilogo Finale</h3>
            <div class="successo">
                <p><strong>Ricorda sempre:</strong></p>
                <ul>
                    <li>✅ <strong>Ordine corretto:</strong> Tabelle secondarie prima, prodotti dopo</li>
                    <li>✅ <strong>Modalità coerente:</strong> ID o nomi, ma non misti</li>
                    <li>✅ <strong>Test graduali:</strong> Pochi record prima, tutti dopo</li>
                    <li>✅ <strong>Backup sempre:</strong> Prima di ogni import importante</li>
                </ul>
            </div>
        </div>

        <div style="text-align: center; margin: 40px 0;">
            <a href="import.php" class="back-button">← Torna all'Importazione</a>
        </div>
    </div>
</body>
</html>

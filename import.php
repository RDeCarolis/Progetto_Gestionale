<?php
session_start();
if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include_once 'connessione.php';
require_once 'import_functions.php';
require_once 'export_functions.php';

$messaggio = '';
$errore = '';

// Configurazione delle tabelle e loro strutture
$tabelle_config = [
    'prodotti' => [
        'label' => 'Prodotti',
        'campi' => [
            'id_prodotto' => 'ID Prodotto (AUTO se vuoto)',
            'codice_prodotto' => 'Codice Prodotto (UNICO, OBBLIGATORIO)',
            'nome_prodotto' => 'Nome Prodotto (OBBLIGATORIO)',
            'materiale_id' => 'ID Materiale (opzionale se hai codice_materiale e nome_materiale)',
            'codice_materiale' => 'Codice Materiale (per auto-creazione)',
            'nome_materiale' => 'Nome Materiale (per auto-creazione)',
            'marca_id' => 'ID Marca (opzionale se hai nome_marca)',
            'nome_marca' => 'Nome Marca (per auto-creazione)',
            'fornitore_id' => 'ID Fornitore (opzionale se hai codice_fornitore e ragione_sociale)',
            'codice_fornitore' => 'Codice Fornitore (per auto-creazione)',
            'ragione_sociale' => 'Ragione Sociale Fornitore (per auto-creazione)',
            'dettagli_id' => 'ID Dettagli (opzionale se hai descrizione e specifiche)',
            'descrizione' => 'Descrizione (per auto-creazione dettagli)',
            'specifiche' => 'Specifiche (per auto-creazione dettagli)',
            'stato' => 'Stato Prodotto (opzionale)',
            'allegato1' => 'Percorso Allegato 1 (opzionale)',
            'allegato2' => 'Percorso Allegato 2 (opzionale)',
            'allegato3' => 'Percorso Allegato 3 (opzionale)',
            'allegato4' => 'Percorso Allegato 4 (opzionale)',
            'allegato5' => 'Percorso Allegato 5 (opzionale)',
            'allegato6' => 'Percorso Allegato 6 (opzionale)'
        ],
        'note' => 'IMPORTANTE: Se usi ID esistenti, devono corrispondere a record già presenti. Se usi codici/nomi, il sistema creerà automaticamente i record nelle tabelle correlate.'
    ],
    'materiali' => [
        'label' => 'Materiali',
        'campi' => [
            'id_materiale' => 'ID Materiale (AUTO se vuoto)',
            'codice_materiale' => 'Codice Materiale (OBBLIGATORIO)',
            'nome_materiale' => 'Nome Materiale (OBBLIGATORIO)'
        ],
        'note' => 'Se ID non specificato, verrà generato automaticamente.'
    ],
    'marche' => [
        'label' => 'Marche',
        'campi' => [
            'id_marca' => 'ID Marca (AUTO se vuoto)',
            'nome_marca' => 'Nome Marca (UNICO, OBBLIGATORIO)'
        ],
        'note' => 'Se ID non specificato, verrà generato automaticamente.'
    ],
    'fornitori' => [
        'label' => 'Fornitori',
        'campi' => [
            'id_fornitore' => 'ID Fornitore (AUTO se vuoto)',
            'codice_fornitore' => 'Codice Fornitore (OBBLIGATORIO)',
            'ragione_sociale' => 'Ragione Sociale (OBBLIGATORIO)'
        ],
        'note' => 'Se ID non specificato, verrà generato automaticamente.'
    ],
    'dettagli' => [
        'label' => 'Dettagli',
        'campi' => [
            'id_dettaglio' => 'ID Dettaglio (AUTO se vuoto)',
            'descrizione' => 'Descrizione (opzionale)',
            'specifiche' => 'Specifiche (opzionale)'
        ],
        'note' => 'Se ID non specificato, verrà generato automaticamente.'
    ]
];

// Gestione upload CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_csv') {
    $tabella = $_POST['tabella'] ?? '';
    
    if (!isset($tabelle_config[$tabella])) {
        $errore = "Tabella non valida selezionata.";
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $errore = "Errore nel caricamento del file CSV.";
    } else {
        $result = importCSVToTable($conn, $_FILES['csv_file']['tmp_name'], $tabella, $tabelle_config[$tabella]);
        
        if ($result['success']) {
            $messaggio = $result['message'];
        } else {
            $errore = $result['message'];
        }
    }
}

// Gestione export
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'export') {
    $tipo_export = $_POST['tipo_export'] ?? '';
    
    if ($tipo_export === 'database_completo') {
        $result = exportDatabaseToExcel($conn);
        if ($result['success']) {
            downloadFile($result['path']);
            exit;
        } else {
            $errore = $result['message'];
        }
    } elseif ($tipo_export === 'export_per_import') {
        $result = exportForImport($conn, $tabelle_config);
        if ($result['success']) {
            downloadFile($result['path']);
            exit;
        } else {
            $errore = $result['message'];
        }
    } elseif ($tipo_export === 'tabella_singola') {
        $tabella = $_POST['tabella_export'] ?? '';
        if (!empty($tabella)) {
            $result = exportSingleTableToExcel($conn, $tabella);
            if ($result['success']) {
                downloadFile($result['path']);
                exit;
            } else {
                $errore = $result['message'];
            }
        } else {
            $errore = "Seleziona una tabella per l'export.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import/Export Database</title>
    <link rel="stylesheet" href="style_import.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div class="import-container">
        <h1><i class="fas fa-database"></i> Gestione Import/Export Database</h1>
        
        <!-- Pulsante Guida Importazione -->
        <div style="text-align: center; margin: 20px 0;">
            <a href="guida_importazione_dettagliata.php" class="btn-guida" target="_blank">
                <i class="fas fa-question-circle"></i> 📋 Guida Completa Importazione
            </a>
            <p style="font-size: 14px; color: #666; margin: 8px 0;">
                <strong>Clicca qui per una spiegazione dettagliata di come funziona l'importazione</strong>
            </p>
        </div>
        
        <?php if ($messaggio): ?>
            <div class="messaggio successo">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($messaggio); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($errore): ?>
            <div class="messaggio errore">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($errore); ?>
            </div>
        <?php endif; ?>

        <!-- Sezione Import CSV -->
        <section class="sezione-import">
            <h2><i class="fas fa-upload"></i> Import CSV per Tabella</h2>
            
            <form method="post" enctype="multipart/form-data" id="formImport">
                <input type="hidden" name="action" value="import_csv">
                
                <div class="form-group">
                    <label for="tabella">
                        <i class="fas fa-table"></i> Seleziona Tabella da Aggiornare:
                    </label>
                    <select name="tabella" id="tabella" required onchange="mostraStrutturaTabella()">
                        <option value="">-- Scegli una tabella --</option>
                        <?php foreach ($tabelle_config as $nome => $config): ?>
                            <option value="<?php echo $nome; ?>"><?php echo $config['label']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="struttura-tabella" class="struttura-container">
                    <!-- Qui verrà mostrata la struttura della tabella selezionata -->
                </div>

                <div class="form-group">
                    <label for="csv_file">
                        <i class="fas fa-file-csv"></i> File CSV:
                    </label>
                    <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                    <small>Il file deve essere in formato CSV con separatore virgola (,)</small>
                </div>

                <button type="submit" class="btn-import">
                    <i class="fas fa-upload"></i> Importa CSV
                </button>
            </form>
        </section>

        <!-- Sezione Export -->
        <section class="sezione-export">
            <h2><i class="fas fa-download"></i> Export Database</h2>
            
            <!-- Export Database Completo -->
            <div class="export-option">
                <h3>Export Database Completo</h3>
                <p>Scarica tutto il database in un singolo file CSV contenente tutte le tabelle unite.</p>
                <form method="post" style="display: inline;">
                    <input type="hidden" name="action" value="export">
                    <input type="hidden" name="tipo_export" value="database_completo">
                    <button type="submit" class="btn-export">
                        <i class="fas fa-file-csv"></i> Scarica Database Completo (CSV)
                    </button>
                </form>
            </div>

            <!-- Export per Import (NUOVO) -->
            <div class="export-option" style="border: 2px solid #28a745; background: #f0fff0;">
                <h3><i class="fas fa-star"></i> Export per Import (RACCOMANDATO)</h3>
                <p>Scarica file CSV separati per ogni tabella, pronti per l'importazione. <strong>Riduce gli errori!</strong></p>
                <form method="post" style="display: inline;">
                    <input type="hidden" name="action" value="export">
                    <input type="hidden" name="tipo_export" value="export_per_import">
                    <button type="submit" class="btn-export-special">
                        <i class="fas fa-magic"></i> Scarica File per Import (ZIP)
                    </button>
                </form>
                <div style="margin-top: 10px; font-size: 14px; color: #28a745;">
                    ✅ Genera 5 file CSV nell'ordine corretto di importazione<br>
                    ✅ Header esatti per ogni tabella<br>
                    ✅ Pronto per modifiche e re-import
                </div>
            </div>

            <!-- Export Tabella Singola -->
            <div class="export-option">
                <h3>Export Tabella Singola</h3>
                <p>Scegli una tabella specifica da esportare in formato CSV (compatibile Excel).</p>
                <form method="post" id="formExportTabella">
                    <input type="hidden" name="action" value="export">
                    <input type="hidden" name="tipo_export" value="tabella_singola">
                    
                    <div class="form-group">
                        <label for="tabella_export">
                            <i class="fas fa-table"></i> Seleziona Tabella:
                        </label>
                        <select name="tabella_export" id="tabella_export" required>
                            <option value="">-- Scegli una tabella --</option>
                            <?php foreach ($tabelle_config as $nome => $config): ?>
                                <option value="<?php echo $nome; ?>"><?php echo $config['label']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-export">
                        <i class="fas fa-file-csv"></i> Scarica Tabella CSV
                    </button>
                </form>
            </div>
        </section>

        <!-- Torna alla Home -->
        <div class="home-link">
            <a href="admin.php">
                <i class="fas fa-home"></i> Torna alla Home
            </a>
        </div>
    </div>

    <script>
        // Configurazione strutture tabelle
        const tabelleConfig = <?php echo json_encode($tabelle_config); ?>;
        
        function mostraStrutturaTabella() {
            const tabella = document.getElementById('tabella').value;
            const container = document.getElementById('struttura-tabella');
            
            if (!tabella || !tabelleConfig[tabella]) {
                container.style.display = 'none';
                return;
            }
            
            const config = tabelleConfig[tabella];
            let html = '<div class="struttura-info">';
            html += '<h4><i class="fas fa-info-circle"></i> Struttura Richiesta per ' + config.label + '</h4>';
            html += '<div class="avviso-struttura">';
            html += '<p><strong>Il tuo file CSV deve contenere ESATTAMENTE questi header (prima riga):</strong></p>';
            html += '<code>' + Object.keys(config.campi).join(',') + '</code>';
            html += '</div>';
            
            html += '<div class="campi-descrizione">';
            html += '<h5>Descrizione Campi:</h5>';
            html += '<ul>';
            for (const [campo, descrizione] of Object.entries(config.campi)) {
                html += '<li><strong>' + campo + '</strong>: ' + descrizione + '</li>';
            }
            html += '</ul>';
            html += '</div>';
            
            if (config.note) {
                html += '<div class="note-importanti">';
                html += '<h5><i class="fas fa-exclamation-triangle"></i> Note Importanti:</h5>';
                html += '<p>' + config.note + '</p>';
                html += '</div>';
            }
            
            html += '</div>';
            
            container.innerHTML = html;
            container.style.display = 'block';
        }
        
        // Validazione form import
        document.getElementById('formImport').addEventListener('submit', function(e) {
            const tabella = document.getElementById('tabella').value;
            const file = document.getElementById('csv_file').files[0];
            
            if (!tabella) {
                e.preventDefault();
                alert('Seleziona una tabella da aggiornare.');
                return;
            }
            
            if (!file) {
                e.preventDefault();
                alert('Seleziona un file CSV da importare.');
                return;
            }
            
            if (!file.name.toLowerCase().endsWith('.csv')) {
                e.preventDefault();
                alert('Il file deve essere in formato CSV.');
                return;
            }
            
            if (!confirm('ATTENZIONE: Stai per modificare la tabella "' + tabella + '".\nAssicurati di aver fatto un backup del database.\nContinuare?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
<?php
/**
 * Funzioni per l'esportazione in Excel (.xlsx) e CSV
 * Versione ottimizzata con supporto completo UTF-8 per caratteri accentati
 */

function exportDatabaseToExcel($conn) {
    try {
        // SPECIFICA QUI LE TABELLE DA ESPORTARE (nell'ordine che vuoi)
        $tabelle = [
            'prodotti',     // PRODOTTI sempre prima
            'materiali',    
            'marche',       
            'fornitori',    
            'dettagli'      
            // Aggiungi o rimuovi tabelle secondo necessità
            // NON includere: users, query, viste, tabelle temporanee, etc.
        ];
        
        // Crea un singolo file CSV con tutte le tabelle unite
        $fileName = 'database_completo_' . date('Y-m-d_H-i-s') . '.csv';
        $filePath = 'exports/' . $fileName;
        
        // Crea la directory se non esiste
        if (!file_exists('exports')) {
            mkdir('exports', 0755, true);
        }
        
        // Genera CSV unificato
        $csvContent = exportAllTablesToSingleCSV($conn, $tabelle);
        
        // Salva il file
        file_put_contents($filePath, $csvContent);
        
        return [
            'success' => true, 
            'message' => 'Database completo esportato con successo in un singolo file CSV.',
            'file' => $fileName,
            'path' => $filePath
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false, 
            'message' => 'Errore durante l\'esportazione: ' . $e->getMessage()
        ];
    }
}

function exportSingleTableToExcel($conn, $nomeTabella) {
    try {
        // Crea file CSV Excel-compatibile
        $csvContent = exportTableToCSV($conn, $nomeTabella);
        
        $fileName = 'tabella_' . $nomeTabella . '_' . date('Y-m-d_H-i-s') . '.csv';
        $filePath = 'exports/' . $fileName;
        
        // Crea la directory se non esiste
        if (!file_exists('exports')) {
            mkdir('exports', 0755, true);
        }
        
        // Salva il file CSV
        file_put_contents($filePath, $csvContent);
        
        return [
            'success' => true, 
            'message' => "Tabella '$nomeTabella' esportata con successo come file CSV.",
            'file' => $fileName,
            'path' => $filePath
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false, 
            'message' => 'Errore durante l\'esportazione della tabella: ' . $e->getMessage()
        ];
    }
}

function exportAllTablesToSingleCSV($conn, $tabelle) {
    // FORZA CHARSET UTF-8 COMPLETO - IMPORTANTE: assicura che i dati vengano letti correttamente
    $conn->set_charset("utf8mb4");
    
    // Inizia CSV con BOM UTF-8 per Excel
    $csv = "\xEF\xBB\xBF";
    
    // Prepara i dati di tutte le tabelle nell'ordine fornito
    $datiTabelle = [];
    $maxRigheDati = 0;
    
    foreach ($tabelle as $nomeTabella) {
        // Ottieni struttura della tabella
        $struttura = getTableStructure($conn, $nomeTabella);
        $colonne = array_keys($struttura);
        
        // Query con CHARSET esplicito per preservare caratteri accentati
        $sql = "SELECT * FROM `$nomeTabella`";
        $result = $conn->query($sql);
        
        $dati = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $riga = [];
                foreach ($colonne as $colonna) {
                    $value = $row[$colonna] ?? '';
                    
                    // Pulizia MINIMALE - preserva i caratteri accentati
                    $value = cleanStringForCSV($value);
                    
                    $riga[] = $value;
                }
                $dati[] = $riga;
            }
        }
        
        $datiTabelle[] = [
            'nome' => $nomeTabella,
            'label' => 'TABELLA ' . strtoupper($nomeTabella),
            'colonne' => $colonne,
            'dati' => $dati
        ];
        
        // Trova il numero massimo di righe di dati
        if (count($dati) > $maxRigheDati) {
            $maxRigheDati = count($dati);
        }
    }
    
    // Costruisci la prima riga con i nomi delle tabelle
    $primaRiga = [];
    foreach ($datiTabelle as $tabella) {
        $primaRiga[] = $tabella['label'];
        // Aggiungi celle vuote per le altre colonne della tabella
        for ($i = 1; $i < count($tabella['colonne']); $i++) {
            $primaRiga[] = '';
        }
    }
    $csv .= implode(',', $primaRiga) . "\n";
    
    // Costruisci la seconda riga con gli header delle colonne
    $secondaRiga = [];
    foreach ($datiTabelle as $tabella) {
        foreach ($tabella['colonne'] as $colonna) {
            $secondaRiga[] = $colonna;
        }
    }
    $csv .= implode(',', $secondaRiga) . "\n";
    
    // Costruisci le righe di dati
    for ($rigaIndex = 0; $rigaIndex < $maxRigheDati; $rigaIndex++) {
        $rigaCSV = [];
        
        foreach ($datiTabelle as $tabella) {
            if (isset($tabella['dati'][$rigaIndex])) {
                // Aggiungi i dati della riga corrente per questa tabella
                $rigaDati = $tabella['dati'][$rigaIndex];
                $numColonne = count($tabella['colonne']);
                
                for ($i = 0; $i < $numColonne; $i++) {
                    if (isset($rigaDati[$i])) {
                        $rigaCSV[] = $rigaDati[$i];
                    } else {
                        $rigaCSV[] = '';
                    }
                }
            } else {
                // Aggiungi celle vuote se questa tabella ha meno righe
                foreach ($tabella['colonne'] as $colonna) {
                    $rigaCSV[] = '';
                }
            }
        }
        
        $csv .= implode(',', $rigaCSV) . "\n";
    }
    
    return $csv;
}

function exportTableToCSV($conn, $nomeTabella) {
    // FORZA CHARSET UTF-8 COMPLETO - preserva caratteri accentati
    $conn->set_charset("utf8mb4");
    
    // Ottieni struttura della tabella
    $struttura = getTableStructure($conn, $nomeTabella);
    $colonne = array_keys($struttura);
    
    // Inizia CSV con BOM UTF-8 per Excel
    $csv = "\xEF\xBB\xBF";
    
    // Aggiungi header
    $csv .= implode(',', $colonne) . "\n";
    
    // Query per leggere i dati preservando caratteri accentati
    $sql = "SELECT * FROM `$nomeTabella`";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $csvRow = [];
            foreach ($colonne as $colonna) {
                $value = $row[$colonna] ?? '';
                
                // Pulizia MINIMALE - preserva completamente i caratteri accentati
                $value = cleanStringForCSV($value);
                
                // Aggiungi virgolette se necessario
                if (needsQuotes($value)) {
                    $value = '"' . str_replace('"', '""', $value) . '"';
                }
                
                $csvRow[] = $value;
            }
            $csv .= implode(',', $csvRow) . "\n";
        }
    }
    
    return $csv;
}

/**
 * Funzione BRUTALE per gestire caratteri accentati e simboli speciali in CSV
 */
function cleanStringForCSV($value) {
    // Converti in stringa se non lo è già
    $value = (string) $value;
    
    // Se vuoto, ritorna vuoto
    if (empty($value)) {
        return '';
    }
    
    // STEP 1: Rileva e converti encoding se necessario
    $encoding = mb_detect_encoding($value, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
    if ($encoding !== 'UTF-8') {
        $value = mb_convert_encoding($value, 'UTF-8', $encoding);
    }
    
    // STEP 2: Mappa diretta dei caratteri problematici comuni
    $characterMap = [
        // Double-encoded UTF-8 sequences (when UTF-8 is stored as Latin-1)
        'Ã ' => 'à',      // à incorrectly encoded
        'Ã¨' => 'è',      // è incorrectly encoded  
        'Ã©' => 'é',      // é incorrectly encoded
        'Ã¬' => 'ì',      // ì incorrectly encoded
        'Ã²' => 'ò',      // ò incorrectly encoded
        'Ã¹' => 'ù',      // ù incorrectly encoded
        'Ã€' => 'À',      // À incorrectly encoded
        'Ãˆ' => 'È',      // È incorrectly encoded
        'Ã‰' => 'É',      // É incorrectly encoded
        'ÃŒ' => 'Ì',      // Ì incorrectly encoded
        'Ã²' => 'Ò',      // Ò incorrectly encoded (fixed)
        'Ã™' => 'Ù',      // Ù incorrectly encoded
        'â‚¬' => '€',     // € incorrectly encoded
        'Â©' => '©',      // © incorrectly encoded
        'Â®' => '®',      // ® incorrectly encoded
        'â„¢' => '™',     // ™ incorrectly encoded
        
        // Windows-1252/CP1252 characters
        chr(128) => '€',   // Euro
        chr(224) => 'à',   // à
        chr(232) => 'è',   // è
        chr(233) => 'é',   // é
        chr(236) => 'ì',   // ì
        chr(242) => 'ò',   // ò
        chr(249) => 'ù',   // ù
        chr(192) => 'À',   // À
        chr(200) => 'È',   // È
        chr(201) => 'É',   // É
        chr(204) => 'Ì',   // Ì
        chr(210) => 'Ò',   // Ò
        chr(217) => 'Ù',   // Ù
        chr(169) => '©',   // ©
        chr(174) => '®',   // ®
        chr(153) => '™',   // ™
    ];
    
    $value = strtr($value, $characterMap);
    
    // STEP 3: Pulizia caratteri di controllo preservando UTF-8
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
    
    // STEP 4: Normalizza spazi bianchi
    $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    $value = trim($value);
    
    return $value;
}

/**
 * Determina se un valore ha bisogno di virgolette nel CSV
 */
function needsQuotes($value) {
    return (
        strpos($value, ',') !== false ||
        strpos($value, '"') !== false ||
        strpos($value, "\n") !== false ||
        strpos($value, "\r") !== false ||
        strpos($value, ' ') === 0 ||
        substr($value, -1) === ' '
    );
}

function getTableStructure($conn, $tableName) {
    $columns = [];
    
    $result = $conn->query("DESCRIBE `$tableName`");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[$row['Field']] = $row['Type'];
        }
    }
    
    return $columns;
}

function downloadFile($filePath) {
    // Pulisci qualsiasi output buffer esistente
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Controlla se il file esiste
    if (!file_exists($filePath)) {
        die('File non trovato.');
    }
    
    $fileName = basename($filePath);
    $fileSize = filesize($filePath);
    
    // Headers ottimizzati per UTF-8 e caratteri speciali
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . $fileSize);
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Leggi e invia il file senza alterazioni
    readfile($filePath);
    exit();
}

/**
 * Esporta database in formato compatibile con l'import
 * Genera file CSV separati per ogni tabella nell'ordine corretto per l'import
 */
function exportForImport($conn, $tabelleConfig) {
    try {
        // Crea directory per i file temporanei
        $tempDir = 'exports/import_ready_' . date('Y-m-d_H-i-s') . '/';
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        $filesCreated = [];
        
        // Genera un CSV per ogni tabella configurata
        foreach ($tabelleConfig as $nomeTabella => $config) {
            // Salta tabelle senza configurazione adeguata
            if (!isset($config['campi']) || empty($config['campi'])) {
                continue;
            }
            
            // Genera il contenuto CSV per questa singola tabella
            $csvContent = generateSingleTableCSV($conn, $nomeTabella, $config['campi']);
            
            // Nome file compatibile con l'import
            $fileName = $nomeTabella . '.csv';
            $filePath = $tempDir . $fileName;
            
            // Aggiungi BOM UTF-8 per compatibilità con LibreOffice
            $csvWithBOM = "\xEF\xBB\xBF" . $csvContent;
            
            // Salva il file
            file_put_contents($filePath, $csvWithBOM);
            
            $filesCreated[] = [
                'table' => $nomeTabella,
                'file' => $fileName,
                'path' => $filePath,
                'size' => filesize($filePath)
            ];
        }
        
        // Crea file ZIP con tutti i CSV
        $zipFileName = 'import_ready_' . date('Y-m-d_H-i-s') . '.zip';
        $zipPath = 'exports/' . $zipFileName;
        
        if (createZipFromFiles($filesCreated, $zipPath, $tempDir)) {
            // Pulisci i file temporanei
            cleanTempDirectory($tempDir);
            
            return [
                'success' => true,
                'message' => 'File CSV pronti per l\'import generati con successo.',
                'file' => $zipFileName,
                'path' => $zipPath,
                'tables_exported' => count($filesCreated),
                'files' => $filesCreated
            ];
        } else {
            throw new Exception('Errore nella creazione del file ZIP');
        }
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Errore durante la generazione dei file per l\'import: ' . $e->getMessage()
        ];
    }
}

/**
 * Genera CSV per una singola tabella con intestazioni corrette
 */
function generateSingleTableCSV($conn, $nomeTabella, $campiConfig) {
    $csv = '';
    
    // CASO SPECIALE: per la tabella prodotti, usa le colonne virtuali per l'import
    if ($nomeTabella === 'prodotti') {
        return generateProdottiCSVForImport($conn, $campiConfig);
    }
    
    // Per tutte le altre tabelle, usa le colonne reali del database
    $realColumns = [];
    $result = $conn->query("DESCRIBE `$nomeTabella`");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $realColumns[] = $row['Field'];
        }
    }
    
    if (empty($realColumns)) {
        throw new Exception("Impossibile ottenere la struttura della tabella $nomeTabella");
    }
    
    // Crea header con le colonne reali
    $csv .= implode(',', $realColumns) . "\n";
    
    // Query per ottenere i dati usando solo colonne reali
    $headerList = implode('`, `', $realColumns);
    
    // Cerca una colonna ID per l'ordinamento, altrimenti usa la prima colonna
    $orderBy = 'id';
    if (!in_array('id', $realColumns)) {
        // Prova altre varianti comuni di ID
        if (in_array('id_' . substr($nomeTabella, 0, -1), $realColumns)) {
            $orderBy = 'id_' . substr($nomeTabella, 0, -1); // es: id_prodotto per prodotti
        } else {
            $orderBy = $realColumns[0]; // usa la prima colonna disponibile
        }
    }
    
    $query = "SELECT `$headerList` FROM `$nomeTabella` ORDER BY `$orderBy` ASC";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $csvRow = [];
            foreach ($realColumns as $column) {
                $value = $row[$column] ?? '';
                
                // Pulisci il valore preservando i caratteri accentati
                $value = cleanStringForCSV($value);
                
                // Aggiungi virgolette se necessario
                if (needsQuotes($value)) {
                    $value = '"' . str_replace('"', '""', $value) . '"';
                }
                
                $csvRow[] = $value;
            }
            $csv .= implode(',', $csvRow) . "\n";
        }
    }
    
    return $csv;
}

/**
 * Genera CSV speciale per la tabella prodotti con colonne virtuali per l'import
 */
function generateProdottiCSVForImport($conn, $campiConfig) {
    $csv = '';
    
    // Header dalle configurazioni (colonne virtuali per import)
    $headers = array_keys($campiConfig);
    $csv .= implode(',', $headers) . "\n";
    
    // Query complessa per ottenere tutti i dati con JOIN
    $query = "
        SELECT 
            p.id_prodotto,
            p.codice_prodotto,
            p.nome_prodotto,
            p.materiale_id,
            m.codice_materiale,
            m.nome_materiale,
            p.marca_id,
            ma.nome_marca,
            p.fornitore_id,
            f.codice_fornitore,
            f.ragione_sociale,
            p.dettagli_id,
            d.descrizione,
            d.specifiche,
            p.stato,
            p.allegato1,
            p.allegato2,
            p.allegato3,
            p.allegato4,
            p.allegato5,
            p.allegato6
        FROM prodotti p
        LEFT JOIN materiali m ON p.materiale_id = m.id_materiale
        LEFT JOIN marche ma ON p.marca_id = ma.id_marca  
        LEFT JOIN fornitori f ON p.fornitore_id = f.id_fornitore
        LEFT JOIN dettagli d ON p.dettagli_id = d.id_dettaglio
        ORDER BY p.id_prodotto ASC
    ";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $csvRow = [];
            
            // Mappa i dati secondo l'ordine degli header configurati
            foreach ($headers as $header) {
                $value = '';
                
                switch ($header) {
                    case 'codice_prodotto':
                        $value = $row['codice_prodotto'] ?? '';
                        break;
                    case 'nome_prodotto':
                        $value = $row['nome_prodotto'] ?? '';
                        break;
                    case 'materiale_id':
                        $value = $row['materiale_id'] ?? '';
                        break;
                    case 'codice_materiale':
                        $value = $row['codice_materiale'] ?? '';
                        break;
                    case 'nome_materiale':
                        $value = $row['nome_materiale'] ?? '';
                        break;
                    case 'marca_id':
                        $value = $row['marca_id'] ?? '';
                        break;
                    case 'nome_marca':
                        $value = $row['nome_marca'] ?? '';
                        break;
                    case 'fornitore_id':
                        $value = $row['fornitore_id'] ?? '';
                        break;
                    case 'codice_fornitore':
                        $value = $row['codice_fornitore'] ?? '';
                        break;
                    case 'ragione_sociale':
                        $value = $row['ragione_sociale'] ?? '';
                        break;
                    case 'dettagli_id':
                        $value = $row['dettagli_id'] ?? '';
                        break;
                    case 'descrizione':
                        $value = $row['descrizione'] ?? '';
                        break;
                    case 'specifiche':
                        $value = $row['specifiche'] ?? '';
                        break;
                    case 'stato':
                        $value = $row['stato'] ?? '';
                        break;
                    case 'allegato1':
                        $value = $row['allegato1'] ?? '';
                        break;
                    case 'allegato2':
                        $value = $row['allegato2'] ?? '';
                        break;
                    case 'allegato3':
                        $value = $row['allegato3'] ?? '';
                        break;
                    case 'allegato4':
                        $value = $row['allegato4'] ?? '';
                        break;
                    case 'allegato5':
                        $value = $row['allegato5'] ?? '';
                        break;
                    case 'allegato6':
                        $value = $row['allegato6'] ?? '';
                        break;
                    default:
                        $value = '';
                }
                
                // Pulisci il valore preservando i caratteri accentati
                $value = cleanStringForCSV($value);
                
                // Aggiungi virgolette se necessario
                if (needsQuotes($value)) {
                    $value = '"' . str_replace('"', '""', $value) . '"';
                }
                
                $csvRow[] = $value;
            }
            
            $csv .= implode(',', $csvRow) . "\n";
        }
    }
    
    return $csv;
}

/**
 * Crea un file ZIP dai file CSV generati
 */
function createZipFromFiles($filesCreated, $zipPath, $tempDir) {
    if (!class_exists('ZipArchive')) {
        // Fallback: crea un singolo CSV con tutte le tabelle separate
        return createFallbackCSV($filesCreated, $zipPath, $tempDir);
    }
    
    $zip = new ZipArchive();
    
    if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) {
        return false;
    }
    
    // Aggiungi un file README con istruzioni
    $readmeContent = "=== FILE CSV PRONTI PER L'IMPORT ===\n\n";
    $readmeContent .= "Questo archivio contiene i file CSV separati per ogni tabella,\n";
    $readmeContent .= "pronti per essere importati nel sistema.\n\n";
    $readmeContent .= "ORDINE DI IMPORT CONSIGLIATO:\n";
    
    foreach ($filesCreated as $index => $fileInfo) {
        // Aggiungi il file CSV al ZIP
        $zip->addFile($fileInfo['path'], $fileInfo['file']);
        
        $readmeContent .= ($index + 1) . ". " . $fileInfo['file'] . " (tabella: " . $fileInfo['table'] . ")\n";
    }
    
    $readmeContent .= "\nNOTE:\n";
    $readmeContent .= "- Usa il separatore VIRGOLA (,) durante l'import\n";
    $readmeContent .= "- Encoding: UTF-8 con BOM\n";
    $readmeContent .= "- Prima riga contiene i nomi delle colonne\n";
    
    $zip->addFromString('README.txt', $readmeContent);
    
    $zip->close();
    
    return true;
}

/**
 * Fallback se ZipArchive non è disponibile
 */
function createFallbackCSV($filesCreated, $zipPath, $tempDir) {
    $combinedCSV = "=== EXPORT PER IMPORT - TABELLE SEPARATE ===\n\n";
    
    foreach ($filesCreated as $fileInfo) {
        $combinedCSV .= "\n=== TABELLA: " . strtoupper($fileInfo['table']) . " ===\n";
        $combinedCSV .= file_get_contents($fileInfo['path']);
        $combinedCSV .= "\n" . str_repeat("=", 50) . "\n";
    }
    
    // Salva come CSV con estensione modificata
    $fallbackPath = str_replace('.zip', '_combined.csv', $zipPath);
    file_put_contents($fallbackPath, $combinedCSV);
    
    return file_exists($fallbackPath);
}

/**
 * Pulisce la directory temporanea
 */
function cleanTempDirectory($tempDir) {
    if (is_dir($tempDir)) {
        $files = array_diff(scandir($tempDir), array('.', '..'));
        foreach ($files as $file) {
            unlink($tempDir . $file);
        }
        rmdir($tempDir);
    }
}
?>

<?php
/**
 * Funzioni Export Ottimizzate per LibreOffice
 */

// Aggiungi questa funzione per supportare diversi encoding
function exportDatabaseToExcelLibreOffice($conn, $encoding = 'UTF-8') {
    try {
        $tabelle = [
            'prodotti',
            'materiali',    
            'marche',       
            'fornitori',    
            'dettagli'      
        ];
        
        $fileName = 'database_completo_' . strtolower($encoding) . '_' . date('Y-m-d_H-i-s') . '.csv';
        $filePath = 'exports/' . $fileName;
        
        if (!file_exists('exports')) {
            mkdir('exports', 0755, true);
        }
        
        $csvContent = exportAllTablesToSingleCSVLibreOffice($conn, $tabelle, $encoding);
        
        file_put_contents($filePath, $csvContent);
        
        return [
            'success' => true, 
            'message' => "Database esportato con encoding $encoding per LibreOffice.",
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

function exportAllTablesToSingleCSVLibreOffice($conn, $tabelle, $encoding = 'UTF-8') {
    $conn->set_charset("utf8mb4");
    
    // Inizializza CSV in base all'encoding scelto
    $csv = '';
    $separator = ',';
    
    switch ($encoding) {
        case 'UTF-8-BOM':
            $csv = "\xEF\xBB\xBF"; // BOM UTF-8
            break;
        case 'UTF-8-SEMICOLON':
            $csv = "\xEF\xBB\xBF"; // BOM UTF-8
            $separator = ';';
            break;
        case 'ISO-8859-1':
        case 'Windows-1252':
        case 'UTF-8':
        default:
            $csv = '';
            break;
    }
    
    // Prepara i dati di tutte le tabelle
    $datiTabelle = [];
    $maxRigheDati = 0;
    
    foreach ($tabelle as $nomeTabella) {
        $struttura = getTableStructure($conn, $nomeTabella);
        $colonne = array_keys($struttura);
        
        $sql = "SELECT * FROM `$nomeTabella`";
        $result = $conn->query($sql);
        
        $dati = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $riga = [];
                foreach ($colonne as $colonna) {
                    $value = $row[$colonna] ?? '';
                    
                    // Pulisci e converti in base all'encoding
                    $value = cleanStringForCSVLibreOffice($value, $encoding);
                    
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
        
        if (count($dati) > $maxRigheDati) {
            $maxRigheDati = count($dati);
        }
    }
    
    // Costruisci la prima riga con i nomi delle tabelle
    $primaRiga = [];
    foreach ($datiTabelle as $tabella) {
        $primaRiga[] = $tabella['label'];
        for ($i = 1; $i < count($tabella['colonne']); $i++) {
            $primaRiga[] = '';
        }
    }
    $csv .= implode($separator, $primaRiga) . "\n";
    
    // Costruisci la seconda riga con gli header delle colonne
    $secondaRiga = [];
    foreach ($datiTabelle as $tabella) {
        foreach ($tabella['colonne'] as $colonna) {
            $secondaRiga[] = $colonna;
        }
    }
    $csv .= implode($separator, $secondaRiga) . "\n";
    
    // Costruisci le righe di dati
    for ($rigaIndex = 0; $rigaIndex < $maxRigheDati; $rigaIndex++) {
        $rigaCSV = [];
        
        foreach ($datiTabelle as $tabella) {
            if (isset($tabella['dati'][$rigaIndex])) {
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
                foreach ($tabella['colonne'] as $colonna) {
                    $rigaCSV[] = '';
                }
            }
        }
        
        $csv .= implode($separator, $rigaCSV) . "\n";
    }
    
    return $csv;
}

function cleanStringForCSVLibreOffice($value, $encoding = 'UTF-8') {
    $value = (string) $value;
    
    if (empty($value)) {
        return '';
    }
    
    // Pulizia base
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
    $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    $value = trim($value);
    
    // Conversione in base all'encoding richiesto
    switch ($encoding) {
        case 'ISO-8859-1':
            // Converti UTF-8 to ISO-8859-1
            $value = mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8');
            break;
            
        case 'Windows-1252':
            // Converti UTF-8 to Windows-1252
            $value = mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
            break;
            
        case 'UTF-8':
        case 'UTF-8-BOM':
        case 'UTF-8-SEMICOLON':
        default:
            // Mantieni UTF-8, assicurati che sia valido
            if (!mb_check_encoding($value, 'UTF-8')) {
                $value = mb_convert_encoding($value, 'UTF-8', 'auto');
            }
            break;
    }
    
    // Aggiungi virgolette se necessario
    if (strpos($value, ',') !== false || strpos($value, ';') !== false || strpos($value, '"') !== false) {
        $value = '"' . str_replace('"', '""', $value) . '"';
    }
    
    return $value;
}

// Include le funzioni originali
include_once 'export_functions.php';
?>

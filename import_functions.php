<?php
/**
 * Funzioni per l'importazione CSV con gestione degli ID e relazioni
 */

function importCSVToTable($conn, $csvFilePath, $tabella, $config) {
    try {
        // Leggi e analizza il CSV
        $csvData = parseCSV($csvFilePath);
        
        if (empty($csvData)) {
            return ['success' => false, 'message' => 'File CSV vuoto o non valido.'];
        }
        
        // Valida la struttura del CSV
        $validazione = validateCSVStructure($csvData, $config);
        if (!$validazione['valid']) {
            return ['success' => false, 'message' => $validazione['message']];
        }
        
        // Inizia transazione
        $conn->begin_transaction();
        
        try {
            $risultato = '';
            $contatori = ['inseriti' => 0, 'aggiornati' => 0, 'errori' => 0];
            
            // Processa ogni riga del CSV
            foreach ($csvData as $index => $riga) {
                if ($index === 0) continue; // Salta l'header
                
                $result = processCSVRow($conn, $riga, $csvData[0], $tabella, $config);
                
                if ($result['success']) {
                    if ($result['action'] === 'insert') {
                        $contatori['inseriti']++;
                    } else {
                        $contatori['aggiornati']++;
                    }
                } else {
                    $contatori['errori']++;
                    // Log dell'errore (opzionale)
                    error_log("Errore riga " . ($index + 1) . ": " . $result['message']);
                }
            }
            
            // Commit transazione
            $conn->commit();
            
            $risultato = sprintf(
                "Import completato per tabella '%s': %d inseriti, %d aggiornati, %d errori.",
                $tabella,
                $contatori['inseriti'],
                $contatori['aggiornati'],
                $contatori['errori']
            );
            
            return ['success' => true, 'message' => $risultato];
            
        } catch (Exception $e) {
            $conn->rollback();
            return ['success' => false, 'message' => 'Errore durante l\'import: ' . $e->getMessage()];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Errore generale: ' . $e->getMessage()];
    }
}

function parseCSV($filePath) {
    $data = [];
    
    if (($handle = fopen($filePath, "r")) !== FALSE) {
        while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $data[] = $row;
        }
        fclose($handle);
    }
    
    return $data;
}

function validateCSVStructure($csvData, $config) {
    if (empty($csvData)) {
        return ['valid' => false, 'message' => 'File CSV vuoto.'];
    }
    
    $headers = $csvData[0];
    $requiredFields = array_keys($config['campi']);
    
    // Controlla che tutti i campi richiesti siano presenti
    foreach ($requiredFields as $field) {
        if (!in_array($field, $headers)) {
            return [
                'valid' => false, 
                'message' => "Campo mancante nell'header: '$field'. Header richiesti: " . implode(', ', $requiredFields)
            ];
        }
    }
    
    return ['valid' => true, 'message' => 'Struttura CSV valida.'];
}

function processCSVRow($conn, $riga, $headers, $tabella, $config) {
    try {
        // Crea array associativo dalla riga CSV
        $dati = array_combine($headers, $riga);
        
        // Rimuovi campi vuoti non necessari
        $dati = array_filter($dati, function($value) {
            return $value !== '' && $value !== null;
        });
        
        switch ($tabella) {
            case 'prodotti':
                return importProdotto($conn, $dati);
            case 'materiali':
                return importMateriale($conn, $dati);
            case 'marche':
                return importMarca($conn, $dati);
            case 'fornitori':
                return importFornitore($conn, $dati);
            case 'dettagli':
                return importDettaglio($conn, $dati);
            default:
                return ['success' => false, 'message' => 'Tabella non supportata: ' . $tabella];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Errore nella riga: ' . $e->getMessage()];
    }
}

function importProdotto($conn, $dati) {
    $codice_prodotto = $dati['codice_prodotto'] ?? '';
    $nome_prodotto = $dati['nome_prodotto'] ?? '';
    
    if (empty($codice_prodotto) || empty($nome_prodotto)) {
        return ['success' => false, 'message' => 'Codice prodotto e nome prodotto sono obbligatori.'];
    }
    
    // Gestione ID relazioni
    $materiale_id = getOrCreateMaterialeId($conn, $dati);
    $marca_id = getOrCreateMarcaId($conn, $dati);
    $fornitore_id = getOrCreateFornitoreId($conn, $dati);
    $dettagli_id = getOrCreateDettagliId($conn, $dati);
    
    // Verifica se il prodotto esiste già
    $stmt = $conn->prepare("SELECT id_prodotto FROM prodotti WHERE codice_prodotto = ?");
    $stmt->bind_param("s", $codice_prodotto);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->fetch_assoc();
    $stmt->close();
    
    if ($exists) {
        // Aggiorna prodotto esistente
        $sql = "UPDATE prodotti SET 
                nome_prodotto = ?, 
                materiale_id = ?, 
                marca_id = ?, 
                fornitore_id = ?, 
                dettagli_id = ?,
                stato = ?";
        
        $params = [$nome_prodotto, $materiale_id, $marca_id, $fornitore_id, $dettagli_id, $dati['stato'] ?? null];
        $types = "siiiis";
        
        // Aggiungi allegati se presenti
        for ($i = 1; $i <= 6; $i++) {
            if (isset($dati["allegato$i"])) {
                $sql .= ", allegato$i = ?";
                $params[] = $dati["allegato$i"];
                $types .= "s";
            }
        }
        
        $sql .= " WHERE codice_prodotto = ?";
        $params[] = $codice_prodotto;
        $types .= "s";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $success = $stmt->execute();
        $stmt->close();
        
        return ['success' => $success, 'action' => 'update', 'message' => $success ? 'Prodotto aggiornato' : 'Errore aggiornamento prodotto'];
        
    } else {
        // Inserisci nuovo prodotto
        $sql = "INSERT INTO prodotti (codice_prodotto, nome_prodotto, materiale_id, marca_id, fornitore_id, dettagli_id, stato";
        $values = "VALUES (?, ?, ?, ?, ?, ?, ?";
        $params = [$codice_prodotto, $nome_prodotto, $materiale_id, $marca_id, $fornitore_id, $dettagli_id, $dati['stato'] ?? null];
        $types = "ssiiiis";
        
        // Aggiungi allegati se presenti
        for ($i = 1; $i <= 6; $i++) {
            if (isset($dati["allegato$i"])) {
                $sql .= ", allegato$i";
                $values .= ", ?";
                $params[] = $dati["allegato$i"];
                $types .= "s";
            }
        }
        
        $sql .= ") " . $values . ")";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $success = $stmt->execute();
        $stmt->close();
        
        return ['success' => $success, 'action' => 'insert', 'message' => $success ? 'Prodotto inserito' : 'Errore inserimento prodotto'];
    }
}

function importMateriale($conn, $dati) {
    $codice = $dati['codice_materiale'] ?? '';
    $nome = $dati['nome_materiale'] ?? '';
    
    if (empty($codice) || empty($nome)) {
        return ['success' => false, 'message' => 'Codice e nome materiale sono obbligatori.'];
    }
    
    // Verifica se esiste già
    $stmt = $conn->prepare("SELECT id_materiale FROM materiali WHERE codice_materiale = ? OR nome_materiale = ?");
    $stmt->bind_param("ss", $codice, $nome);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->fetch_assoc();
    $stmt->close();
    
    if ($exists) {
        // Aggiorna
        $stmt = $conn->prepare("UPDATE materiali SET nome_materiale = ? WHERE codice_materiale = ?");
        $stmt->bind_param("ss", $nome, $codice);
        $success = $stmt->execute();
        $stmt->close();
        return ['success' => $success, 'action' => 'update'];
    } else {
        // Inserisci
        $stmt = $conn->prepare("INSERT INTO materiali (codice_materiale, nome_materiale) VALUES (?, ?)");
        $stmt->bind_param("ss", $codice, $nome);
        $success = $stmt->execute();
        $stmt->close();
        return ['success' => $success, 'action' => 'insert'];
    }
}

function importMarca($conn, $dati) {
    $nome = $dati['nome_marca'] ?? '';
    
    if (empty($nome)) {
        return ['success' => false, 'message' => 'Nome marca è obbligatorio.'];
    }
    
    // Verifica se esiste già
    $stmt = $conn->prepare("SELECT id_marca FROM marche WHERE nome_marca = ?");
    $stmt->bind_param("s", $nome);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->fetch_assoc();
    $stmt->close();
    
    if (!$exists) {
        // Inserisci solo se non esiste
        $stmt = $conn->prepare("INSERT INTO marche (nome_marca) VALUES (?)");
        $stmt->bind_param("s", $nome);
        $success = $stmt->execute();
        $stmt->close();
        return ['success' => $success, 'action' => 'insert'];
    }
    
    return ['success' => true, 'action' => 'exists'];
}

function importFornitore($conn, $dati) {
    $codice = $dati['codice_fornitore'] ?? '';
    $ragione = $dati['ragione_sociale'] ?? '';
    
    if (empty($codice) || empty($ragione)) {
        return ['success' => false, 'message' => 'Codice fornitore e ragione sociale sono obbligatori.'];
    }
    
    // Verifica se esiste già
    $stmt = $conn->prepare("SELECT id_fornitore FROM fornitori WHERE codice_fornitore = ?");
    $stmt->bind_param("s", $codice);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->fetch_assoc();
    $stmt->close();
    
    if ($exists) {
        // Aggiorna
        $stmt = $conn->prepare("UPDATE fornitori SET ragione_sociale = ? WHERE codice_fornitore = ?");
        $stmt->bind_param("ss", $ragione, $codice);
        $success = $stmt->execute();
        $stmt->close();
        return ['success' => $success, 'action' => 'update'];
    } else {
        // Inserisci
        $stmt = $conn->prepare("INSERT INTO fornitori (codice_fornitore, ragione_sociale) VALUES (?, ?)");
        $stmt->bind_param("ss", $codice, $ragione);
        $success = $stmt->execute();
        $stmt->close();
        return ['success' => $success, 'action' => 'insert'];
    }
}

function importDettaglio($conn, $dati) {
    $descrizione = $dati['descrizione'] ?? '';
    $specifiche = $dati['specifiche'] ?? '';
    
    if (empty($descrizione) && empty($specifiche)) {
        return ['success' => false, 'message' => 'Almeno descrizione o specifiche devono essere fornite.'];
    }
    
    // Inserisci sempre (i dettagli possono essere duplicati)
    $stmt = $conn->prepare("INSERT INTO dettagli (descrizione, specifiche) VALUES (?, ?)");
    $stmt->bind_param("ss", $descrizione, $specifiche);
    $success = $stmt->execute();
    $stmt->close();
    
    return ['success' => $success, 'action' => 'insert'];
}

// Funzioni helper per gestire le relazioni

function getOrCreateMaterialeId($conn, $dati) {
    if (!empty($dati['materiale_id'])) {
        return intval($dati['materiale_id']);
    }
    
    if (!empty($dati['codice_materiale']) && !empty($dati['nome_materiale'])) {
        // Cerca esistente
        $stmt = $conn->prepare("SELECT id_materiale FROM materiali WHERE codice_materiale = ?");
        $stmt->bind_param("s", $dati['codice_materiale']);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing = $result->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            return $existing['id_materiale'];
        }
        
        // Crea nuovo
        $stmt = $conn->prepare("INSERT INTO materiali (codice_materiale, nome_materiale) VALUES (?, ?)");
        $stmt->bind_param("ss", $dati['codice_materiale'], $dati['nome_materiale']);
        $stmt->execute();
        $id = $conn->insert_id;
        $stmt->close();
        
        return $id;
    }
    
    return null;
}

function getOrCreateMarcaId($conn, $dati) {
    if (!empty($dati['marca_id'])) {
        return intval($dati['marca_id']);
    }
    
    if (!empty($dati['nome_marca'])) {
        // Cerca esistente
        $stmt = $conn->prepare("SELECT id_marca FROM marche WHERE nome_marca = ?");
        $stmt->bind_param("s", $dati['nome_marca']);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing = $result->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            return $existing['id_marca'];
        }
        
        // Crea nuovo
        $stmt = $conn->prepare("INSERT INTO marche (nome_marca) VALUES (?)");
        $stmt->bind_param("s", $dati['nome_marca']);
        $stmt->execute();
        $id = $conn->insert_id;
        $stmt->close();
        
        return $id;
    }
    
    return null;
}

function getOrCreateFornitoreId($conn, $dati) {
    if (!empty($dati['fornitore_id'])) {
        return intval($dati['fornitore_id']);
    }
    
    if (!empty($dati['codice_fornitore']) && !empty($dati['ragione_sociale'])) {
        // Cerca esistente
        $stmt = $conn->prepare("SELECT id_fornitore FROM fornitori WHERE codice_fornitore = ?");
        $stmt->bind_param("s", $dati['codice_fornitore']);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing = $result->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            return $existing['id_fornitore'];
        }
        
        // Crea nuovo
        $stmt = $conn->prepare("INSERT INTO fornitori (codice_fornitore, ragione_sociale) VALUES (?, ?)");
        $stmt->bind_param("ss", $dati['codice_fornitore'], $dati['ragione_sociale']);
        $stmt->execute();
        $id = $conn->insert_id;
        $stmt->close();
        
        return $id;
    }
    
    return null;
}

function getOrCreateDettagliId($conn, $dati) {
    if (!empty($dati['dettagli_id'])) {
        return intval($dati['dettagli_id']);
    }
    
    if (!empty($dati['descrizione']) || !empty($dati['specifiche'])) {
        // Cerca esistente con stessa descrizione e specifiche
        $stmt = $conn->prepare("SELECT id_dettaglio FROM dettagli WHERE descrizione = ? AND specifiche = ?");
        $descrizione = $dati['descrizione'] ?? '';
        $specifiche = $dati['specifiche'] ?? '';
        $stmt->bind_param("ss", $descrizione, $specifiche);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing = $result->fetch_assoc();
        $stmt->close();
        
        if ($existing) {
            return $existing['id_dettaglio'];
        }
        
        // Crea nuovo
        $stmt = $conn->prepare("INSERT INTO dettagli (descrizione, specifiche) VALUES (?, ?)");
        $stmt->bind_param("ss", $descrizione, $specifiche);
        $stmt->execute();
        $id = $conn->insert_id;
        $stmt->close();
        
        return $id;
    }
    
    return null;
}
?>

<?php
session_start();

if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include_once 'connessione.php';

$messaggio = '';
$errore = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codice_prodotto = strtoupper(trim($_POST['codice_prodotto'] ?? ''));
    $prodotto_nome = $_POST['nome_prodotto'] ?? '';
    $materiale_codice = $_POST['materiale_codice'] ?? '';
    $materiale_nome = trim($_POST['materiale_nome'] ?? '');
    $marca_nome = trim($_POST['marca_nome'] ?? '');
    $fornitore_codice = $_POST['fornitore_codice'] ?? '';
    $fornitore_nome = trim($_POST['fornitore_nome'] ?? '');
    $stato = trim($_POST['stato'] ?? '');
    $descrizione = $_POST['descrizione'] ?? '';
    $specifiche = $_POST['specifiche'] ?? '';

    // Verifica finale che il codice prodotto non esista
    $stmt = $conn->prepare("SELECT codice_prodotto FROM prodotti WHERE UPPER(codice_prodotto) = ?");
    $stmt->bind_param("s", $codice_prodotto);
    $stmt->execute();
    $stmt->bind_result($existing_code);
    $found = $stmt->fetch();
    $stmt->close();

    if ($found) {
        $errore = "Errore: Il codice prodotto '$codice_prodotto' esiste già nel database!";
    } else {
        try {
            // GESTIONE MATERIALI
            $stmt = $conn->prepare("SELECT id_materiale FROM materiali WHERE codice_materiale = ? AND nome_materiale = ?");
            $stmt->bind_param("ss", $materiale_codice, $materiale_nome);
            $stmt->execute();
            $stmt->bind_result($materiale_id);
            $found = $stmt->fetch();
            $stmt->close();

            if (!$found) {
                $stmt = $conn->prepare("INSERT INTO materiali (codice_materiale, nome_materiale) VALUES (?, ?)");
                $stmt->bind_param("ss", $materiale_codice, $materiale_nome);
                $stmt->execute();
                $materiale_id = $conn->insert_id;
                $stmt->close();
            }

            // GESTIONE MARCHE
            $stmt = $conn->prepare("SELECT id_marca FROM marche WHERE nome_marca = ?");
            $stmt->bind_param("s", $marca_nome);
            $stmt->execute();
            $stmt->bind_result($marca_id);
            $found = $stmt->fetch();
            $stmt->close();

            if (!$found) {
                $stmt = $conn->prepare("INSERT INTO marche (nome_marca) VALUES (?)");
                $stmt->bind_param("s", $marca_nome);
                $stmt->execute();
                $marca_id = $conn->insert_id;
                $stmt->close();
            }

            // GESTIONE FORNITORI
            $stmt = $conn->prepare("SELECT id_fornitore FROM fornitori WHERE codice_fornitore = ? AND ragione_sociale = ?");
            $stmt->bind_param("ss", $fornitore_codice, $fornitore_nome);
            $stmt->execute();
            $stmt->bind_result($fornitore_id);
            $found = $stmt->fetch();
            $stmt->close();

            if (!$found) {
                $stmt = $conn->prepare("INSERT INTO fornitori (codice_fornitore, ragione_sociale) VALUES (?, ?)");
                $stmt->bind_param("ss", $fornitore_codice, $fornitore_nome);
                $stmt->execute();
                $fornitore_id = $conn->insert_id;
                $stmt->close();
            }

            // GESTIONE DETTAGLI
            $dettagli_id = null;
            if (!empty($descrizione) || !empty($specifiche)) {
                $stmt = $conn->prepare("SELECT id_dettaglio FROM dettagli WHERE descrizione=? AND specifiche=?");
                $stmt->bind_param("ss", $descrizione, $specifiche);
                $stmt->execute();
                $stmt->bind_result($dettagli_id);
                $found = $stmt->fetch();
                $stmt->close();

                if (!$found) {
                    $stmt = $conn->prepare("INSERT INTO dettagli (descrizione, specifiche) VALUES (?, ?)");
                    $stmt->bind_param("ss", $descrizione, $specifiche);
                    $stmt->execute();
                    $dettagli_id = $conn->insert_id;
                    $stmt->close();
                }
            }

            // GESTIONE ALLEGATI
            $allegati = ['', '', '', '', '', ''];
            $target_dir = "img/";

            // CREA LA CARTELLA SE NON ESISTE
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            for ($i = 1; $i <= 6; $i++) {
                $field = "file_allegato$i";
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] == UPLOAD_ERR_OK) {
                    $filename = basename($_FILES[$field]['name']);
                    $target_file = $target_dir . $filename;
                    if (move_uploaded_file($_FILES[$field]['tmp_name'], $target_file)) {
                        $allegati[$i-1] = $target_file;
                    }
                }
            }

            // INSERIMENTO PRODOTTO
            $stmt = $conn->prepare("INSERT INTO prodotti (codice_prodotto, nome_prodotto, materiale_id, marca_id, fornitore_id, stato, dettagli_id, allegato1, allegato2, allegato3, allegato4, allegato5, allegato6) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiiiisssssss", $codice_prodotto, $prodotto_nome, $materiale_id, $marca_id, $fornitore_id, $stato, $dettagli_id, $allegati[0], $allegati[1], $allegati[2], $allegati[3], $allegati[4], $allegati[5]);
            $ok = $stmt->execute();
            $stmt->close();

            if ($ok) {
                $messaggio = "Prodotto '$codice_prodotto' aggiunto con successo!";
                // Reset dei campi
                $_POST = [];
            } else {
                $errore = "Errore durante l'inserimento del prodotto.";
            }

        } catch (Exception $e) {
            $errore = "Errore: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Aggiungi Prodotto</title>
    <link rel="stylesheet" href="style_modifica_prodotto.css">
    <style>
        .errore {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 18px;
            font-weight: bold;
            text-align: center;
        }
        .campo-errore {
            border: 2px solid #dc3545 !important;
            background: #fff5f5 !important;
        }
        .validazione-ok {
            border: 2px solid #28a745 !important;
            background: #f8fff9 !important;
        }
        #codice-status {
            margin-top: 5px;
            font-size: 0.9em;
            font-weight: bold;
        }
        .status-error { color: #dc3545; }
        .status-ok { color: #28a745; }
        .status-checking { color: #007bff; }
        
        /* Autocompletamento */
        .autocomplete-container {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        .autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ccc;
            border-top: none;
            border-radius: 0 0 5px 5px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        .autocomplete-suggestion {
            padding: 10px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        .autocomplete-suggestion:hover,
        .autocomplete-suggestion.selected {
            background: #f0f7ff;
        }
        .autocomplete-suggestion:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class="modifica-container">
        <h2>Aggiungi Nuovo Prodotto</h2>
        
        <?php if ($messaggio): ?>
            <div class="messaggio"><?php echo htmlspecialchars($messaggio); ?></div>
        <?php endif; ?>
        
        <?php if ($errore): ?>
            <div class="errore"><?php echo htmlspecialchars($errore); ?></div>
        <?php endif; ?>
        
        <form method="post" enctype="multipart/form-data" id="formAggiungi">
            <label>Codice Prodotto: <span style="color:red;">*</span><br>
                <input type="text" name="codice_prodotto" id="codice_prodotto" required 
                       value="<?php echo htmlspecialchars($_POST['codice_prodotto'] ?? ''); ?>"
                       style="text-transform: uppercase;">
                <div id="codice-status"></div>
            </label><br><br>
            
            <label>Nome prodotto: <span style="color:red;">*</span><br>
                <input type="text" name="nome_prodotto" required 
                       value="<?php echo htmlspecialchars($_POST['nome_prodotto'] ?? ''); ?>">
            </label><br><br>
            
            <label>Codice Materiale:<br>
                <input type="text" name="materiale_codice" 
                       value="<?php echo htmlspecialchars($_POST['materiale_codice'] ?? ''); ?>">
            </label><br><br>
            
            <label>Nome Materiale:<br>
                <input type="text" name="materiale_nome" 
                       value="<?php echo htmlspecialchars($_POST['materiale_nome'] ?? ''); ?>">
            </label><br><br>
            
            <label>Marca:<br>
                <input type="text" name="marca_nome" 
                       value="<?php echo htmlspecialchars($_POST['marca_nome'] ?? ''); ?>">
            </label><br><br>
            
            <label>Codice Fornitore:<br>
                <input type="text" name="fornitore_codice" 
                       value="<?php echo htmlspecialchars($_POST['fornitore_codice'] ?? ''); ?>">
            </label><br><br>
            
            <label>Ragione Sociale Fornitore:<br>
                <input type="text" name="fornitore_nome" 
                       value="<?php echo htmlspecialchars($_POST['fornitore_nome'] ?? ''); ?>">
            </label><br><br>

            <label>Stato Prodotto:<br>
                <input type="text" name="stato" 
                       value="<?php echo htmlspecialchars($_POST['stato'] ?? ''); ?>">
            </label><br><br>
            
            <label>Descrizione:<br>
                <textarea name="descrizione" rows="3"><?php echo htmlspecialchars($_POST['descrizione'] ?? ''); ?></textarea>
            </label><br><br>
            
            <label>Specifiche:<br>
                <textarea name="specifiche" rows="3"><?php echo htmlspecialchars($_POST['specifiche'] ?? ''); ?></textarea>
            </label><br><br>
            
            <h3>Allegati</h3>
            <div class="galleria-allegati">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div class="thumb-wrapper">
                        <label>Allegato <?php echo $i; ?>:</label><br>
                        <div class="no-allegato" style="font-size:2em;color:#e67e22;">&#9888;</div>
                        <div class="caption" style="color:#e67e22;">Nessun file presente</div>
                        <input type="file" name="file_allegato<?php echo $i; ?>" accept="image/*,application/pdf">
                    </div>
                <?php endfor; ?>
            </div>

            <div style="text-align:center">
                <button type="submit" class="salva-btn" id="btnSubmit">Aggiungi Prodotto</button>
            </div>

            <div style="text-align:center">
                <button type="button" class="torna-btn" onclick="window.location.href='admin.php'">Torna alla home</button>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const codiceProdotto = document.getElementById('codice_prodotto');
        const statusDiv = document.getElementById('codice-status');
        const btnSubmit = document.getElementById('btnSubmit');
        
        // Controlla codice prodotto in tempo reale MENTRE si scrive
        let timeoutId;
        codiceProdotto.addEventListener('input', function() {
            const codice = this.value.trim().toUpperCase();
            
            // Pulisce il timeout precedente per evitare troppe chiamate
            clearTimeout(timeoutId);
            
            if (!codice) {
                statusDiv.innerHTML = '';
                this.classList.remove('campo-errore', 'validazione-ok');
                btnSubmit.disabled = false;
                return;
            }
            
            // Mostra "verifica in corso" immediatamente
            statusDiv.innerHTML = '<span class="status-checking">🔍 Verifica in corso...</span>';
            
            // Aspetta 500ms dall'ultima digitazione prima di fare la chiamata
            timeoutId = setTimeout(() => {
                // AJAX per verificare se il codice esiste
                const formData = new FormData();
                formData.append('action', 'check_codice');
                formData.append('codice', codice);
                
                fetch('verifica_codice.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        statusDiv.innerHTML = '<span class="status-error">❌ Codice già esistente!</span>';
                        codiceProdotto.classList.add('campo-errore');
                        codiceProdotto.classList.remove('validazione-ok');
                        btnSubmit.disabled = true;
                    } else {
                        statusDiv.innerHTML = '<span class="status-ok">✅ Codice disponibile</span>';
                        codiceProdotto.classList.add('validazione-ok');
                        codiceProdotto.classList.remove('campo-errore');
                        btnSubmit.disabled = false;
                    }
                })
                .catch(error => {
                    statusDiv.innerHTML = '<span class="status-error">⚠️ Errore verifica</span>';
                    console.error('Errore:', error);
                });
            }, 500);
        });
        
        // Valida form prima del submit
        document.getElementById('formAggiungi').addEventListener('submit', function(e) {
            if (codiceProdotto.classList.contains('campo-errore')) {
                e.preventDefault();
                alert('Il codice prodotto è già esistente. Inserire un codice diverso.');
                return false;
            }
        });

        // Blocca invio form con Enter (tranne textarea)
        document.getElementById('formAggiungi').addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
                e.preventDefault();
            }
        });

        // Sistema di autocompletamento
        function setupAutocomplete(fieldName, inputElement) {
            let currentSuggestions = [];
            let selectedIndex = -1;
            let suggestionContainer;

            // Crea il container per i suggerimenti
            const container = document.createElement('div');
            container.className = 'autocomplete-container';
            inputElement.parentNode.insertBefore(container, inputElement);
            container.appendChild(inputElement);

            const suggestionsDiv = document.createElement('div');
            suggestionsDiv.className = 'autocomplete-suggestions';
            container.appendChild(suggestionsDiv);
            suggestionContainer = suggestionsDiv;

            // Gestione input
            inputElement.addEventListener('input', function() {
                const query = this.value.trim();
                if (query.length < 2) {
                    hideSuggestions();
                    return;
                }

                // Chiamata AJAX per ottenere suggerimenti
                fetch('autocomplete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'field=' + encodeURIComponent(fieldName) + '&query=' + encodeURIComponent(query)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.suggestions.length > 0) {
                        showSuggestions(data.suggestions);
                    } else {
                        hideSuggestions();
                    }
                })
                .catch(error => {
                    console.error('Errore autocompletamento:', error);
                    hideSuggestions();
                });
            });

            // Gestione tasti freccia e invio
            inputElement.addEventListener('keydown', function(e) {
                if (currentSuggestions.length === 0) return;

                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        selectedIndex = Math.min(selectedIndex + 1, currentSuggestions.length - 1);
                        updateSelection();
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        selectedIndex = Math.max(selectedIndex - 1, -1);
                        updateSelection();
                        break;
                    case 'Enter':
                        e.preventDefault();
                        if (selectedIndex >= 0) {
                            selectSuggestion(selectedIndex);
                        }
                        break;
                    case 'Escape':
                        hideSuggestions();
                        break;
                }
            });

            // Chiudi suggerimenti quando si clicca fuori
            document.addEventListener('click', function(e) {
                if (!container.contains(e.target)) {
                    hideSuggestions();
                }
            });

            function showSuggestions(suggestions) {
                currentSuggestions = suggestions;
                selectedIndex = -1;
                
                suggestionContainer.innerHTML = '';
                suggestions.forEach((suggestion, index) => {
                    const div = document.createElement('div');
                    div.className = 'autocomplete-suggestion';
                    div.textContent = suggestion;
                    div.addEventListener('click', function() {
                        selectSuggestion(index);
                    });
                    suggestionContainer.appendChild(div);
                });
                
                suggestionContainer.style.display = 'block';
            }

            function hideSuggestions() {
                suggestionContainer.style.display = 'none';
                currentSuggestions = [];
                selectedIndex = -1;
            }

            function updateSelection() {
                const suggestions = suggestionContainer.children;
                for (let i = 0; i < suggestions.length; i++) {
                    suggestions[i].classList.toggle('selected', i === selectedIndex);
                }
            }

            function selectSuggestion(index) {
                if (index >= 0 && index < currentSuggestions.length) {
                    inputElement.value = currentSuggestions[index];
                    hideSuggestions();
                    inputElement.focus();
                }
            }
        }

        // Inizializza autocompletamento per i campi appropriati
        const autocompleteFields = {
            'marca': 'marca',
            'materiale_nome': 'materiale_nome', 
            'materiale_codice': 'materiale_codice',
            'fornitore_nome': 'fornitore_nome',
            'fornitore_codice': 'fornitore_codice',
        };

        Object.keys(autocompleteFields).forEach(fieldName => {
            const input = document.querySelector(`input[name="${fieldName}"], textarea[name="${fieldName}"]`);
            if (input) {
                setupAutocomplete(autocompleteFields[fieldName], input);
            }
        });
    });
    </script>
</body>
</html>
<?php
session_start();
if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    header("Location: login.php");
    exit();
}
include_once 'connessione.php';

$id = isset($_GET['id']) ? $_GET['id'] : '';
$messaggio = '';

// Recupera tutte le marche
$marche = [];
$res = $conn->query("SELECT id_marca, nome_marca FROM marche");
while ($row = $res->fetch_assoc()) $marche[] = $row;

// Recupera tutti i fornitori
$fornitori = [];
$res = $conn->query("SELECT id_fornitore, codice_fornitore, ragione_sociale FROM fornitori");
while ($row = $res->fetch_assoc()) $fornitori[] = $row;

// Recupera tutti i materiali
$materiali = [];
$res = $conn->query("SELECT id_materiale, codice_materiale, nome_materiale FROM materiali");
while ($row = $res->fetch_assoc()) $materiali[] = $row;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prodotto_nome = $_POST['nome_prodotto'] ?? '';
    $materiale_codice = trim($_POST['codice_materiale'] ?? '');
    $materiale_nome = trim($_POST['nome_materiale'] ?? '');
    $marca_nome = trim($_POST['nome_marca'] ?? '');
    $fornitore_codice = trim($_POST['codice_fornitore'] ?? '');
    $sociale_ragione = trim($_POST['ragione_sociale'] ?? '');
    $stato = trim($_POST['stato'] ?? '');
    $descrizione = $_POST['descrizione'] ?? '';
    $specifiche= $_POST['specifiche'] ?? '';

    // MATERIALI
    $stmt = $conn->prepare("SELECT id_materiale FROM materiali WHERE codice_materiale = ? AND nome_materiale = ?");
    $stmt->bind_param("ss", $materiale_codice, $materiale_nome);
    $stmt->execute();
    $stmt->bind_result($materiale_id);
    // Eseguo il fetch e lo salvo nella variabile found, dopodichè chiudo lo statement
    // per evitare conflitti con l'ID che verrà inserito successivamente
    $found = $stmt->fetch();
    $stmt->close();
    if ($found) {
        // Esiste già, usa l'ID trovato
        $materiale_id = $materiale_id;
    } else {
        // Non esiste, crea nuovo record
        $stmt = $conn->prepare("INSERT INTO materiali (codice_materiale, nome_materiale) VALUES (?, ?)");
        $stmt->bind_param("ss", $materiale_codice, $materiale_nome);
        $stmt->execute();
        $materiale_id = $conn->insert_id;
        $stmt->close();
    }

    // MARCHE
    $stmt = $conn->prepare("SELECT id_marca FROM marche WHERE nome_marca = ?");
    $stmt->bind_param("s", $marca_nome);
    $stmt->execute();
    $stmt->bind_result($marca_id);
    $found = $stmt->fetch();
    $stmt->close();
    if ($found) {
        $marca_id = $marca_id;
    } else {
        $stmt = $conn->prepare("INSERT INTO marche (nome_marca) VALUES (?)");
        $stmt->bind_param("s", $marca_nome);
        $stmt->execute();
        $marca_id = $conn->insert_id;
        $stmt->close();
    }

    // FORNITORI
    $stmt = $conn->prepare("SELECT id_fornitore FROM fornitori WHERE codice_fornitore = ? AND ragione_sociale = ?");
    $stmt->bind_param("ss", $fornitore_codice, $sociale_ragione);
    $stmt->execute();
    $stmt->bind_result($fornitore_id);
    $found = $stmt->fetch();
    $stmt->close();
    if ($found) {
        // Utilizza l'ID esistente
        $fornitore_id = $fornitore_id;
    } else {
        // Crea un nuovo record e utilizza l'ID nuovo
        $stmt = $conn->prepare("INSERT INTO fornitori (codice_fornitore, ragione_sociale) VALUES (?, ?)");
        $stmt->bind_param("ss", $fornitore_codice, $sociale_ragione);
        $stmt->execute();
        $fornitore_id = $conn->insert_id;
        $stmt->close();
    }

    //VERSIONE PIù LUNGA PER CONTROLLARE E SOSTITUIRE TRAMITE ID
    // Recupera l'id_dettaglio associato al prodotto
    $stmt = $conn->prepare("SELECT dettagli_id FROM prodotti WHERE codice_prodotto=?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $stmt->bind_result($dettagli_id);
    $stmt->fetch();
    $stmt->close();

    // 1. Cerca se esiste già un record con quei valori
    $stmt = $conn->prepare("SELECT id_dettaglio FROM dettagli WHERE descrizione=? AND specifiche=?");
    $stmt->bind_param("ss", $descrizione, $specifiche);
    $stmt->execute();
    $stmt->bind_result($esistente_id);
    $found = $stmt->fetch();
    $stmt->close();

    if ($found) {
        // 2. Se esiste, aggiorna il prodotto con quell'ID
        $stmt = $conn->prepare("UPDATE prodotti SET dettagli_id=? WHERE id_prodotto=?");
        $stmt->bind_param("is", $esistente_id, $id);
        $stmt->execute();
        $stmt->close();
    } else {
        // 3. Se non esiste, crea nuovo record e aggiorna il prodotto
        $stmt = $conn->prepare("INSERT INTO dettagli (descrizione, specifiche) VALUES (?, ?)");
        $stmt->bind_param("ss", $descrizione, $specifiche);
        $stmt->execute();
        $new_dettagli_id = $conn->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("UPDATE prodotti SET dettagli_id=? WHERE codice_prodotto=?");
        $stmt->bind_param("is", $new_dettagli_id, $id);
        $stmt->execute();
        $stmt->close();
    }

    // ALLEGATI
    for ($i = 1; $i <= 6; $i++) {
        $field = "file_allegato$i";
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] == UPLOAD_ERR_OK) {
            $filename = basename($_FILES[$field]['name']);
            $target_dir = "img/";
            $target_file = $target_dir . $filename;
            move_uploaded_file($_FILES[$field]['tmp_name'], $target_file);
            // Aggiorna il campo allegato nel database
            $stmt = $conn->prepare("UPDATE prodotti SET allegato$i=? WHERE codice_prodotto=?");
            $stmt->bind_param("ss", $target_file, $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    // AGGIORNA PRODOTTO
    $stmt = $conn->prepare("UPDATE prodotti SET nome_prodotto=?, materiale_id=?, marca_id=?, fornitore_id=?, stato=? WHERE codice_prodotto=?");
    $stmt->bind_param("ssssss", $prodotto_nome, $materiale_id, $marca_id, $fornitore_id, $stato, $id);
    $ok = $stmt->execute();
    $messaggio = $ok ? "Modifiche salvate con successo!" : "Errore nel salvataggio!";
    $stmt->close();
}

// Recupera i dati attuali (con join per visualizzazione)
$stmt = $conn->prepare("
    SELECT
        prodotti.codice_prodotto,
        prodotti.nome_prodotto,
        prodotti.stato,
        prodotti.allegato1,
        prodotti.allegato2,
        prodotti.allegato3,
        prodotti.allegato4,
        prodotti.allegato5,
        prodotti.allegato6,
        materiali.nome_materiale,
        materiali.codice_materiale,
        marche.nome_marca,
        fornitori.codice_fornitore,
        fornitori.ragione_sociale,
        dettagli.descrizione,
        dettagli.specifiche
    FROM prodotti
    LEFT JOIN materiali 
        ON prodotti.materiale_id = materiali.id_materiale
    LEFT JOIN marche 
        ON prodotti.marca_id = marche.id_marca
    LEFT JOIN fornitori 
        ON prodotti.fornitore_id = fornitori.id_fornitore
    LEFT JOIN dettagli 
        ON prodotti.dettagli_id = dettagli.id_dettaglio

    WHERE prodotti.codice_prodotto = ?
    LIMIT 1
");
$stmt->bind_param("s", $id);
$stmt->execute();
$result = $stmt->get_result();
$prodotto = $result->fetch_assoc();
$stmt->close();
if (!$prodotto) die("Prodotto non trovato");
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Modifica Prodotto</title>
    <link rel="stylesheet" href="style_modifica_prodotto.css">
    <style>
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
        <h2>Modifica Prodotto: <?php echo htmlspecialchars($prodotto['codice_prodotto']); ?></h2>
        <?php if ($messaggio): ?>
            <div class="messaggio"><?php echo htmlspecialchars($messaggio); ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">

            <label>Nome Prodotto:<br>
                <input type="text" name="nome_prodotto" value="<?php echo htmlspecialchars($prodotto['nome_prodotto'] ?? ''); ?>">
            </label><br><br>

            <label>Codice Materiale:<br>
                <input type="text" name="codice_materiale" value="<?php echo htmlspecialchars($prodotto['codice_materiale'] ?? ''); ?>">
            </label><br><br>

            <label>Materiale:<br>
                <input type="text" name="nome_materiale" value="<?php echo htmlspecialchars($prodotto['nome_materiale'] ?? ''); ?>">
            </label><br><br>

            <label>Marca:<br>
                <input type="text" name="nome_marca" value="<?php echo htmlspecialchars($prodotto['nome_marca'] ?? ''); ?>">
            </label><br><br>

            <label>Nome Fornitore:<br>
                <input type="text" name="codice_fornitore" value="<?php echo htmlspecialchars($prodotto['codice_fornitore'] ?? ''); ?>">
            </label><br><br>

            <label>Ragione Sociale:<br>
                <input type="text" name="ragione_sociale" value="<?php echo htmlspecialchars($prodotto['ragione_sociale'] ?? ''); ?>">
            </label><br><br>

            <label>Stato Prodotto:<br>
                <input type="text" name="stato" value="<?php echo htmlspecialchars($prodotto['stato'] ?? ''); ?>">
            </label><br><br>

            <label>Descrizione:<br>
                <textarea name="descrizione" rows="3"><?php echo htmlspecialchars($prodotto['descrizione'] ?? ''); ?></textarea>
            </label><br><br>

            <label>Specifiche:<br>
                <textarea name="specifiche" rows="3"><?php echo htmlspecialchars($prodotto['specifiche'] ?? ''); ?></textarea>
            </label><br><br>

        <!-- PER MODIFICARE GLI ALLEGATI -->
            <div class="galleria-allegati">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <?php $allegato = $prodotto["allegato$i"] ?? '';
                    $safePath = htmlspecialchars($allegato);
                    $safeName = htmlspecialchars(basename($allegato));
                    ?>
                    <div class="thumb-wrapper" data-img="<?php echo $safePath; ?>">
                        <label>Allegato <?php echo $i; ?>:</label><br>
                        <?php if ($allegato): ?>
                            <?php
                                $ext = strtolower(pathinfo($allegato, PATHINFO_EXTENSION));
                                if (in_array($ext, ['jpg','jpeg','png','gif','webp'])): ?>
                                    <img src="<?php echo $safePath; ?>" class="thumb-img" alt="Anteprima Allegato <?php echo $i; ?>">
                            <?php elseif ($ext === 'pdf'): ?>
                                    <embed src="<?php echo $safePath; ?>#toolbar=0&navpanes=0&scrollbar=0" type="application/pdf" class="thumb-img">
                            <?php else: ?>
                                    <div class="generic-icon">📎</div>
                                    <div class="caption"><a href="<?php echo $safePath; ?>" target="_blank"><?php echo $safeName; ?></a></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="no-allegato" style="font-size:2em;color:#e67e22;">&#9888;</div>
                            <div class="caption" style="color:#e67e22;">Nessun file presente</div>
                        <?php endif; ?>
                        <input type="file" name="file_allegato<?php echo $i; ?>">
                        <input type="hidden" name="allegato<?php echo $i; ?>" value="<?php echo $safePath; ?>">
                    </div>
                <?php endfor; ?>
            </div>
            
            <script>
                function showFileSelector(idx) {
                    // Crea input file temporaneo
                    let input = document.createElement('input');
                    input.type = 'file';
                    input.accept = 'image/*,application/pdf'; // accetta immagini e pdf
                    input.onchange = function(e) {
                        let file = e.target.files[0];
                        if (!file) return;
                        // Mostra anteprima locale
                        let reader = new FileReader();
                        reader.onload = function(ev) {
                            // Aggiorna anteprima
                            let img = document.querySelector('.allegato-box:nth-child(' + idx + ') img');
                            if (img) img.src = ev.target.result;
                            // Puoi anche mostrare il nome file
                            document.getElementById('allegato' + idx).value = file.name;
                        };
                        reader.readAsDataURL(file);
                        // Qui dovrei anche gestire l'upload del file sul server via AJAX o al submit del form
                    };
                    input.click();
                }
            </script>

            <script>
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

                // Inizializza autocompletamento quando la pagina è caricata
                document.addEventListener('DOMContentLoaded', function() {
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

                    // BLOCCA INVIO FORM CON ENTER (tranne textarea)
                    const form = document.querySelector('form');
                    if (form) {
                        form.addEventListener('keydown', function(e) {
                            if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
                                e.preventDefault();
                            }
                        });
                    }
                });
            </script>

            <div style="text-align:center">
                <button type="submit" class="salva-btn">Salva modifiche</button>
            </div>

            <div style="text-align:center">
                <button type="button" class="torna-btn" onclick="window.location.href='admin.php'">Torna alla home</button>
            </div>
        </form>
    </div>
</body>
</html>
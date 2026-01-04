<?php
	// Verifica autenticazione
	session_start();
	if (!isset($_SESSION['ruolo'])) {
		header("Location: login.php");
		exit();
	}

	// Collego file di configurazione
	require_once 'config.php';
	require_once 'simple_config.php';

	// Collego file di connessione al database
	include_once 'connessione.php';
	
	// GESTIONE PARAMETRI RESET PER RIDUCI TUTTO
	$isReset = isset($_GET['reset']) && $_GET['reset'] == '1';
	$resetQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
	$resetLimit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
	$resetFilters = isset($_GET['filters']) ? explode(',', $_GET['filters']) : [];
	
	// Prima ottengo solo il count per l'inizializzazione
	$sql = "SELECT COUNT(*) as total_count FROM prodotti";
	$result = $conn->query($sql);
	$total_count = $result ? $result->fetch_assoc()['total_count'] : 0;
	
	// Configurazione per JavaScript
	$jsConfig = SimpleConfig::getJavaScriptConfig();

	// Conta i prodotti nel carrello per l'utente corrente
	$cart_count = 0;
	if (isset($_SESSION['user_id'])) {
		$user_id = $_SESSION['user_id'];
		$count_query = "SELECT SUM(quantita) as total FROM carrello WHERE user_id = ?";
		$count_stmt = $conn->prepare($count_query);
		$count_stmt->bind_param("i", $user_id);
		$count_stmt->execute();
		$count_result = $count_stmt->get_result();
		if ($row = $count_result->fetch_assoc()) {
			$cart_count = $row['total'] ? (int)$row['total'] : 0;
		}
		$count_stmt->close();
	}
?>

<!DOCTYPE html>
<html lang="it">
	<head>
	<meta charset="UTF-8">
		<!-- Il meta subito sotto è necessario per la parte responsive (@media) nel css-->
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>Catalogo Prodotti e Materiali</title>

		<!-- Collego i font da Google Fonts per uno stile visivo coerente -->
		<link rel="preconnect" href="https://fonts.googleapis.com">
		<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
		<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

		<!-- Collego Font Awesome per le icone -->
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

		<!-- Collego il file CSS -->
		<link rel="stylesheet" href="style.css">
	</head>
	<body>
		<header>
			<h1>Elenco prodotti</h1>
			<nav>
				<ul>
					<li><a href="#" class="active">Home</a></li>
					<li><a href="logout.php">Logout</a></li>
					<li>
						<a href="carrello.php">Carrello
							<?php if ($cart_count > 0): ?>
								<span class="cart-badge"><?php echo $cart_count; ?></span>
							<?php endif; ?>
						</a>
					</li>
				</ul>
			</nav>
		</header>

		<button id="theme-toggle">🌙 Dark Mode</button>

		<div class="container">
			<div class="filter-section">
			
				<!-- Associo ai valori delle colonne nel database i nomi delle colonne che verranno visualizzate nell'interfaccia utente -->
				<?php
					$filters = [
						'codice_prodotto'  => 'Codice Prodotto',
						'nome_prodotto'    => 'Nome Prodotto',
						'codice_materiale' => 'Codice Materiale',
						'nome_materiale'   => 'Nome Materiale',
						'nome_marca'       => 'Marca',
						'ragione_sociale'  => 'Fornitore',
						'stato'			   => 'Stato Prodotto'
					];
				?>
			<!-- Nuovo menù dei filtri (a tendina)-->
				<div class="custom-dropdown">
				<button type="button" id="filterToggle" class="dropdown-button">Seleziona Filtri ▼</button>
				<div class="dropdown-content" id="filterMenu">
					<?php foreach ($filters as $val => $label): ?>
					<label>
						<input type="checkbox" name="filterField" value="<?= $val ?>">
						<?= $label ?>
					</label>
					<?php endforeach; ?>
				</div>

				<button id="resetCheckboxes" class="reset-button">Resetta i filtri di ricerca</button>
				</div>

				<div class="custom-dropdown">
					<button type="button" id="columnsToggle" class="dropdown-button">Colonne ▼</button>
					<div class="dropdown-content" id="columnsMenu">
						<?php foreach ($filters as $val => $label): ?>
						<?php if ($val !== 'codice_prodotto'): ?>
							<label>
							<input type="checkbox" class="column-toggle" value="<?= $val ?>" <?= $val === 'nome_prodotto' ? 'checked' : '' ?>>
							<?= $label ?>
							</label>
						<?php endif; ?>
						<?php endforeach; ?>
						<?php for ($i = 1; $i <= 6; $i++): ?>
						<label>
							<input type="checkbox" class="column-toggle" value="allegato<?= $i ?>">
							Allegato <?= $i ?>
						</label>
						<?php endfor; ?>
					</div>

					<button id="resetColumnsBtn" class="reset-button">Resetta colonne</button>
					<button id="showAllColumnsBtn" class="reset-button">Mostra colonne</button>
				</div>

			<label style="font-weight: bold;">
				Inizia con...
				<input type="checkbox" id="orderCheckbox">
			</label>
			<input type="text" id="materialSearch" placeholder="Inizia a digitare..." autocomplete="off" class="nautical-input-search">
			</div>

			<div class="container_buttons">
				<div>
					<button id="showAllBtn" class="btn_all" type="button">MOSTRA TUTTO
						<span class="error-icon">
							<i class="fas fa-exclamation-triangle"></i>
							<span class="error-tooltip">Carica tutti i dati appesantendo la pagina</span>
						</span>
					</button>
				</div>

				<div>
					<button id="reduceAllBtn" class="btn_res" type="button">RIDUCI TUTTO
						<span class="positive-icon">
							<i class="fas fa-compress-alt"></i>
							<span class="positive-tooltip">Controparte di MOSTRA TUTTO, azzera la visualizzazione dei dati</span>
						</span>
					</button>
				</div>
			</div>

			<div class="tabella-scroll">
				<div class="tabella-container">
					<table class="nautical-table">
					<thead>
						<tr>
							<?php foreach ($filters as $f => $label): ?>
							<th class="sortable" data-sort-field="<?= $f ?>"><?= $label ?> <span class="sort-icon"></span></th>
							<?php endforeach; ?>

							<?php for ($i = 1; $i <= 6; $i++): ?>
							<th>Allegato <?= $i ?></th>
							<?php endfor; ?>
							
							<th>Azioni</th>
						</tr>
						</thead>
					<tbody></tbody>
					</table>
				</div>
			</div>
			
			<!-- Bottoni Vedi Quantità Personalizzate -->
			<div class="pagination-buttons" style="display: flex; gap: 12px; justify-content: center; margin: 20px 0;">
				<button id="see50Btn" class="btn_vedi">Vedi 50</button>
				<button id="see100Btn" class="btn_vedi">Vedi 100</button>
				<button id="see500Btn" class="btn_vedi">Vedi 500</button>
				<button id="see1000Btn" class="btn_vedi">Vedi 1000</button>
			</div>
			
			<!-- Bottone Vedi Meno (centrato sotto) -->
			<div style="display: flex; justify-content: center; margin: 10px 0;">
				<button id="seeLessBtn" class="btn" style="display:none;">Vedi meno</button>
			</div>
			
			<p id="noResultsMessage" style="display:none">Nessun prodotto trovato che corrisponda alla ricerca.</p>
			
			<!-- Indicatore di caricamento -->
			<div id="loadingIndicator" class="loading-indicator" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); z-index:10000; background:rgba(255,255,255,0.9); padding:20px; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.15);">
				<div style="text-align:center;">
					<i class="fas fa-spinner fa-spin" style="font-size:2em; color:#007bff;"></i>
					<p style="margin:10px 0 0 0;">Caricamento...</p>
				</div>
			</div>

			<!-- Contenitore per anteprima immagine -->
			<div id="imageHoverPreview" class="hover-preview" style="display:none; position:absolute; z-index:999;"></div>
		</div>

		<footer>
			<p>&copy; <?php echo date("Y"); ?> La Mia Azienda. Tutti i diritti riservati.</p>
		</footer>

		<script>
			// Configurazione dell'applicazione
			const APP_CONFIG = <?= json_encode($jsConfig) ?>;
			// Prima conferma - avviso sui rischi
			const totalCount = <?= $total_count ?>;
			
			// GESTIONE RESET AUTOMATICO DOPO REDIRECT
			<?php if ($isReset): ?>
			const RESET_DATA = {
				isReset: true,
				query: '<?= addslashes($resetQuery) ?>',
				limit: <?= $resetLimit ?>,
				filters: <?= json_encode($resetFilters) ?>
			};
			console.log('🔥 PAGINA CARICATA CON RESET FORZATO:', RESET_DATA);
			<?php else: ?>
			const RESET_DATA = { isReset: false };
			<?php endif; ?>
			
			// Supporto pressione prolungata su dispositivi touch

		</script>

		<!-- Anchor Torna su -->
		<div id="scrollAnchor">
			<div id="scrollDot"><span style="color:white;font-size:1.5em;">•</span></div>
			<button id="scrollTopBtn">Torna su</button>
			<button id="scrollBottomBtn">Vai in fondo</button>
		</div>

		<script src="admin.js"></script>

	</body>
</html>
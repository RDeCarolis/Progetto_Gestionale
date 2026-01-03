<?php
	session_start();
	if (!isset($_SESSION['ruolo'])) {
		header("Location: login.php");
		exit();
	}

	require_once 'config.php';

	// Connessione al database
	include_once 'connessione.php';
	
	// Recupera i dati dei prodotti e il percorso dell'immagine associata
	$sql = "SELECT 
				prodotti.codice_prodotto,
				prodotti.nome_prodotto,
				prodotti.allegato1,
				prodotti.allegato2,
				prodotti.allegato3,
				prodotti.allegato4,
				prodotti.allegato5,
				prodotti.allegato6
			
			FROM prodotti";
				
	$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
	<!-- Il meta subito sotto è necessario per la parte responsive (@media) nel css-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogo Prodotti e Materiali</title>

    <!-- Collega i font da Google Fonts per uno stile visivo coerente -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

    <!-- Collega Font Awesome per le icone (ancora, bussola, ecc.) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Collega il tuo file CSS nautico. Assicurati che il percorso sia corretto. -->
    <link rel="stylesheet" href="style.css">
</head>
<body>
	<header>
		<h1><i class="fas fa-anchor"></i>Catalogo</h1>
		<nav>
			<ul>
				<li><a href="#" class="active">Home</a></li>
				<li><a href="logout.php">Logout</a></li>
			</ul>
		</nav>
	</header>
	  <div class="container">
		<h2>Elenco Prodotti</h2>
		<div class="filter-section">
		  
			<!-- Questo subito sotto era presente anche nel vecchio metodo dei filtri (non a tendina) -->
			<?php
			$filters = [
			  'codice_prodotto'  => 'Codice Prodotto',
			  'nome_prodotto'    => 'Nome Prodotto',
			  'materiale_codice' => 'Codice Materiale',
			  'nome_materiale'   => 'Nome Materiale',
			  'nome_marca'       => 'Marca',
			  'ragione_sociale'  => 'Fornitore'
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

		  <!-- Subito sotto apro un php che serve solo per fare il commento misto html php quindi dovessi tornare a riesumare questa porzione
				di codice (il vecchio menù dei filtri) potrai togliere l'inizio e la fine del php di questo commento-->
		  <?php
		  /*
		  <div class="filter-options">
			<?php
			  $filters = [
				'codice_prodotto'  => 'Codice Prodotto',
				'nome_prodotto'    => 'Nome Prodotto',
				'materiale_codice' => 'Codice Materiale',
				'nome_materiale'   => 'Nome Materiale',
				'nome_marca'       => 'Marca',
				'ragione_sociale'  => 'Fornitore'
			  ];
			  foreach ($filters as $val => $label): ?>
				<label>
				  <input type="checkbox" name="filterField" value="<?= $val ?>">
				  <?= $label ?>
				</label>
			<?php endforeach; ?>
		  </div>
		  */
		  ?>
		  <!-- Questa chiusura subito sopra di php è l'apertura del php che serve per il commento multirica misto-->
		  <input type="text" id="materialSearch" placeholder="Inizia a digitare..." autocomplete="off" class="nautical-input-search">
		</div>

		<div class="container_buttons">
			<div>
				<button id="showAllBtn" class="btn_all" type="button">MOSTRA TUTTO (A tuo rischio e pericolo)
					<span class="error-icon">
						<i class="fas fa-exclamation-triangle"></i>
						<span class="error-tooltip">Caricando tutti i file appesantisci la pagina</span>
					</span>
				</button>
			</div>
		</div>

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
				  </tr>
				</thead>
			  <tbody></tbody>
			</table>
		</div>
		
		<!-- Bottone Vedi Altro -->
		<button id="loadMoreBtn" class="btn" style="display:none; margin: 20px auto;">Vedi altro</button>
		
		<p id="noResultsMessage" style="display:none">
		  Nessun prodotto trovato che corrisponda alla ricerca.
		</p>
		
		<!-- Contenitore per anteprima immagine -->
		<div id="imageHoverPreview" class="hover-preview" style="display:none; position:absolute; z-index:999;"></div>
	  </div>

	  <footer>
		<p>&copy; <?php echo date("Y"); ?> La Mia Azienda. Tutti i diritti riservati.</p>
        <p><i class="fas fa-compass"></i> Naviga con stile!</p>
	  </footer>

	  <script>
		// Riferimenti DOM
		const searchInput      = document.getElementById('materialSearch');
		const filterCheckboxes = [...document.querySelectorAll('input[name="filterField"]')];
		const resetBtn         = document.getElementById('resetCheckboxes');
		const tableBody        = document.querySelector('.nautical-table tbody');
		const noResultsMessage = document.getElementById('noResultsMessage');
		const sortableHeaders  = [...document.querySelectorAll('.nautical-table th.sortable')];

		let currentSortField = 'codice_prodotto';
		let currentSortOrder = 'asc';
		let currentRow = null; // Per il flicker anteprima
	  
		// JS per il menù a tendina
		const dropdown = document.querySelector('.custom-dropdown');
		const toggleBtn = document.getElementById('filterToggle');
		const filterMenu = document.getElementById('filterMenu');

		// Mostra/nasconde il menu quando clicchi sul bottone
		toggleBtn.addEventListener('click', () => {
		  dropdown.classList.toggle('show');
		});

		// Chiude il menu se clicchi fuori
		document.addEventListener('click', function (event) {
		  if (!dropdown.contains(event.target)) {
			dropdown.classList.remove('show');
		  }
		});

		// (Facoltativo) aggiorna il testo del bottone in base ai filtri selezionati
		const checkboxes = filterMenu.querySelectorAll('input[type="checkbox"]');
		checkboxes.forEach(cb => {
		  cb.addEventListener('change', () => {
			const selectedCount = [...checkboxes].filter(c => c.checked).length;
			if (selectedCount === 0) {
			  toggleBtn.textContent = 'Seleziona Filtri ▼';
			} else {
			  toggleBtn.textContent = `${selectedCount} filtro${selectedCount > 1 ? 'i' : ''} selezionat${selectedCount > 1 ? 'i' : 'o'} ▼`;
			}
			doSearch(); // richiama la funzione di ricerca se vuoi reattività immediata
		  });
		});

		// Funzione per il funzionamento del pulsante MOSTRA TUTTO
		document.getElementById('showAllBtn').addEventListener('click', function(e) {
			if (!confirm('Sei sicuro di voler caricare tutti i prodotti? Questa operazione potrebbe RALLENTARE DRASTICAMENTE o BLOCCARE la pagina.')) {
				return; // annulla l'azione se l'utente clicca "Annulla"
			}
			// Seconda conferma
			if (!confirm("Bada che lo fo pe'ddavvero!!! Uomo avvisato mezzo salvato.\nVuoi continuare?")) {
				return; // annulla l'azione se l'utente clicca "Annulla"
			}
			// Qui puoi mettere il codice che esegue l’azione vera e propria
			const q = searchInput.value.trim();
			let filters = filterCheckboxes.filter(cb=>cb.checked).map(cb=>cb.value);
			if (filters.length === 0) filters = filterCheckboxes.map(cb=>cb.value);

			// Nessun limit: carica tutto
			fetchProducts(q, filters, 0, 1000000) // oppure ometti il parametro limit
			.then(data => {
				loadedData = sortData(data);
				renderTable(loadedData);
				attachSortListeners();
				document.getElementById('loadMoreBtn').style.display = 'none';
				updateSortIcons();
			})
			.catch(err => {
				tableBody.innerHTML = '';
				noResultsMessage.style.display = 'block';
			});
		});

	  // Richiama il server passando query e filtri
	  let currentOffset = 0;
		const pageSize = 5;
		let lastQuery = '';
		let lastFilters = [];

		function fetchProducts(query, filters, offset = 0, limit = pageSize) {
		const params = new URLSearchParams();
		params.append('query', query);
		filters.forEach(f => params.append('filters[]', f));
		params.append('limit', limit);
		params.append('offset', offset);
		params.append('sortField', currentSortField);
		params.append('sortOrder', currentSortOrder);

		return fetch('search.php?' + params.toString())
			.then(res => res.json());
		}

		let loadedData = []; // Quì salvo tutti i dati caricati

		// Dropdown colonne
		const columnsDropdown = document.getElementById('columnsToggle');
		const columnsMenu = document.getElementById('columnsMenu');
		const columnsDropdownContainer = columnsDropdown.parentElement;

		// Mostra/nasconde il menu colonne
		columnsDropdown.addEventListener('click', () => {
		columnsDropdownContainer.classList.toggle('show');
		});

		// Chiude il menu se clicchi fuori
		document.addEventListener('click', function (event) {
		if (!columnsDropdownContainer.contains(event.target)) {
			columnsDropdownContainer.classList.remove('show');
		}
		});

		// Funzione per mostrare/nascondere colonne
		function updateColumnVisibility() {
		// Mappa: nome campo => indice colonna
			const colMap = [
				'codice_prodotto',
				'nome_prodotto',
				'materiale_codice',
				'nome_materiale',
				'nome_marca',
				'ragione_sociale',
				'allegato1',
				'allegato2',
				'allegato3',
				'allegato4',
				'allegato5',
				'allegato6'
			];
			// Ottieni colonne da nascondere
			const checked = {};
			document.querySelectorAll('.column-toggle').forEach(cb => {
				checked[cb.value] = cb.checked;
			});

			// Resetta colonne: solo Nome Prodotto spuntato
			document.getElementById('resetColumnsBtn').addEventListener('click', function() {
				document.querySelectorAll('.column-toggle').forEach(cb => {
					cb.checked = (cb.value === 'nome_prodotto');
				});
				if (searchInput.value.trim() === '') {
					renderTable([]);
					attachSortListeners();
				} else {
					doSearch(false);
				}
			});

			// Mostra tutte le colonne
			document.getElementById('showAllColumnsBtn').addEventListener('click', function() {
				document.querySelectorAll('.column-toggle').forEach(cb => {
					cb.checked = true;
				});
				if (searchInput.value.trim() === '') {
					renderTable([]);
					attachSortListeners();
				} else {
					doSearch(false);
				}
			});

			// Per ogni colonna (tranne codice_prodotto)
			colMap.forEach((col, idx) => {
				// Non nascondere mai la prima colonna
				if (col === 'codice_prodotto') return;
				const show = checked[col];
				// Header
				document.querySelectorAll('.nautical-table th:nth-child(' + (idx+1) + ')').forEach(function(th) {
					if (show) {
						th.classList.remove('colonna-nascosta');
					} else {
						th.classList.add('colonna-nascosta');
					}
				});
				// Celle
				document.querySelectorAll('.nautical-table td:nth-child(' + (idx+1) + ')').forEach(function(td) {
					if (show) {
						td.classList.remove('colonna-nascosta');
					} else {
						td.classList.add('colonna-nascosta');
					}
				});
			});
		}

		// Listener sulle checkbox colonne
		document.querySelectorAll('.column-toggle').forEach(cb => {
			cb.addEventListener('change', function() {
				// Se ci sono dati, aggiorna la tabella con i dati filtrati
				if (loadedData && loadedData.length > 0) {
					const q = searchInput.value.trim().toLowerCase();
					const visibleColumns = getVisibleColumns();
					let filtered = loadedData;

					if (q !== '') {
						filtered = loadedData.filter(row =>
							visibleColumns.some(col => {
								if (col === 'codice_prodotto') return false;
								return (row[col] || '').toString().toLowerCase().includes(q);
							})
						);
					}

					const sorted = sortData(filtered);
					renderTable(sorted);
					attachSortListeners();
					updateSortIcons();
				} else {
					// Se non ci sono dati, aggiorna solo gli header
					renderTable([]);
					attachSortListeners();
				}
			});
		});

		// Creazione tabella
		function renderTable(data, append = false) {
			const visibleColumns = getVisibleColumns();

			// Aggiorna sempre gli header in base alle colonne visibili
			const thead = document.querySelector('.nautical-table thead tr');
			thead.innerHTML = '';
			visibleColumns.forEach(col => {
				if (col === 'codice_prodotto') {
					thead.innerHTML += `<th class="sortable" data-sort-field="codice_prodotto">CODICE PRODOTTO <span class="sort-icon"></span></th>`;
				} else if (col === 'nome_prodotto') {
					thead.innerHTML += `<th class="sortable" data-sort-field="nome_prodotto">NOME PRODOTTO <span class="sort-icon"></span></th>`;
				} else if (col === 'materiale_codice') {
					thead.innerHTML += `<th class="sortable" data-sort-field="materiale_codice">CODICE MATERIALE <span class="sort-icon"></span></th>`;
				} else if (col === 'nome_materiale') {
					thead.innerHTML += `<th class="sortable" data-sort-field="nome_materiale">NOME MATERIALE <span class="sort-icon"></span></th>`;
				} else if (col === 'nome_marca') {
					thead.innerHTML += `<th class="sortable" data-sort-field="nome_marca">MARCA <span class="sort-icon"></span></th>`;
				} else if (col === 'ragione_sociale') {
					thead.innerHTML += `<th class="sortable" data-sort-field="ragione_sociale">FORNITORE <span class="sort-icon"></span></th>`;
				} else if (col.startsWith('allegato')) {
					const n = col.replace('allegato', '');
					thead.innerHTML += `<th>ALLEGATO ${n}</th>`;
				}
			});

			if (!append) tableBody.innerHTML = '';

			// Corpo tabella: solo se ci sono dati
			if (data.length === 0 && !append) {
				// Nessuna riga, solo header visibili
				noResultsMessage.style.display = 'none';
				document.getElementById('loadMoreBtn').style.display = 'none';
				return;
			}
			noResultsMessage.style.display = 'none';
			data.forEach(p => {
				const tr = document.createElement('tr');
				tr.dataset.id = p.codice_prodotto;
				let html = '';
				visibleColumns.forEach(col => {
					if (col === 'codice_prodotto') {
						html += `<td class="codice-cella">${p.codice_prodotto}<i class="fas fa-info-circle" style="margin-left:6px; color:#007bff;" title="Vedi dettagli prodotto"></i></td>`;
					} else if (col.startsWith('allegato')) {
						const slot = col.replace('allegato', '');
						html += renderAllegato(p[col], slot, p.codice_prodotto);
					} else {
						html += `<td>${p[col] || ''}</td>`;
					}
				});
				tr.innerHTML = html;
				tableBody.appendChild(tr);
			});
			updateColumnVisibility();
		}

		function attachSortListeners() {
			const sortableHeaders = [...document.querySelectorAll('.nautical-table th.sortable')];
			sortableHeaders.forEach(h => {
				h.onclick = function() {
					const f = h.dataset.sortField;
					if (f === currentSortField) {
						currentSortOrder = currentSortOrder === 'asc' ? 'desc' : 'asc';
					} else {
						currentSortField = f;
						currentSortOrder = 'asc';
					}
					const sorted = sortData(loadedData);
					renderTable(sorted);
					attachSortListeners();
					updateSortIcons();
				};
			});
		}

		// Funzione di ordinamento naturale
		function naturalCompare(a, b) {
			// Se sono uguali, ritorna 0 subito
			if (a === b) return 0;

			// Split in blocchi numerici e non numerici
			const ax = [], bx = [];
			a.replace(/(\d+)|(\D+)/g, (_, $1, $2) => { ax.push([$1 || Infinity, $2 || ""]) });
			b.replace(/(\d+)|(\D+)/g, (_, $1, $2) => { bx.push([$1 || Infinity, $2 || ""]) });

			while (ax.length && bx.length) {
				const an = ax.shift();
				const bn = bx.shift();

				// Confronta blocchi di lettere
				if (an[1] !== bn[1]) return an[1] < bn[1] ? -1 : 1;

				// Confronta blocchi numerici
				const n1 = Number(an[0]), n2 = Number(bn[0]);
				if (n1 !== n2) return n1 - n2;
			}
		// Se uno è più corto, viene prima
		return ax.length - bx.length;
		}
		
		function renderAllegato(path, slot, codice) {
		  if (!path) return '<td></td>';

		  const fileName = path.split('/').pop();
		  const estensione = fileName.split('.').pop().toLowerCase();

		  let icona = '📎'; // predefinita generica

		  if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(estensione)) {
			icona = '🖼️';
		  } else if (estensione === 'pdf') {
			icona = '📄';
		  } else if (['zip', 'rar', '7z'].includes(estensione)) {
			icona = '🗜️';
		  } else if (['doc', 'docx'].includes(estensione)) {
			icona = '📝';
		  } else if (['xls', 'xlsx'].includes(estensione)) {
			icona = '📊';
		  }

		  return `
			<td class="allegato-cella" data-img="${path}" data-slot="${slot}" data-codice="${codice}">
			  <a href="${path}" target="_blank" title="Apri ${fileName}">${icona}</a>
			</td>
		  `;
		}
		
	  /*
		// poi, subito dopo aver definito renderTable:
		// Nuovo codice che permette l'apertura in una nuova scheda
		tableBody.addEventListener('click', e => {
		  let tr = e.target.closest('tr');
		  if (!tr || !tr.dataset.id) return;

		  const url = `dettagli.php?id=${encodeURIComponent(tr.dataset.id)}`;
		  const newTab = window.open(url, '_blank');

		  // Alcuni browser possono bloccare popup: questa riga cerca di portare in primo piano
		  if (newTab) {
			newTab.focus();
		  }
		});
		*/

		// Funzione che restituisce le colonne attualmente visibili
		function getVisibleColumns() {
			// codice_prodotto sempre visibile
			const visible = ['codice_prodotto'];
			document.querySelectorAll('.column-toggle').forEach(cb => {
				if (cb.checked) visible.push(cb.value);
			});
			return visible;
		}
		
		// Nuovo Listener click per gestore non solo i prodotti ma anche gli allegati
		tableBody.addEventListener('click', e => {
		  const tr = e.target.closest('tr');
		  const cell = e.target.closest('td');
		  if (!tr || !tr.dataset.id || !cell) return;

		  // Se clicco su un link dentro una cella allegato → apri il file
		  if (cell.classList.contains('allegato-cella')) {
			const link = e.target.closest('a');
			if (link && link.href) {
			  window.open(link.href, '_blank');
			  e.stopPropagation();
			  e.preventDefault();
			  return;
			}
		  }

		  // ✅ Solo se clicco su cella codice → vai ai dettagli
		  if (cell.classList.contains('codice-cella')) {
			const url = `dettagli.php?id=${encodeURIComponent(tr.dataset.id)}`;
			const newTab = window.open(url, '_blank');
			if (newTab) newTab.focus();
		  }
		});

		// Ordinamento alfanumerico per codice e lessicografico per gli altri
		/*
		function alphanumCompare(a, b) {
			const rx = /^([a-zA-Z]*)(\d+)$/;
			const ma = a.match(rx), mb = b.match(rx);
			if (ma && mb) {
			  const [ , pa, na ] = ma;
			  const [ , pb, nb ] = mb;
			  if (pa.toLowerCase() < pb.toLowerCase()) return -1;
			  if (pa.toLowerCase() > pb.toLowerCase()) return 1;
			  return parseInt(na,10) - parseInt(nb,10);
			}
		return a.localeCompare(b);
		}
		*/

		//Funzione di ordinamento che può essere usata per ordinare i dati prima di renderizzarli
	  function sortData(arr) {
		return [...arr].sort((x,y) => {
		  let r;
		  if (currentSortField === 'codice_prodotto') {
			r = naturalCompare(
				(x[currentSortField]||'').toString(),
				(y[currentSortField]||'').toString()
			);
		  } else {
			const xa = (x[currentSortField]||'').toLowerCase();
			const ya = (y[currentSortField]||'').toLowerCase();
			r = xa > ya ? 1 : xa < ya ? -1 : 0;
		  }
		  return currentSortOrder==='asc'? r : -r;
		});
	  }

	  // Freccette di ordinamento
	  function updateSortIcons() {
		document.querySelectorAll('.nautical-table th.sortable').forEach(h => {
			const ic = h.querySelector('.sort-icon');
			ic.textContent = '';
			if (h.dataset.sortField === currentSortField) {
			ic.textContent = currentSortOrder === 'asc' ? ' ▲' : ' ▼';
			}
		});
		}

	  // Funzione principale di ricerca
	  function doSearch(isLoadMore = false) {
		const q = searchInput.value.trim();
		const visibleColumns = getVisibleColumns();

		let filters = filterCheckboxes.filter(cb=>cb.checked).map(cb=>cb.value);
		if (filters.length === 0) filters = filterCheckboxes.map(cb=>cb.value);

		if (!isLoadMore) {
			currentOffset = 0;
			loadedData = []; // Resetta i dati caricati
			lastQuery = q;
			lastFilters = filters;
		}

		if (q === '') {
			tableBody.innerHTML = '';
			noResultsMessage.style.display = 'none';
			document.getElementById('loadMoreBtn').style.display = 'none';
			return;
		}

		fetchProducts(q, filters, currentOffset, pageSize)
			.then(data => {
				// FILTRA SOLO SULLE COLONNE VISIBILI
				const filtered = data.filter(row => {
					// Cerca la query SOLO nei campi visibili (escluso codice_prodotto)
					return visibleColumns.some(col => {
						if (col === 'codice_prodotto') return false; // non cercare nel codice
						return (row[col] || '').toString().toLowerCase().includes(q);
					});
				});

				if (isLoadMore) {
					loadedData = loadedData.concat(filtered);
				} else {
					loadedData = filtered;
				}
				const sorted = sortData(loadedData);
				renderTable(sorted);
				attachSortListeners();
				updateSortIcons();
				if (filtered.length === pageSize) {
					document.getElementById('loadMoreBtn').style.display = 'block';
				} else {
					document.getElementById('loadMoreBtn').style.display = 'none';
				}
				if (!isLoadMore) currentOffset = pageSize;
				else currentOffset += pageSize;
			})
			.catch(err => {
				console.error(err);
				tableBody.innerHTML = '';
				noResultsMessage.style.display = 'block';
				document.getElementById('loadMoreBtn').style.display = 'none';
			});
		}

	  // Event listeners
	  searchInput.addEventListener('input', () => doSearch(false));
		filterCheckboxes.forEach(cb => cb.addEventListener('change', () => doSearch(false)));
		resetBtn.addEventListener('click', () => {
		filterCheckboxes.forEach(cb=>cb.checked=false);
		toggleBtn.textContent = 'Seleziona Filtri ▼';
		doSearch(false);
		});

		document.getElementById('loadMoreBtn').addEventListener('click', () => {
		doSearch(true);
		});

		/*
		// Ordina solo i dati già caricati
	  sortableHeaders.forEach(h => {
		h.addEventListener('click', () => {
		  const f = h.dataset.sortField;
		  if (f === currentSortField) {
			currentSortOrder = currentSortOrder==='asc'? 'desc' : 'asc';
		  } else {
			currentSortField = f;
			currentSortOrder = 'asc';
		  }
		  const sorted = sortData(loadedData);
		  renderTable(sorted)
		  updateSortIcons();
		});
	  });
	  */
	  
		// Crea il contenitore per le anteprime hover se non esiste
		document.addEventListener('DOMContentLoaded', function() {
		  const tableBody = document.querySelector('.nautical-table tbody');

		  // Crea e inserisci dinamicamente il div se non esiste già
		  let previewDiv = document.getElementById('imageHoverPreview');
		  if (!previewDiv) {
			previewDiv = document.createElement('div');
			previewDiv.id = 'imageHoverPreview';
			previewDiv.style.position = 'absolute';
			previewDiv.style.display = 'none';
			previewDiv.style.zIndex = '999';
			previewDiv.className = 'hover-preview';
			document.body.appendChild(previewDiv);
		  }
		  
		  // Vari mouseover ecc... per gli allegati
		  let hoverTimer = null;

			tableBody.addEventListener('mouseover', function (e) {
			  clearTimeout(hoverTimer);

			  const cell = e.target.closest('.allegato-cella');
			  if (!cell || !cell.dataset.img) return;

			  const { pageX, pageY } = e;
			  const fileUrl = cell.dataset.img;
			  const estensione = fileUrl.split('.').pop().toLowerCase();

			  hoverTimer = setTimeout(() => {
				let contenuto = '';

				if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(estensione)) {
				  contenuto = `<img src="${fileUrl}" alt="Anteprima immagine" loading="lazy" style="max-width:200px;">`;
				} else if (estensione === 'pdf') {
				  contenuto = `<embed src="${fileUrl}" type="application/pdf" width="200" height="250">`;
				} else {
				  const fileName = fileUrl.split('/').pop();
				  contenuto = `<div style="padding:6px 10px; font-size:0.9em;">
					<strong>File:</strong> ${fileName}<br>
					<span style="color:#888;">(anteprima non disponibile)</span>
				  </div>`;
				}

				previewDiv.innerHTML = contenuto;
				previewDiv.style.display = 'block';
				previewDiv.style.top = (pageY + 10) + 'px';
				previewDiv.style.left = (pageX + 10) + 'px';
			  }, 300);
			});

			tableBody.addEventListener('mouseout', function (e) {
			  const cell = e.target.closest('.allegato-cella');
			  if (!cell) return;

			  const related = e.relatedTarget;
			  const isStillInside = related && cell.contains(related);

			  if (!isStillInside) {
				clearTimeout(hoverTimer);
				hoverTimer = null;
				previewDiv.style.display = 'none';
				previewDiv.innerHTML = '';
			  }
			});
		});

		// Appena la pagina è pronta, aggiorna la visibilità delle colonne
		document.addEventListener('DOMContentLoaded', function() {
			updateColumnVisibility();

			const scrollDot = document.getElementById('scrollDot');
			const scrollTopBtn = document.getElementById('scrollTopBtn');

			// Mostra/nasconde il pulsante "Torna su" al click sul pallino
			scrollDot.addEventListener('click', function() {
				scrollTopBtn.style.display = scrollTopBtn.style.display === 'none' ? 'block' : 'none';
			});

			// Torna in cima alla pagina
			scrollTopBtn.addEventListener('click', function() {
				//window.scrollTo({ top: 0, behavior: 'smooth' }); Per scroll fluido ma lento
				window.scrollTo(0, 0); // scroll immediato
				scrollTopBtn.style.display = 'none';
			});

			// Nascondi il pulsante se scrolli di nuovo
			window.addEventListener('scroll', function() {
				if (window.scrollY < 100) {
					scrollTopBtn.style.display = 'none';
				}
			});
		});

		// Supporto pressione prolungata su dispositivi touch

	</script>

	  <!-- Anchor Torna su -->
	<div id="scrollAnchor" style="position:fixed;top:24px;right:24px;z-index:9999;">
	<div id="scrollDot" style="width:22px;height:22px;background:#007bff;border-radius:50%;box-shadow:0 2px 8px rgba(0,0,0,0.15);cursor:pointer;display:flex;align-items:center;justify-content:center;">
		<span style="color:white;font-size:1.5em;">•</span>
	</div>
	<button id="scrollTopBtn" style="display:none;margin-top:8px;padding:6px 16px;border:none;border-radius:6px;background:#007bff;color:white;cursor:pointer;font-weight:bold;box-shadow:0 2px 8px rgba(0,0,0,0.10);">Torna su</button>
	</div>

</body>
</html>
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
	$sql = "SELECT prodotti.codice_prodotto,
			prodotti.nome_prodotto,
			immagini.immagine
			
			FROM prodotti
			
			LEFT JOIN immagini
				ON prodotti.immagine_id = immagini.id_immagine";
				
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
				<li><a href="#">Home</a></li>
				<li><a href="#" class="active">Prodotti</a></li>
				<li><a href="#">Materiali</a></li>
				<li><a href="#">Contatti</a></li>
				<li><a href="logout.php">Logout</a></li>
			</ul>
		</nav>
	</header>
	  <div class="container">
		<h2>Elenco Prodotti</h2>
		<div class="filter-section">
		  <h3>Filtra per:</h3>
		  
			<!-- Questo subito sotto era presente anche nel vecchio metodo dei filtri (non a tendina) -->
			<?php
			$filters = [
			  'codice_prodotto'  => 'Codice Prodotto',
			  'nome_prodotto'    => 'Nome Prodotto',
			  'materiale_codice' => 'Codice Materiale',
			  'nome_materiale'   => 'Nome Materiale'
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
		  <button id="resetCheckboxes" class="reset-button">Resetta i filtri di ricerca</button>
		  <input type="text" id="materialSearch" placeholder="Inizia a digitare..." autocomplete="off" class="nautical-input-search">
		</div>
		  
		<table class="nautical-table">
		  <thead>
			<tr>
			  <?php foreach ($filters as $f => $label): ?>
				<th data-sort-field="<?= $f ?>" class="sortable">
				  <?= $label ?><span class="sort-icon"></span>
				</th>
			  <?php endforeach; ?>
			</tr>
		  </thead>
		  <tbody></tbody>
		</table>
		<p id="noResultsMessage" style="display:none">Nessun prodotto trovato che corrisponda alla ricerca.</p>
		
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

	  // Richiama il server passando query e filtri
	  function fetchProducts(query, filters) {
		const params = new URLSearchParams();
		params.append('query', query);
		filters.forEach(f => params.append('filters[]', f));

		console.log('📤 GET search.php?' + params.toString());
		return fetch('search.php?' + params.toString())
				.then(res => res.json());
	  }

	  // Render tabella
	  function renderTable(data) {
		tableBody.innerHTML = '';
		if (data.length === 0) {
		  noResultsMessage.style.display = 'block';
		  return;
		}
		noResultsMessage.style.display = 'none';
		data.forEach(p => {
		  const tr = document.createElement('tr');
		  // L'attributo data-id (dataset.id) quì sotto serve per non fare una cosa del genere su ogni riga di codice:
		  // <td><a href="details.php?id=${encodeURIComponent(p.codice_prodotto)}">${p.codice_prodotto}</a></td>
		  // <td><a href="details.php?id=${encodeURIComponent(p.codice_prodotto)}">${p.nome_prodotto}</a></td>
		  // (poi però va messo un listener sul tbody subito sotto) La ripetizione di p.codice_prodotto non è un errore, devono puntare allo steso oggetto
		  // La ripetizione di p.codice_prodotto non è un errore (poi però va messo un listener sul tbody subito sotto)
		  tr.dataset.id = p.codice_prodotto;
		  // Da notare che 3 righe sopra (commenti esclusi) in data.forEach(p => ecc... Quella p è un item che poi servirà quì sotto per definire i campi
		  // Non è la p di prodotto, poteva essere qualsiasi valore, ad esempio item e quindi ogni campo <td> sarebbe stato item.codice_prodotto
		  // Non lo cambio perchè potrebbe essere utilizzato anche da qualche altra parte
		  tr.innerHTML = `
			<td>${p.codice_prodotto}</td>
			<td>${p.nome_prodotto}</td>
			<td>${p.materiale_codice}</td>
			<td>${p.nome_materiale}</td>
		  `;
		  tableBody.appendChild(tr);
		});
	  }
	  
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


	  // Ordinamento alfanumerico per codice e lessicografico per gli altri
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

	  function sortData(arr) {
		return [...arr].sort((x,y) => {
		  let r;
		  if (currentSortField === 'codice_prodotto') {
			r = alphanumCompare(x[currentSortField]||'', y[currentSortField]||'');
		  } else {
			const xa = (x[currentSortField]||'').toLowerCase();
			const ya = (y[currentSortField]||'').toLowerCase();
			r = xa>ya?1: xa<ya?-1:0;
		  }
		  return currentSortOrder==='asc'? r : -r;
		});
	  }

	  // Freccette di ordinamento
	  function updateSortIcons() {
		sortableHeaders.forEach(h => {
		  const ic = h.querySelector('.sort-icon');
		  ic.textContent = '';
		  if (h.dataset.sortField === currentSortField) {
			ic.textContent = currentSortOrder==='asc'? ' ▲':' ▼';
		  }
		});
	  }

	  // Funzione principale di ricerca
	  function doSearch() {
		const q = searchInput.value.trim();
		// Costruisco array filtri, fallback a tutti se vuoto
		let filters = filterCheckboxes.filter(cb=>cb.checked).map(cb=>cb.value);
		if (filters.length === 0) {
		  filters = filterCheckboxes.map(cb=>cb.value);
		}
		// Se campo vuoto, pulisco e torno
		if (q === '') {
		  tableBody.innerHTML = '';
		  noResultsMessage.style.display = 'none';
		  return;
		}
		fetchProducts(q, filters)
		  .then(data => {
			const sorted = sortData(data);
			renderTable(sorted);
			updateSortIcons();
		  })
		  .catch(err => {
			console.error(err);
			tableBody.innerHTML = '';
			noResultsMessage.style.display = 'block';
		  });
	  }

	  // Event listeners
	  searchInput.addEventListener('input', doSearch);
	  filterCheckboxes.forEach(cb => cb.addEventListener('change', doSearch));
	  resetBtn.addEventListener('click', () => {
		filterCheckboxes.forEach(cb=>cb.checked=false);
		toggleBtn.textContent = 'Seleziona Filtri ▼'; // Aggiorna il testo del bottone al click di reset button
		doSearch(); // funzione che aggiorna i risultati
	  });
	  sortableHeaders.forEach(h => {
		h.addEventListener('click', () => {
		  const f = h.dataset.sortField;
		  if (f === currentSortField) {
			currentSortOrder = currentSortOrder==='asc'? 'desc' : 'asc';
		  } else {
			currentSortField = f;
			currentSortOrder = 'asc';
		  }
		  doSearch();
		});
	  });
	  
	  // Serve ai vari mouse in fondo al codice per l'anteprima immagine con hover (non serve con i vecchi mouseover ecc...)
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
	  
		/* backup funzionante
		
			// Anteprima immagine su hover riga prodotto per mostrare al passaggio sopra un campo
			tableBody.addEventListener('mouseover', function(e) {
			  const row = e.target.closest('tr');
			  if (row && row.dataset.id) {
				fetch('getImagePreview.php?codice=' + encodeURIComponent(row.dataset.id))
				  .then(res => res.json())
				  .then(data => {
					if (data.imageUrl) {
					  const preview = document.getElementById('imageHoverPreview');
					  preview.innerHTML = `<img src="${data.imageUrl}" loading="lazy" style="max-width:200px;">`;
					  preview.style.display = 'block';
					}
				  });
			  }
			});
			
			tableBody.addEventListener('mouseout', function() {
			  const preview = document.getElementById('imageHoverPreview');
			  preview.style.display = 'none';
			});
		*/
			
			// Metodo nuovo per fare quello scritto nel commento sopra
			let hoverTimer = null;

		/*	Backup di mouseover
			tableBody.addEventListener('mouseover', function (e) {
			  const row = e.target.closest('tr');
			  if (!row || !row.dataset.id) return;

			  // Imposta il timer per mostrare l'immagine dopo 1 secondo
			  hoverTimer = setTimeout(() => {
				fetch('getImagePreview.php?codice=' + encodeURIComponent(row.dataset.id))
				  .then(res => res.json())
				  .then(data => {
					if (data.imageUrl) {
					  previewDiv.innerHTML = `<img src="${data.imageUrl}" loading="lazy" style="max-width:200px;">`;
					  previewDiv.style.display = 'block';
					}
				  });
			  }, 500); // ritardo di 1 secondo
			});
		*/
		
			tableBody.addEventListener('mouseover', function (e) {
			  const row = e.target.closest('tr');
			  if (row === currentRow) return; // Evita doppia fetch
				currentRow = row; // Memorizza la riga attuale


			  const { pageX, pageY } = e;

			  // Salva la riga corrente in una variabile globale
			  currentRow = row;

			  hoverTimer = setTimeout(() => {
				fetch('getImagePreview.php?codice=' + encodeURIComponent(row.dataset.id))
				  .then(res => res.json())
				  .then(data => {
					if (data.imageUrl) {
					  previewDiv.innerHTML = `<img src="${data.imageUrl}" loading="lazy" style="max-width:200px;">`;
					  previewDiv.style.display = 'block';
					  previewDiv.style.top = (pageY + 10) + 'px';
					  previewDiv.style.left = (pageX + 10) + 'px';
					}
				  });
			  }, 500);
			});
			
			tableBody.addEventListener('mouseout', function (e) {
			  if (!e.relatedTarget || !e.target.closest('tr')?.contains(e.relatedTarget)) {
				clearTimeout(hoverTimer);
				currentRow = null;
				previewDiv.style.display = 'none';
				previewDiv.innerHTML = '';
			  }
			});

			// Mousemove serve per far comparire l'anteprima sempre accanto al cursore, seguendolo
			tableBody.addEventListener('mousemove', function(e) {
			  const preview = document.getElementById('imageHoverPreview');
			  if (preview.style.display === 'block') {
				preview.style.top = (e.pageY + 10) + 'px';
				preview.style.left = (e.pageX + 10) + 'px';
			  }
			});
			
			// Supporto pressione prolungata su dispositivi touch
			let longPressTimer = null;

			tableBody.addEventListener('touchstart', function (e) {
			  const row = e.target.closest('tr');
			  if (!row || !row.dataset.id) return;

			  longPressTimer = setTimeout(() => {
				fetch('getImagePreview.php?codice=' + encodeURIComponent(row.dataset.id))
				  .then(res => res.json())
				  .then(data => {
					if (data.imageUrl) {
					  const preview = document.getElementById('imageHoverPreview');
					  preview.innerHTML = `<img src="${data.imageUrl}" alt="Anteprima prodotto" loading="lazy" style="max-width:200px;">`;
					  preview.style.display = 'block';
					  preview.style.top = window.scrollY + e.touches[0].clientY + 'px';
					  preview.style.left = '10px';
					}
				  });
			  }, 500); // attiva dopo 500ms
			}, { passive: true });

			tableBody.addEventListener('touchend', function () {
			  clearTimeout(longPressTimer);
			  const preview = document.getElementById('imageHoverPreview');
			  preview.style.display = 'none';
			});
		});
	  </script>
</body>
</html>
// Funzione di utility per escape HTML
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Funzioni di utility per il caricamento
function showLoading(show = true) {
    const loader = document.getElementById('loadingIndicator');
    if (loader) {
        loader.style.display = show ? 'block' : 'none';
    }
}

// Debouncing per ottimizzare le ricerche
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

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

let renderTableVersion = 0; // Per tracciare la versione del rendering

let isLoadingCancelled = false; // Serve per l'opzione di annullamento del caricamento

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
    // Prima conferma - avviso sui rischi
    if (!confirm(`Sei sicuro di voler caricare tutti i ${totalCount.toLocaleString()} prodotti? Questa operazione rallenterà drasticamente la pagina.`)) {
        return; // annulla l'azione se l'utente clicca "Annulla"
    }
    // Qui puoi mettere il codice che esegue l’azione vera e propria
    const q = searchInput.value.trim().toLowerCase();
    let filters = filterCheckboxes.filter(cb=>cb.checked).map(cb=>cb.value);
    if (filters.length === 0) filters = filterCheckboxes.map(cb=>cb.value);

    // Nessun limit: carica tutto ma in modo ottimizzato
    if (totalCount > 5000) {
        // Per dataset molto grandi, carica a batch da 2000
        loadAllInBatches(q, filters, totalCount);
    } else {
        // Per dataset normali, carica tutto insieme
        fetchProducts(q, filters, 0, 1000000) // oppure ometti il parametro limit
        .then(data => {
            loadedData = sortData(data);
            renderTable(loadedData);
            attachSortListeners();
            updateLoadButtons(true); // Sempre visibili
            document.getElementById('seeLessBtn').style.display = 'none';
            updateSortIcons();
            
            // Aggiorna le variabili di stato per essere coerenti con RIDUCI TUTTO
            currentOffset = data.length; // Offset = numero totale di record caricati
            loadStack = []; // Stack vuoto perché abbiamo caricato tutto
            
            console.log(`✅ MOSTRA TUTTO completato: ${loadedData.length} record, offset=${currentOffset}, stack resettato`);
            
            // Ri-sincronizza le colonne dopo il caricamento completo
            syncFilterCheckboxesWithColumns();
            // Forza un refresh completo per garantire che tutto funzioni
            ensureFullSync();
        })
        .catch(err => {
            tableBody.innerHTML = '';
            noResultsMessage.style.display = 'block';
        });
    }
});

// Per grandi dataset a batch
// SOLUZIONE RADICALE - RIDUCI TUTTO CON AJAX DIRETTA
async function absoluteResetTo50() {
    console.log('🔥🔥🔥 ABSOLUTE RESET - SOLUZIONE RADICALE AJAX DIRETTA');
    
    const currentQuery = searchInput.value.trim();
    
    if (currentQuery === '') {
        // Nessuna ricerca = tabella vuota
        console.log('   NESSUNA RICERCA: Tabella completamente vuota');
        
        loadedData = [];
        currentOffset = 0;
        loadStack = [];
        lastQuery = '';
        lastFilters = [];
        
        if (tableBody) tableBody.innerHTML = '';
        if (noResultsMessage) noResultsMessage.style.display = 'none';
        
        document.querySelectorAll('.nautical-table tbody tr.selected').forEach(row => {
            row.classList.remove('selected');
        });
        
        const seeLessBtn = document.getElementById('seeLessBtn');
        if (seeLessBtn) seeLessBtn.style.display = 'none';
        
        updateLoadButtons(true);
        console.log('✅ RIDUCI TUTTO: Tabella svuotata (nessuna ricerca attiva)');
        return Promise.resolve(0);
    }
    
    console.log(`🔥 AJAX DIRETTA: Carico ESATTAMENTE 50 record per query: "${currentQuery}"`);
    
    try {
        // 1. RESET BRUTALE DI TUTTO
        loadedData = [];
        currentOffset = 0;
        loadStack = [];
        lastQuery = '';
        lastFilters = [];
        
        // 2. PULIZIA DOM
        if (tableBody) tableBody.innerHTML = '';
        if (noResultsMessage) noResultsMessage.style.display = 'none';
        
        document.querySelectorAll('.nautical-table tbody tr.selected').forEach(row => {
            row.classList.remove('selected');
        });
        
        const seeLessBtn = document.getElementById('seeLessBtn');
        if (seeLessBtn) seeLessBtn.style.display = 'none';
        
        // 3. CHIAMATA AJAX DIRETTA E INDIPENDENTE
        showLoading(true);
        
        // Ottieni i filtri attuali
        let currentFilters = filterCheckboxes.filter(cb => cb.checked).map(cb => cb.value);
        if (currentFilters.length === 0) {
            currentFilters = filterCheckboxes.map(cb => cb.value);
        }
        
        // AJAX diretta che bypassa completamente fetchProducts
        const formData = new FormData();
        formData.append('action', 'search');
        formData.append('q', currentQuery);
        formData.append('filters', JSON.stringify(currentFilters));
        formData.append('sortField', currentSortField);
        formData.append('sortOrder', currentSortOrder);
        formData.append('offset', '0');
        formData.append('limit', '50'); // ESATTAMENTE 50 record
        
        const response = await fetch('search.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('   AJAX DIRETTA ricevuta:', result);
        
        // 4. AGGIORNA STATO COMPLETAMENTE
        loadedData = result.products || [];
        totalCount = result.total || 0;
        currentOffset = 0;
        loadStack = []; // Stack vuoto
        lastQuery = currentQuery;
        lastFilters = [...currentFilters];
        
        // 5. RENDERIZZA ESATTAMENTE I 50 RECORD CARICATI
        renderTable(loadedData);
        attachSortListeners();
        updateLoadButtons(true); // Sempre visibili
        
        showLoading(false);
        
        console.log(`✅ RIDUCI TUTTO SUCCESSO: ${loadedData.length} record caricati e mostrati`);
        console.log(`   Total disponibili: ${totalCount}, Stack: vuoto, Offset: 0`);
        
        return loadedData.length;
        
    } catch (error) {
        console.error('💥 RIDUCI TUTTO FALLITO:', error);
        showLoading(false);
        throw error;
    }
}

// Nuova funzione per caricare grandi dataset a batch con pulsante Annulla
async function loadAllInBatches(query, filters, totalCount) {
    try {
        const batchSize = 2000; // APP_CONFIG.batchLoadSize || 2000;
        const totalBatches = Math.ceil(totalCount / batchSize);
        let allData = [];
        isLoadingCancelled = false;

        // Mostra loader personalizzato con pulsante Annulla SOLO per "Mostra tutto"
        const loader = document.getElementById('loadingIndicator');
        if (loader) {
            loader.innerHTML = `
                <div style="text-align:center;">
                    <i class="fas fa-spinner fa-spin" style="font-size:2em; color:#007bff;"></i>
                    <p style="margin:10px 0 0 0;">Caricamento... <span id="progressPercent">0</span>%</p>
                    <div style="width:200px; height:4px; background:#eee; border-radius:2px; margin:10px auto;">
                        <div id="progressBar" style="width:0%; height:100%; background:#007bff; border-radius:2px; transition:width 0.3s;"></div>
                    </div>
                    <button id="cancelLoadingBtn" style="margin-top:12px;padding:6px 18px;border:none;border-radius:6px;background:#dc3545;color:white;cursor:pointer;font-weight:bold;">Annulla</button>
                </div>
            `;
            loader.style.display = 'block';
            // Listener per il pulsante Annulla
            setTimeout(() => {
                const cancelBtn = document.getElementById('cancelLoadingBtn');
                if (cancelBtn) {
                    cancelBtn.onclick = function() {
                        isLoadingCancelled = true;
                        loader.style.display = 'none';
                    };
                }
            }, 0);
        }

        // Ciclo di caricamento batch
        for (let i = 0; i < totalBatches; i++) {
            if (isLoadingCancelled) {
                // Se annullato, chiudi loader e interrompi
                if (loader) loader.style.display = 'none';
                return;
            }
            const offset = i * batchSize;
            const data = await fetchProducts(query, filters, offset, batchSize);
            allData = allData.concat(data);

            // Aggiorna l'indicatore di progresso
            const progress = Math.round((i + 1) / totalBatches * 100);
            if (loader) {
                const percent = loader.querySelector('#progressPercent');
                const bar = loader.querySelector('#progressBar');
                if (percent) percent.textContent = progress;
                if (bar) bar.style.width = progress + '%';
            }
        }

        // Al termine, aggiorna la tabella e lo stato
        loadedData = sortData(allData);
        renderTable(loadedData);
        attachSortListeners();
        updateLoadButtons(true); // Sempre visibili
        document.getElementById('seeLessBtn').style.display = 'none';
        updateSortIcons();

        // IMPORTANTE: Reset delle variabili per compatibilità con RIDUCI TUTTO
        // Dopo MOSTRA TUTTO, RIDUCI TUTTO dovrà fare una ricerca completamente nuova
        currentOffset = 0; // Reset offset così RIDUCI TUTTO funziona correttamente
        loadStack = []; // Stack vuoto 

        console.log(`✅ MOSTRA TUTTO (batch) completato: ${loadedData.length} record, offset resettato a 0 per compatibilità RIDUCI TUTTO`);

        // Ri-sincronizza le colonne dopo il caricamento completo
        syncFilterCheckboxesWithColumns();
        // Forza un refresh completo per garantire che tutto funzioni
        ensureFullSync();

        // Nascondi loader
        if (loader) loader.style.display = 'none';
    } catch (err) {
        // In caso di errore, nascondi loader e mostra messaggio
        const loader = document.getElementById('loadingIndicator');
        if (loader) loader.style.display = 'none';
        tableBody.innerHTML = '';
        noResultsMessage.style.display = 'block';
    }
}

// Funzione helper per garantire la sincronizzazione completa dopo il caricamento
function ensureFullSync() {
    // Re-sincronizza tutto dopo il caricamento completo
    syncFilterCheckboxesWithColumns();
    updateFilterToggleText();
    
    // Debug: stampa lo stato delle colonne
    console.log('Colonne visibili:', getVisibleColumns());
    console.log('Checkbox colonne:', 
        [...document.querySelectorAll('.column-toggle')].map(cb => ({
            value: cb.value, 
            checked: cb.checked
        }))
    );
}

// Richiama il server passando query e filtri
let currentOffset = 0;
const pageSize = 50; // Cambiato da 20 a 50 come richiesto
let lastQuery = '';
let lastFilters = [];

// Stack per tenere traccia dei caricamenti per il "vedi meno"
let loadStack = []; // Ogni elemento sarà { amount: number, offset: number }

function fetchProducts(query, filters, offset = 0, limit = pageSize) {
    // Crea chiave cache per questa ricerca
    const cacheKey = `${query}|${filters.join(',')}|${offset}|${limit}|${currentSortField}|${currentSortOrder}`;
    
    // Se è in cache e non è "MOSTRA TUTTO", restituisci dalla cache
    if (limit < 1000000 && searchCache.has(cacheKey)) {
        return Promise.resolve(searchCache.get(cacheKey));
    }
    
    const params = new URLSearchParams();
    params.append('query', query);
    filters.forEach(f => params.append('filters[]', f));
    params.append('limit', limit);
    params.append('offset', offset);
    params.append('sortField', currentSortField);
    params.append('sortOrder', currentSortOrder);

    const orderCheckbox = document.getElementById('orderCheckbox');
    if (orderCheckbox && orderCheckbox.checked) {
        params.append('exactOrder', '1');
    }

    showLoading(true);
    return fetch('search.php?' + params.toString())
        .then(res => res.json())
        .then(data => {
            // Salva in cache solo se non è "MOSTRA TUTTO"
            if (limit < 1000000) {
                // Gestisci dimensione cache
                if (searchCache.size >= maxCacheSize) {
                    const firstKey = searchCache.keys().next().value;
                    searchCache.delete(firstKey);
                }
                searchCache.set(cacheKey, data);
            }
            return data;
        })
        .finally(() => showLoading(false));
}

let loadedData = []; // Quì salvo tutti i dati caricati

// Cache semplice per le ricerche (ottimizzazione performance)
const searchCache = new Map();
const maxCacheSize = 50; // Massimo 50 ricerche in cache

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

// Sincronizza lo stato dei filtri con le colonne visibili:
// - Se una colonna è visibile, il filtro corrispondente è opaco normale.
// - Se una colonna NON è visibile, il filtro è deselezionato e reso semitrasparente.
function syncFilterCheckboxesWithColumns() {
    const visibleColumns = getVisibleColumns(); // Ottiene l'elenco delle colonne attualmente visibili
    filterCheckboxes.forEach(cb => {
        if (visibleColumns.includes(cb.value)) {
            // Se la colonna è visibile: ripristina l'opacità
            cb.parentElement.style.opacity = '';
        } else {
            cb.parentElement.style.opacity = '0.5';
        }
        cb.disabled = false;
    });
}

function updateFilterToggleText() {
    const selectedCount = filterCheckboxes.filter(c => c.checked).length;
    const toggleBtn = document.getElementById('filterToggle');
    if (selectedCount === 0) {
        toggleBtn.textContent = 'Seleziona Filtri ▼';
    } else {
        toggleBtn.textContent = `${selectedCount} filtro${selectedCount > 1 ? 'i' : ''} selezionat${selectedCount > 1 ? 'i' : 'o'} ▼`;
    }
}

filterCheckboxes.forEach(cb => {
    cb.addEventListener('change', function() {
        // Se la colonna non è visibile, rendila visibile
        const columnToggle = document.querySelector('.column-toggle[value="' + cb.value + '"]');
        if (columnToggle && !columnToggle.checked) {
            columnToggle.checked = true;
            syncFilterCheckboxesWithColumns();
        }
        doSearch(false);
    });
});

// Listener sulle checkbox colonne
document.querySelectorAll('.column-toggle').forEach(cb => {
    cb.addEventListener('change', function() {
        syncFilterCheckboxesWithColumns();
        // Se la colonna è stata nascosta, deseleziona anche il filtro relativo
        if (!cb.checked) {
            const filterCb = document.querySelector('input[name="filterField"][value="' + cb.value + '"]');
            if (filterCb && filterCb.checked) {
                filterCb.checked = false;
            }
        }
        updateFilterToggleText();
        // Forza un re-render completo della tabella, sempre
        if (loadedData && loadedData.length > 0) {
            renderTable(loadedData);
            attachSortListeners();
            updateSortIcons && updateSortIcons();
        } else if (searchInput.value.trim() !== '') {
            doSearch(false);
        } else {
            // Anche se non ci sono dati caricati e la ricerca è vuota, aggiorna la tabella
            renderTable([]);
            attachSortListeners();
            updateSortIcons && updateSortIcons();
        }
    });
});

// Creazione tabella con ottimizzazioni per grandi dataset
function renderTable(data, append = false, forceComplete = false) {
    const visibleColumns = getVisibleColumns();
    const maxRenderBatch = forceComplete ? data.length : 150; // Se forceComplete, renderizza tutto subito

    // Incrementa la versione ogni volta che parte un nuovo rendering
    renderTableVersion++;
    const thisRenderVersion = renderTableVersion;

    // Rimuovi selezione quando la tabella viene ricreata
    if (!append) {
        document.querySelectorAll('.nautical-table tbody tr.selected').forEach(row => {
            row.classList.remove('selected');
        });
    }

    // *** FIX: Svuota sempre il tbody prima di ogni rendering ***
    tableBody.innerHTML = '';

    // Aggiorna sempre gli header in base alle colonne visibili
    const thead = document.querySelector('.nautical-table thead tr');
    thead.innerHTML = '';
    visibleColumns.forEach(col => {
        if (col === 'codice_prodotto') {
            thead.innerHTML += `<th class="sortable" data-sort-field="codice_prodotto">CODICE PRODOTTO <span class="sort-icon"></span></th>`;
        } else if (col === 'nome_prodotto') {
            thead.innerHTML += `<th class="sortable" data-sort-field="nome_prodotto">NOME PRODOTTO <span class="sort-icon"></span></th>`;
        } else if (col === 'codice_materiale') {
            thead.innerHTML += `<th class="sortable" data-sort-field="codice_materiale">CODICE MATERIALE <span class="sort-icon"></span></th>`;
        } else if (col === 'nome_materiale') {
            thead.innerHTML += `<th class="sortable" data-sort-field="nome_materiale">NOME MATERIALE <span class="sort-icon"></span></th>`;
        } else if (col === 'nome_marca') {
            thead.innerHTML += `<th class="sortable" data-sort-field="nome_marca">MARCA <span class="sort-icon"></span></th>`;
        } else if (col === 'ragione_sociale') {
            thead.innerHTML += `<th class="sortable" data-sort-field="ragione_sociale">FORNITORE <span class="sort-icon"></span></th>`;
        } else if (col === 'stato') {
            thead.innerHTML += `<th class="sortable" data-sort-field="stato">STATO PRODOTTO <span class="sort-icon"></span></th>`;
        } else if (col.startsWith('allegato')) {
            const n = col.replace('allegato', '');
            thead.innerHTML += `<th>ALLEGATO ${n}</th>`;
        }
    });

    // Corpo tabella: solo se ci sono dati
    if (data.length === 0 && !append) {
        noResultsMessage.style.display = 'none';
        updateLoadButtons(false);
        return;
    }
    noResultsMessage.style.display = 'none';

    function colorePallino(stato) {
        switch ((stato || '').toLowerCase()) {
            case 'in uso': return '<span class="pallino pallino_in_uso"></span>';
            case 'dismesso': return '<span class="pallino pallino_dismesso"></span>';
            case 'in esaurimento': return '<span class="pallino pallino_in_esaurimento"></span>';
            default: return '<span class="pallino pallino_sconosciuto"></span><a><span>Sconosciuto</span></a>';
        }
    }

    // Rendering a batch per evitare blocchi del browser
    function renderBatch(startIndex) {
        // Se la versione è cambiata, interrompi il rendering
        if (thisRenderVersion !== renderTableVersion) return;
        
        const endIndex = Math.min(startIndex + maxRenderBatch, data.length);
        const fragment = document.createDocumentFragment();

        for (let i = startIndex; i < endIndex; i++) {
            const p = data[i];
            const tr = document.createElement('tr');
            tr.dataset.id = p.codice_prodotto;
            let html = '';
            visibleColumns.forEach(col => {
                if (col === 'codice_prodotto') {
                    html += `<td class="codice-cella">${escapeHtml(p.codice_prodotto)}<i class="fas fa-info-circle" style="margin-left:6px; color:#007bff;" title="Vedi dettagli prodotto"></i></td>`;
                } else if (col.startsWith('allegato')) {
                    const slot = col.replace('allegato', '');
                    html += renderAllegato(p[col], slot, p.codice_prodotto);
                } else if (col === 'stato') {    
                    html += `<td>${colorePallino(p[col])} ${escapeHtml(p[col] || '')}</td>`;          
                } else {
                    html += `<td>${escapeHtml(p[col] || '')}</td>`;
                }
            });
            tr.innerHTML = html;
            fragment.appendChild(tr);
        }

        tableBody.appendChild(fragment);

        // Se ci sono ancora dati da renderizzare, continua asincrono (solo se non forceComplete)
        if (endIndex < data.length && !forceComplete) {
            requestAnimationFrame(() => renderBatch(endIndex));
        }
    }

    // Inizia il rendering
    renderBatch(0);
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
            doSearch(false);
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
    <td class="allegato-cella" data-img="${escapeHtml(path)}" data-slot="${escapeHtml(slot)}" data-codice="${escapeHtml(codice)}" data-file-url="${escapeHtml(path)}" style="cursor: pointer;" title="Clicca per aprire ${escapeHtml(fileName)}">
        ${icona}
    </td>
    `;
}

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

    // Se clicco su una cella allegato → apri il file
    if (cell.classList.contains('allegato-cella') && cell.dataset.fileUrl) {
    window.open(cell.dataset.fileUrl, '_blank');
    e.stopPropagation();
    e.preventDefault();
    return;
    }

    // Se clicco su cella codice → mostra popup VEDI/MODIFICA
    if (cell.classList.contains('codice-cella')) {
        // Rimuovi eventuale popup precedente
        let popup = document.getElementById('codicePopup');
        if (popup) popup.remove();

        // Crea il popup
        popup = document.createElement('div');
        popup.id = 'codicePopup';
        popup.style.position = 'fixed';
        popup.style.left = (e.clientX + 10) + 'px';
        popup.style.top = (e.clientY + 10) + 'px';
        popup.style.background = '#fff';
        popup.style.border = '1px solid #007bff';
        popup.style.borderRadius = '8px';
        popup.style.boxShadow = '0 4px 16px rgba(0,0,0,0.15)';
        popup.style.padding = '18px 22px';
        popup.style.zIndex = 9999;
        popup.innerHTML = `
            <div style="font-weight:bold; margin-bottom:10px;">Codice: ${escapeHtml(tr.dataset.id)}</div>
            <button id="vediBtn" style="margin-right:12px; padding:6px 18px; background:#007bff; color:#fff; border:none; border-radius:5px; cursor:pointer;">VEDI</button>
            ${window.location.pathname.includes('user.php') ? 
                '<button id="carrelloBtn" style="margin-right:12px; padding:6px 18px; background:#28a745; color:#fff; border:none; border-radius:5px; cursor:pointer;"><i class="fas fa-shopping-cart"></i> CARRELLO</button>' : 
                '<button id="modificaBtn" style="margin-right:12px; padding:6px 18px; background:#28a745; color:#fff; border:none; border-radius:5px; cursor:pointer;">MODIFICA</button>'}
            <button id="closePopupBtn" style="margin-left:18px; padding:6px 12px; background:#ccc; color:#333; border:none; border-radius:5px; cursor:pointer;">×</button>
        `;
        document.body.appendChild(popup);

        // Listener chiusura popup
        popup.querySelector('#closePopupBtn').onclick = () => popup.remove();

        // Listener VEDI
        popup.querySelector('#vediBtn').onclick = () => {
            window.open(`dettagli.php?id=${encodeURIComponent(tr.dataset.id)}`, '_blank');
            popup.remove();
        };

        // Listener MODIFICA o CARRELLO in base alla pagina
        if (window.location.pathname.includes('user.php')) {
            const carrelloBtn = popup.querySelector('#carrelloBtn');
            if (carrelloBtn) {
                carrelloBtn.onclick = () => {
                    aggiungiAlCarrello(tr.dataset.id);
                    popup.remove();
                };
            }
        } else {
            const modificaBtn = popup.querySelector('#modificaBtn');
            if (modificaBtn) {
                modificaBtn.onclick = () => {
                    window.location.href = `modifica_prodotto.php?id=${encodeURIComponent(tr.dataset.id)}`;
                    popup.remove();
                };
            }
        }

        // Chiudi popup se clicchi fuori
        setTimeout(() => {
            document.addEventListener('mousedown', function handler(ev) {
                if (!popup.contains(ev.target)) {
                    popup.remove();
                    document.removeEventListener('mousedown', handler);
                }
            });
        }, 0);

        return;
    }

    // Per tutte le altre celle → evidenzia la riga
    // Prima rimuovi l'evidenziazione da tutte le altre righe
    document.querySelectorAll('.nautical-table tbody tr.selected').forEach(row => {
    row.classList.remove('selected');
    });
    
    // Evidenzia la riga corrente
    tr.classList.add('selected');
    console.log('Riga selezionata:', tr.dataset.id);
});

// Listener per rimuovere selezione quando si clicca fuori dalla tabella
document.addEventListener('click', function(e) {
    // Se il click non è sulla tabella, rimuovi la selezione
    if (!e.target.closest('.nautical-table')) {
    document.querySelectorAll('.nautical-table tbody tr.selected').forEach(row => {
        row.classList.remove('selected');
    });
    }
});

//Funzione di ordinamento che può essere usata per ordinare i dati prima di renderizzarli
function sortData(arr) {
return [...arr].sort((x,y) => {
    const xVal = x[currentSortField] || '';
    const yVal = y[currentSortField] || '';
    
    // Gestione delle celle vuote: mettile sempre alla fine
    if (xVal === '' && yVal !== '') return 1;  // x vuoto, y pieno -> x dopo y
    if (xVal !== '' && yVal === '') return -1; // x pieno, y vuoto -> x prima y
    if (xVal === '' && yVal === '') return 0;  // entrambi vuoti -> uguali
    
    let r;
    if (currentSortField === 'codice_prodotto') {
    r = naturalCompare(xVal.toString(), yVal.toString());
    } else {
    const xa = xVal.toLowerCase();
    const ya = yVal.toLowerCase();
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

// Funzione generica per caricare una quantità specifica di record
async function loadSpecificAmount(amount) {
    const q = searchInput.value.trim();
    const visibleColumns = getVisibleColumns();

    let filters = filterCheckboxes.filter(cb=>cb.checked).map(cb=>cb.value);
    if (filters.length === 0) filters = filterCheckboxes.map(cb=>cb.value);

    console.log(`📈 CARICAMENTO ${amount}: query="${q}", currentOffset=${currentOffset}, stack=${loadStack.length}`);
    
    const startingDataLength = loadedData.length; // Salva la lunghezza iniziale

    try {
        let result;
        
        if (q === '') {
            // Se non c'è ricerca, carica direttamente dal server senza filtri
            console.log(`   Caricamento diretto (senza ricerca) di ${amount} record`);
            const data = await fetchProducts('', filters, currentOffset, amount);
            result = {
                data: data,
                newOffset: currentOffset + amount,
                totalFetched: data.length
            };
        } else {
            // Se c'è una ricerca, usa la funzione di fetch con filtri
            result = await fetchMinimumRecords(q, filters, currentOffset, amount, visibleColumns);
        }
        
        // Aggiungi i nuovi dati a quelli esistenti
        loadedData = loadedData.concat(result.data);
        const sorted = sortData(loadedData);
        renderTable(sorted);
        attachSortListeners();
        updateSortIcons();
        
        // Aggiungi al stack i dati realmente aggiunti
        const actuallyAdded = result.data.length;
        const offsetBeforeLoad = currentOffset; // Salva l'offset prima del caricamento
        
        // Aggiorna offset
        currentOffset = result.newOffset;
        
        loadStack.push({ 
            requestedAmount: amount, 
            actuallyAdded: actuallyAdded, 
            offset: offsetBeforeLoad // Offset prima di questo caricamento
        });
        
        // Mostra i pulsanti di caricamento sempre (potrebbero esserci sempre più dati)
        updateLoadButtons(result.data.length >= amount || result.totalFetched >= amount);
        
        // Mostra sempre il pulsante "Vedi meno" se ci sono elementi nello stack
        document.getElementById('seeLessBtn').style.display = loadStack.length > 0 ? 'block' : 'none';
        
        console.log(`✅ CARICAMENTO COMPLETATO: richiesti=${amount}, aggiunti=${actuallyAdded}, totale=${loadedData.length}, stack=${loadStack.length}`);
        console.log(`   Stack ultimo elemento:`, loadStack[loadStack.length - 1]);
    } catch (err) {
        console.error('❌ ERRORE CARICAMENTO:', err);
    }
}

// Funzione per aggiornare la visibilità dei pulsanti di caricamento
function updateLoadButtons(hasMoreData) {
    // I pulsanti "Vedi" sono sempre visibili per permettere il caricamento diretto
    document.getElementById('see50Btn').style.display = 'block';
    document.getElementById('see100Btn').style.display = 'block';
    document.getElementById('see500Btn').style.display = 'block';
    document.getElementById('see1000Btn').style.display = 'block';
}

const orderCheckbox = document.getElementById('orderCheckbox');
function doSearch(isLoadMore = false) {
    const q = searchInput.value.trim().toLowerCase();
    const visibleColumns = getVisibleColumns();
    const exactOrder = orderCheckbox && orderCheckbox.checked;

    let filters = filterCheckboxes.filter(cb=>cb.checked).map(cb=>cb.value);
    if (filters.length === 0) filters = filterCheckboxes.map(cb=>cb.value);

    if (!isLoadMore) {
        currentOffset = 0;
        loadedData = []; // Resetta i dati caricati
        lastQuery = q;
        lastFilters = filters;
        
        // Rimuovi selezione durante la ricerca
        document.querySelectorAll('.nautical-table tbody tr.selected').forEach(row => {
            row.classList.remove('selected');
        });
    }

    if (q === '') {
        tableBody.innerHTML = '';
        noResultsMessage.style.display = 'none';
        updateLoadButtons(true); // Mostra sempre i bottoni anche senza ricerca
        document.getElementById('seeLessBtn').style.display = loadStack.length > 0 ? 'block' : 'none';
        // Non resettare lo stack se ci sono già dati caricati
        if (loadedData.length === 0) {
            loadStack = []; // Reset dello stack solo se non ci sono dati
        }
        return;
    }

    if (!isLoadMore) {
        // Per la ricerca iniziale, garantiamo di ottenere almeno 50 record visualizzati
        console.log(`🔍 RICERCA INIZIALE: query="${q}", filters=[${filters.join(',')}], target=${pageSize}`);
        
        fetchMinimumRecords(q, filters, currentOffset, pageSize, visibleColumns, exactOrder)
            .then(result => {
                loadedData = result.data;
                loadStack = []; // Reset dello stack per una nuova ricerca
                
                const sorted = sortData(loadedData);
                renderTable(sorted);
                attachSortListeners();
                updateSortIcons();
                
                currentOffset = result.newOffset;
                
                // Mostra i bottoni se potrebbero esserci più dati
                updateLoadButtons(result.totalFetched >= pageSize);
                document.getElementById('seeLessBtn').style.display = 'none';
                
                console.log(`✅ RICERCA COMPLETATA: visualizzati=${loadedData.length}, fetchati=${result.totalFetched}, newOffset=${currentOffset}`);
            })
            .catch(err => {
                console.error('❌ ERRORE RICERCA:', err);
                tableBody.innerHTML = '';
                noResultsMessage.style.display = 'block';
                updateLoadButtons(false);
            });
    } else {
        // Per i caricamenti aggiuntivi, usiamo la logica esistente
        fetchProducts(q, filters, currentOffset, pageSize)
            .then(data => {
                let filtered;
                if (filterCheckboxes.some(cb => cb.checked)) {
                    filtered = data.filter(row =>
                        filters.some(col =>
                            exactOrder
                                ? (row[col] || '').toString().toLowerCase().startsWith(q)
                                : (row[col] || '').toString().toLowerCase().includes(q)
                        )
                    );
                } else {
                    filtered = data.filter(row =>
                        visibleColumns.some(col =>
                            exactOrder
                                ? (row[col] || '').toString().toLowerCase().startsWith(q)
                                : (row[col] || '').toString().toLowerCase().includes(q)
                        )
                    );
                }

                loadedData = loadedData.concat(filtered);
                const sorted = sortData(loadedData);
                renderTable(sorted);
                attachSortListeners();
                updateSortIcons();
                
                updateLoadButtons(data.length >= pageSize);
                document.getElementById('seeLessBtn').style.display = loadStack.length > 0 ? 'block' : 'none';
                
                currentOffset += pageSize;
                console.log(`Caricamento aggiuntivo: richiesti ${pageSize}, fetchati ${data.length}, filtrati ${filtered.length}. Totale: ${loadedData.length}`);
            })
            .catch(err => {
                console.error(err);
                tableBody.innerHTML = '';
                noResultsMessage.style.display = 'block';
                updateLoadButtons(false);
            });
    }
}

// Funzione helper per garantire il numero minimo di record visualizzati
async function fetchMinimumRecords(query, filters, startOffset, targetCount, visibleColumns, exactOrder = false) {
    const q = searchInput.value.trim().toLowerCase();
    let allData = [];
    let currentOffset = startOffset;
    let totalFetched = 0;
    
    while (allData.length < targetCount && totalFetched < targetCount * 3) { // Safety limit
        const data = await fetchProducts(query, filters, currentOffset, pageSize);
        if (data.length === 0) break; // No more data available
        
        let filtered;
        if (filterCheckboxes.some(cb => cb.checked)) {
            filtered = data.filter(row =>
                filters.some(col =>
                    exactOrder
                        ? (row[col] || '').toString().toLowerCase().startsWith(q)
                        : (row[col] || '').toString().toLowerCase().includes(q)
                )
            );
        } else {
            filtered = data.filter(row =>
                visibleColumns.some(col =>
                    exactOrder
                        ? (row[col] || '').toString().toLowerCase().startsWith(q)
                        : (row[col] || '').toString().toLowerCase().includes(q)
                )
            );
        }
        
        allData = allData.concat(filtered);
        currentOffset += pageSize;
        totalFetched += data.length;
        
        console.log(`fetchMinimumRecords: batch fetchato ${data.length}, filtrato ${filtered.length}, totale filtrato ${allData.length}/${targetCount}`);
        
        // Se abbiamo fetchato meno record di quelli richiesti, non ci sono più dati
        if (data.length < pageSize) break;
    }
    
    return {
        data: allData.slice(0, targetCount), // Restituisci esattamente targetCount
        newOffset: currentOffset,
        totalFetched: totalFetched
    };
}

// Event listeners
const debouncedSearch = debounce(() => doSearch(false), 500); // APP_CONFIG.searchDebounceMs || 500;
searchInput.addEventListener('input', debouncedSearch);
filterCheckboxes.forEach(cb => {
    cb.addEventListener('change', function() {
        // Se la colonna non è visibile, rendila visibile
        const columnToggle = document.querySelector('.column-toggle[value="' + cb.value + '"]');
        let colWasHidden = false;
        if (columnToggle && !columnToggle.checked) {
            columnToggle.checked = true;
            colWasHidden = true;
        }
        syncFilterCheckboxesWithColumns();
        // Aggiorna la tabella SEMPRE, anche senza ricerca attiva
        if (searchInput.value.trim() === '') {
            renderTable(loadedData && loadedData.length ? loadedData : []);
            attachSortListeners();
            updateSortIcons && updateSortIcons();
        } else {
            doSearch(false);
        }
    });
});

resetBtn.addEventListener('click', () => {
    filterCheckboxes.forEach(cb=>cb.checked=false);
    toggleBtn.textContent = 'Seleziona Filtri ▼';
doSearch(false);
});

// Bottone "Vedi meno": rimuove l'ultimo caricamento dallo stack
document.getElementById('seeLessBtn').addEventListener('click', () => {
    if (loadStack.length > 0) {
        const lastLoad = loadStack.pop();
        
        console.log(`📉 VEDI MENO: rimuovo ultimo caricamento`, lastLoad);
        console.log(`   Prima: ${loadedData.length} record, stack: ${loadStack.length + 1}`);
        
        // Rimuovi i record realmente aggiunti, non quelli richiesti
        const recordsToRemove = lastLoad.actuallyAdded;
        if (loadedData.length >= recordsToRemove) {
            loadedData = loadedData.slice(0, -recordsToRemove);
        }
        
        // Aggiorna l'offset
        currentOffset = lastLoad.offset;
        
        // Re-renderizza la tabella
        const sorted = sortData(loadedData);
        renderTable(sorted);
        attachSortListeners();
        updateSortIcons();
        
        // Aggiorna la visibilità dei pulsanti
        updateLoadButtons(true); // Sempre true perché possiamo caricare di più
        document.getElementById('seeLessBtn').style.display = loadStack.length > 0 ? 'block' : 'none';
        
        console.log(`✅ VEDI MENO COMPLETATO: rimossi=${recordsToRemove}, totale=${loadedData.length}, stack=${loadStack.length}, offset=${currentOffset}`);
    }
});

// Listener per i nuovi bottoni di paginazione
document.getElementById('see50Btn').addEventListener('click', () => {
    loadSpecificAmount(50);
});

document.getElementById('see100Btn').addEventListener('click', () => {
    loadSpecificAmount(100);
});

document.getElementById('see500Btn').addEventListener('click', () => {
    loadSpecificAmount(500);
});

document.getElementById('see1000Btn').addEventListener('click', () => {
    loadSpecificAmount(1000);
});

// Listener per "Resetta colonne"
document.getElementById('resetColumnsBtn').addEventListener('click', function() {
    document.querySelectorAll('.column-toggle').forEach(cb => {
        cb.checked = (cb.value === 'nome_prodotto');
    });
    // Deseleziona i filtri relativi alle colonne nascoste
    document.querySelectorAll('.column-toggle').forEach(cb => {
        if (!cb.checked) {
            const filterCb = document.querySelector('input[name="filterField"][value="' + cb.value + '"]');
            if (filterCb && filterCb.checked) {
                filterCb.checked = false;
            }
        }
    });
    updateFilterToggleText();
    syncFilterCheckboxesWithColumns();
    // Forza un re-render COMPLETO della tabella
    renderTable(loadedData, false, true); // <--- AGGIUNGI forceComplete = true
    attachSortListeners();
    updateSortIcons && updateSortIcons();
});

// Listener per "Mostra Colonne"
document.getElementById('showAllColumnsBtn').addEventListener('click', function() {
    document.querySelectorAll('.column-toggle').forEach(cb => {
        cb.checked = true;
    });
    // (Qui non serve deselezionare i filtri perché tutte le colonne sono visibili)
    syncFilterCheckboxesWithColumns();
    // Forza un re-render completo della tabella, sempre
    if (loadedData && loadedData.length > 0) {
        renderTable(loadedData);
        attachSortListeners();
        updateSortIcons && updateSortIcons();
    } else {
        // Anche se non ci sono dati caricati, aggiorna la tabella
        renderTable([]);
        attachSortListeners();
        updateSortIcons && updateSortIcons();
    }
});

// All'avvio pagina: mostra solo le colonne di default e nessun filtro attivo
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.column-toggle').forEach(cb => {
        cb.checked = (cb.value === 'nome_prodotto');
    });
    
    // NESSUN FILTRO ATTIVO DI DEFAULT
    filterCheckboxes.forEach(cb => {
        cb.checked = false;
    });
    if (toggleBtn) {
        toggleBtn.textContent = 'Seleziona Filtri ▼';
    }
    
    syncFilterCheckboxesWithColumns(); // Sincronizza checkbox filtri con colonne visibili
    
    // Inizializza i bottoni di paginazione come sempre visibili
    updateLoadButtons(true);
    document.getElementById('seeLessBtn').style.display = 'none';
    
    // SOLUZIONE DEFINITIVA - SOSTITUISCE COMPLETAMENTE IL LISTENER
    const reduceAllBtn = document.getElementById('reduceAllBtn');
    if (reduceAllBtn) {
        console.log('✅ Pulsante RIDUCI TUTTO trovato, sostituzione completa listener');
        
        // RIMUOVI TUTTI I LISTENER ESISTENTI clonando l'elemento
        const newReduceBtn = reduceAllBtn.cloneNode(true);
        reduceAllBtn.parentNode.replaceChild(newReduceBtn, reduceAllBtn);
        
        // AGGIUNGI IL NUOVO LISTENER UNICO
        newReduceBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            console.log('🔥🔥🔥 CLICK RIDUCI TUTTO - SOLUZIONE FINALE BRUTALE');
            
            // SOLUZIONE BRUTALE: Ricarica la pagina con parametri specifici
            forceCompleteReset();
        });
    } else {
        console.error('❌ ERRORE: Pulsante reduceAllBtn non trovato nel DOM!');
    }
    
    if (searchInput.value.trim() === '') {
        renderTable([]);
        attachSortListeners();
        updateSortIcons && updateSortIcons();
    } else {
        doSearch(false);
    }
    
    // GESTIONE RESET DOPO REDIRECT
    if (typeof RESET_DATA !== 'undefined' && RESET_DATA.isReset) {
        console.log('🔥🔥🔥 RESET AUTOMATICO RILEVATO, APPLICAZIONE IN CORSO...');
        handleAutomaticReset();
    }
});

// FUNZIONE PER GESTIRE IL RESET
function handleAutomaticReset() {
    console.log('🔥 APPLICAZIONE RESET AUTOMATICO:', RESET_DATA);
    
    try {
        // 1. Imposta la query di ricerca
        if (RESET_DATA.query && searchInput) {
            searchInput.value = RESET_DATA.query;
        }
        
        // Pulisci eventuali filtri vuoti
        if (RESET_DATA.filters) {
            RESET_DATA.filters = RESET_DATA.filters.filter(f => f !== '');
        }
        
        // 2. RESET COMPLETO DEI FILTRI per "RESETTA TUTTO"
        // Se non ci sono filtri specifici nei parametri, significa reset completo
        if (!RESET_DATA.filters || RESET_DATA.filters.length === 0) {
            // RESET COMPLETO: Tutti i filtri disattivati e testo resettato
            filterCheckboxes.forEach(cb => {
                cb.checked = false; // Tutti disattivati (comportamento di default)
            });
            
            // Reset del testo del bottone filtri - NESSUN FILTRO ATTIVO
            if (toggleBtn) {
                toggleBtn.textContent = 'Seleziona Filtri ▼';
            }
            
            console.log('   RESET COMPLETO: Tutti i filtri deselezionati');
        } else {
            // Imposta filtri specifici se presenti
            filterCheckboxes.forEach(cb => {
                cb.checked = RESET_DATA.filters.includes(cb.value);
            });
            
            // Aggiorna il testo del filtro
            const selectedCount = RESET_DATA.filters.length;
            if (toggleBtn) {
                if (selectedCount === 0) {
                    toggleBtn.textContent = 'Seleziona Filtri ▼';
                } else {
                    toggleBtn.textContent = `${selectedCount} filtro${selectedCount > 1 ? 'i' : ''} selezionat${selectedCount > 1 ? 'i' : 'o'} ▼`;
                }
            }
            
            console.log(`   FILTRI SPECIFICI: ${selectedCount} filtri impostati`);
        }
        
        // 🔥 NUOVO: Sincronizza le colonne con i filtri attivi
        // Se un filtro è attivo, la colonna corrispondente deve essere visibile
        const activeFilters = filterCheckboxes.filter(cb => cb.checked).map(cb => cb.value);
        
        // Prima imposta le colonne di default (nome_prodotto sempre visibile)
        document.querySelectorAll('.column-toggle').forEach(cb => {
            cb.checked = (cb.value === 'nome_prodotto');
        });
        
        // Poi rendi visibili le colonne corrispondenti ai filtri attivi
        activeFilters.forEach(filterValue => {
            const columnToggle = document.querySelector('.column-toggle[value="' + filterValue + '"]');
            if (columnToggle) {
                columnToggle.checked = true;
                console.log(`   COLONNA RESA VISIBILE: ${filterValue} (filtro attivo)`);
            }
        });
        
        console.log(`   SINCRONIZZAZIONE COLONNE: ${activeFilters.length} filtri attivi, colonne aggiornate`);
        
        // 3. Effettua una ricerca nuova con esattamente il limite specificato
        if (RESET_DATA.query) {
            console.log(`   CARICO ESATTAMENTE ${RESET_DATA.limit} RECORD PER: "${RESET_DATA.query}"`);
            
            // Reset dello stato
            loadedData = [];
            currentOffset = 0;
            loadStack = [];
            
            // Chiamata diretta con i parametri di reset
            // Se nessun filtro è attivo, usa tutti i campi per la ricerca
            const filters = (!RESET_DATA.filters || RESET_DATA.filters.length === 0) 
                ? filterCheckboxes.map(cb => cb.value)  // Tutti i campi disponibili
                : RESET_DATA.filters;  // Filtri specifici
            
            console.log(`   FILTRI USATI PER LA RICERCA:`, filters);
            
            fetchProducts(RESET_DATA.query, filters, 0, RESET_DATA.limit)
                .then(data => {
                    loadedData = sortData(data);
                    renderTable(loadedData);
                    attachSortListeners();
                    updateLoadButtons(true);
                    
                    // 🔥 SINCRONIZZA filtri e colonne dopo il reset
                    syncFilterCheckboxesWithColumns();
                    updateFilterToggleText();
                    
                    console.log(`✅ RESET AUTOMATICO COMPLETATO: ${loadedData.length} record caricati`);
                    console.log(`   Filtri attivi: ${filterCheckboxes.filter(cb => cb.checked).map(cb => cb.value)}`);
                    console.log(`   Colonne visibili: ${[...document.querySelectorAll('.column-toggle:checked')].map(cb => cb.value)}`);
                    
                    // Rimuovi i parametri dall'URL per evitare loop
                    const url = new URL(window.location);
                    url.searchParams.delete('reset');
                    url.searchParams.delete('q');
                    url.searchParams.delete('limit');
                    url.searchParams.delete('filters');
                    
                    window.history.replaceState({}, '', url.pathname);
                })
                .catch(error => {
                    console.error('💥 ERRORE RESET AUTOMATICO:', error);
                });
        }
        
    } catch (error) {
        console.error('💥 ERRORE NELLA GESTIONE RESET AUTOMATICO:', error);
    }
}

// Crea il contenitore per le anteprime hover se non esiste
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.querySelector('.nautical-table tbody');

    // Crea e inserisci dinamicamente il div se non esiste già
    let previewDiv = document.getElementById('imageHoverPreview');
    if (!previewDiv) {
    previewDiv = document.createElement('div');
    previewDiv.id = 'imageHoverPreview';
    previewDiv.style.cssText = `
        position: fixed;
        display: none;
        z-index: 10000;
        background: white;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        padding: 8px;
        max-width: 220px;
        max-height: 250px;
        overflow: hidden;
    `;
    previewDiv.className = 'hover-preview';
    document.body.appendChild(previewDiv);
    }
    
    // Timer per l'anteprima
    let hoverTimer = null;
    let lastMouseX = 0;
    let lastMouseY = 0;

    // Traccia la posizione del mouse sulla tabella
    tableBody.addEventListener('mousemove', function(e) {
    lastMouseX = e.clientX;
    lastMouseY = e.clientY;
    });

    tableBody.addEventListener('mouseover', function (e) {
    clearTimeout(hoverTimer);
    
    // Salva la posizione del mouse
    lastMouseX = e.clientX;
    lastMouseY = e.clientY;

    const cell = e.target.closest('.allegato-cella');
    if (!cell || !cell.dataset.img) return;

    const fileUrl = cell.dataset.img;
    const estensione = fileUrl.split('.').pop().toLowerCase();

    hoverTimer = setTimeout(() => {
        let contenuto = '';

        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(estensione)) {
        contenuto = `<img src="${escapeHtml(fileUrl)}" alt="Anteprima immagine" loading="lazy" style="max-width:200px; max-height:200px; display: block;">`;
        } else if (estensione === 'pdf') {
        contenuto = `<embed src="${escapeHtml(fileUrl)}" type="application/pdf" width="200" height="250">`;
        } else {
        const fileName = fileUrl.split('/').pop();
        contenuto = `<div style="padding:6px 10px; font-size:0.9em;">
            <strong>File:</strong> ${escapeHtml(fileName)}<br>
            <span style="color:#888;">(anteprima non disponibile)</span>
        </div>`;
        }

        previewDiv.innerHTML = contenuto;
        previewDiv.style.display = 'block';
        
        // Posiziona l'anteprima vicino alla cella
        const rect = cell.getBoundingClientRect();
        
        // Prova prima con la posizione della cella
        let top = rect.top - 10;
        let left = rect.right + 10;
        
        // Se la cella è fuori schermo, usa la posizione del mouse
        if (rect.right < 0 || rect.left > window.innerWidth || rect.bottom < 0 || rect.top > window.innerHeight) {
        top = lastMouseY - 10;
        left = lastMouseX + 10;
        }
        
        // Controlla se l'anteprima esce dal viewport
        if (left + 220 > window.innerWidth) {
        left = (rect.left > 0 ? rect.left : lastMouseX) - 230; // Mostra a sinistra
        }
        
        if (top + 200 > window.innerHeight) {
        top = (rect.bottom > 0 ? rect.bottom : lastMouseY) - 200; // Mostra sopra
        }
        
        // Assicurati che l'anteprima non vada fuori schermo
        top = Math.max(10, Math.min(top, window.innerHeight - 210));
        left = Math.max(10, Math.min(left, window.innerWidth - 230));
        
        previewDiv.style.top = top + 'px';
        previewDiv.style.left = left + 'px';
        
        console.log('Anteprima mostrata:', fileUrl);
        console.log('Posizione cella:', rect);
        console.log('Posizione mouse:', { x: lastMouseX, y: lastMouseY });
        console.log('Posizione anteprima:', { top, left });
    }, 300); // APP_CONFIG.hoverDelayMs || 300;
    });

    tableBody.addEventListener('mouseout', function (e) {
    const cell = e.target.closest('.allegato-cella');
    if (!cell) return;

    const related = e.relatedTarget;
    const isStillInside = related && cell.contains(related);
    const isOverPreview = related && previewDiv.contains(related);

    if (!isStillInside && !isOverPreview) {
        clearTimeout(hoverTimer);
        hoverTimer = null;
        previewDiv.style.display = 'none';
        previewDiv.innerHTML = '';
    }
    });

    // Nascondi anteprima quando il mouse lascia la tabella
    tableBody.addEventListener('mouseleave', function (e) {
    const related = e.relatedTarget;
    const isOverPreview = related && previewDiv.contains(related);
    
    if (!isOverPreview) {
        previewDiv.style.display = 'none';
        previewDiv.innerHTML = '';
    }
    });

    // Nascondi l'anteprima quando il mouse lascia l'anteprima
    previewDiv.addEventListener('mouseleave', function() {
    previewDiv.style.display = 'none';
    previewDiv.innerHTML = '';
    });
    
    // Fallback: nascondi anteprima se il mouse si muove troppo lontano
    document.addEventListener('mousemove', function(e) {
    if (previewDiv.style.display === 'block') {
        const rect = previewDiv.getBoundingClientRect();
        const mouseX = e.clientX;
        const mouseY = e.clientY;
        
        // Se il mouse è troppo lontano dall'anteprima, nascondila
        const distance = Math.sqrt(
            Math.pow(mouseX - (rect.left + rect.width/2), 2) + 
            Math.pow(mouseY - (rect.top + rect.height/2), 2)
        );
        
        if (distance > 300) { // 300px di distanza
            previewDiv.style.display = 'none';
            previewDiv.innerHTML = '';
            clearTimeout(hoverTimer);
            hoverTimer = null;
        }
    }
    });

    // Nascondi anteprima se clicchi fuori
    document.addEventListener('click', function(e) {
    if (previewDiv.style.display === 'block' && 
        !previewDiv.contains(e.target) && 
        !e.target.closest('.allegato-cella')) {
        previewDiv.style.display = 'none';
        previewDiv.innerHTML = '';
        clearTimeout(hoverTimer);
        hoverTimer = null;
    }
    });

});

// Appena la pagina è pronta, aggiorna la visibilità delle colonne
document.addEventListener('DOMContentLoaded', function() {

    const scrollDot = document.getElementById('scrollDot');
    const scrollTopBtn = document.getElementById('scrollTopBtn');
    const scrollBottomBtn = document.getElementById('scrollBottomBtn');

   // Mostra/nasconde entrambi i pulsanti al click sul pallino
    scrollDot.addEventListener('click', function() {
        const show = scrollTopBtn.style.display === 'none' && scrollBottomBtn.style.display === 'none';
        scrollTopBtn.style.display = show ? 'block' : 'none';
        scrollBottomBtn.style.display = show ? 'block' : 'none';
    });

    // Torna in cima alla pagina
    scrollTopBtn.addEventListener('click', function() {
        //window.scrollTo({ top: 0, behavior: 'smooth' }); behavior: 'smooth' per scroll fluido ma lento
        window.scrollTo(0, 0); // scroll immediato
    });

    // Vai in fondo alla pagina
    scrollBottomBtn.addEventListener('click', function() {
        window.scrollTo(0, document.body.scrollHeight);
    });

    // Chiudi i pulsanti se clicchi fuori dal pallino o dai pulsanti
    document.addEventListener('click', function(e) {
        // Se il click NON è sul pallino né sui pulsanti, nascondi i pulsanti
        if (
            !scrollDot.contains(e.target) &&
            !scrollTopBtn.contains(e.target) &&
            !scrollBottomBtn.contains(e.target)
        ) {
            scrollTopBtn.style.display = 'none';
            scrollBottomBtn.style.display = 'none';
        }
    });
});

function forceCompleteReset() {
    console.log('🔥🔥🔥 FORCE COMPLETE RESET - MANTIENI FILTRI E COLONNE ATTIVE');
    const currentQuery = searchInput.value.trim();

    // Prendi i filtri attivi (se ce ne sono)
    const currentFilters = filterCheckboxes.filter(cb => cb.checked).map(cb => cb.value);

    const params = new URLSearchParams();
    if (currentQuery !== '') params.set('q', currentQuery);
    params.set('limit', '50');
    params.set('reset', '1');
    
    // OPZIONE 2: Mantieni i filtri attivi e le colonne corrispondenti
    if (currentFilters.length > 0) {
        params.set('filters', currentFilters.join(','));
        console.log(`   FILTRI MANTENUTI: [${currentFilters.join(', ')}] + colonne corrispondenti`);
    } else {
        console.log('   NESSUN FILTRO ATTIVO: reset completo');
    }

    window.location.href = `${window.location.pathname}?${params.toString()}`;
}

// GESTIONE TEMA CLAIRE/OBSCURE
const btn = document.getElementById('theme-toggle');
const rootEl = document.body;

// Applica tema salvato
if (localStorage.getItem('theme') === 'dark') {
rootEl.classList.add('dark-mode');
btn.textContent = '☀️ Light Mode';
}

// Switcha tema al click
btn.addEventListener('click', () => {
rootEl.classList.toggle('dark-mode');
const isDark = rootEl.classList.contains('dark-mode');

localStorage.setItem('theme', isDark ? 'dark' : 'light');
btn.textContent = isDark ? '☀️ Light Mode' : '🌙 Dark Mode';
});


// Funzione per aggiornare il contatore del carrello nel menu
function updateCartBadge() {
    fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            const cartLink = document.querySelector('a[href="carrello.php"]');
            let badge = cartLink.querySelector('.cart-badge');
            
            if (data.count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'cart-badge';
                    cartLink.appendChild(badge);
                }
                badge.textContent = data.count;
            } else {
                if (badge) {
                    badge.remove();
                }
            }
        })
        .catch(error => console.error('Errore aggiornamento badge:', error));
}

// Funzione per aggiungere prodotto al carrello (solo per user.php)
function aggiungiAlCarrello(codiceProdotto) {
    if (!window.location.pathname.includes('user.php')) {
        console.error('Carrello disponibile solo nella pagina utenti');
        return;
    }
    
    // Trova l'ID del prodotto dalla tabella
    const rows = document.querySelectorAll('tbody tr');
    let prodottoId = null;
    
    for (let row of rows) {
        if (row.dataset.id === codiceProdotto) {
            // Cerca l'ID nel data attributes o nell'HTML della riga
            // Potremmo dover modificare come viene generata la tabella per includere l'ID
            const cells = row.querySelectorAll('td');
            if (cells.length > 0) {
                // Per ora usiamo il codice prodotto come ID
                // NOTA: Potrebbe essere necessario modificare questa logica in base alla struttura del database
                prodottoId = codiceProdotto;
                break;
            }
        }
    }
    
    if (!prodottoId) {
        alert('Errore: Prodotto non trovato');
        return;
    }
    
    // Mostra indicatore di caricamento
    showNotification('Aggiungendo al carrello...', 'info');
    
    // Invia richiesta AJAX
    fetch('aggiungi_al_carrello.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `prodotto_id=${encodeURIComponent(prodottoId)}&quantita=1`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
        } else {
            showNotification('Errore: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        showNotification('Errore di connessione', 'error');
    });

    // Aggiorna il contatore del carrello nel menu
    updateCartBadge();
}

// Funzione per mostrare notifiche toast
function showNotification(message, type = 'info') {
    // Rimuovi notifiche esistenti
    document.querySelectorAll('.toast-notification').forEach(n => n.remove());
    
    const notification = document.createElement('div');
    notification.className = `toast-notification toast-${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#d4edda' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
        color: ${type === 'success' ? '#155724' : type === 'error' ? '#721c24' : '#0c5460'};
        border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'error' ? '#f5c6cb' : '#bee5eb'};
        border-radius: 8px;
        padding: 12px 20px;
        z-index: 10000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideInRight 0.3s ease-out;
        max-width: 300px;
    `;
    notification.innerHTML = `
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-rimozione dopo 3 secondi
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Aggiungi CSS per le animazioni toast (solo una volta)
if (!document.querySelector('#toast-styles')) {
    const style = document.createElement('style');
    style.id = 'toast-styles';
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
}

// Funzione per aggiornare il badge del carrello
function updateCartBadge() {
    fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            const cartLink = document.querySelector('a[href="carrello.php"]');
            let badge = cartLink.querySelector('.cart-badge');
            
            if (data.count > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'cart-badge';
                    cartLink.appendChild(badge);
                }
                badge.textContent = data.count;
            } else {
                if (badge) {
                    badge.remove();
                }
            }
        })
        .catch(error => console.error('Errore aggiornamento badge:', error));
}
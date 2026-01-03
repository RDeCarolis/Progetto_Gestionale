<?php
include_once 'connessione.php';
header('Content-Type: application/json');

// Ottimizzazioni per grandi dataset
ini_set('memory_limit', '512M'); // Aumenta memoria per dataset grandi
ini_set('max_execution_time', 60); // Tempo massimo 60 secondi

$q       = trim($_GET['query'] ?? '');
$filters = $_GET['filters'] ?? [];
$limit  = isset($_GET['limit'])  ? max(1, intval($_GET['limit']))  : 5;
$offset = isset($_GET['offset']) ? max(0, intval($_GET['offset'])) : 0;
$sortField = $_GET['sortField'] ?? 'codice_prodotto';
$sortOrder = strtolower($_GET['sortOrder'] ?? 'asc');

$exactOrder = isset($_GET['exactOrder']) && $_GET['exactOrder'] == '1';

// campi ammessi + alias
$allowedSortFields = [
  'codice_prodotto'  => 'prodotti.codice_prodotto',
  'nome_prodotto'    => 'prodotti.nome_prodotto',
  'codice_materiale' => 'materiali.codice_materiale',
  'nome_materiale'   => 'materiali.nome_materiale',
  'nome_marca'       => 'marche.nome_marca',
  'ragione_sociale'  => 'fornitori.ragione_sociale',
  'stato'           => 'prodotti.stato'
];

$allowed = $allowedSortFields;
$sortFieldSql = $allowedSortFields[$sortField] ?? 'prodotti.codice_prodotto';
$sortOrderSql = $sortOrder === 'desc' ? 'DESC' : 'ASC';

// assicuro array
if (!is_array($filters)) {
  $filters = [$filters];
}
// filtro solo i campi ammessi
$fields = array_intersect_key($allowed, array_flip($filters));
// se vuoto, fallback a tutti
if (empty($fields)) {
  $fields = $allowed;
}

// costruisco WHERE dinamico
$whereParts = array_map(fn($expr)=> "$expr LIKE ?", $fields);
$whereSql   = implode(' OR ', $whereParts);

$sql = "
  SELECT
    prodotti.codice_prodotto,
    prodotti.nome_prodotto,
    materiali.codice_materiale,
    materiali.nome_materiale,
    marche.nome_marca,
    fornitori.ragione_sociale,
    prodotti.stato,
    prodotti.allegato1,
    prodotti.allegato2,
    prodotti.allegato3,
    prodotti.allegato4,
    prodotti.allegato5,
    prodotti.allegato6
  FROM prodotti
  LEFT JOIN materiali
    ON prodotti.materiale_id = materiali.id_materiale
  LEFT JOIN marche
    ON prodotti.marca_id = marche.id_marca
  LEFT JOIN fornitori
    ON prodotti.fornitore_id = fornitori.id_fornitore
  WHERE $whereSql
  ORDER BY $sortFieldSql $sortOrderSql
  LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

// preparo i parametri "%q%" per ciascun campo
$exactOrder = isset($_GET['exactOrder']) && $_GET['exactOrder'] == '1';
$param    = $exactOrder ? "{$q}%" : "%{$q}%";
$types    = str_repeat('s', count($fields)) . 'ii';
$params   = array_fill(0, count($fields), $param);
$params[] = $limit;
$params[] = $offset;

$stmt->bind_param($types, ...$params);
$stmt->execute();

$result = $stmt->get_result();
$data   = [];

// Ottimizzazione: usa fetch_all per dataset grandi
if ($limit > 1000) {
  // Per dataset molto grandi, usa fetch_all che è più veloce
  $rows = $result->fetch_all(MYSQLI_ASSOC);
  foreach ($rows as $row) {
    $data[] = array_map(fn($v)=> $v ?? '', $row);
  }
} else {
  // Per dataset piccoli, usa il metodo tradizionale
  while ($row = $result->fetch_assoc()) {
    $data[] = array_map(fn($v)=> $v ?? '', $row);
  }
}

echo json_encode($data);
// fine, senza tag di chiusura PHP
<?php
session_start();
if (!isset($_SESSION['ruolo'])) {
    header('Location: login.php');
    exit();
}

include_once 'connessione.php';

$codice = $_GET['id'] ?? '';
if ($codice === '') {
    die('ID prodotto non specificato');
}

$sql = "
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
		LEFT JOIN materiali ON prodotti.materiale_id = materiali.id_materiale
		LEFT JOIN marche ON prodotti.marca_id = marche.id_marca
		LEFT JOIN fornitori ON prodotti.fornitore_id = fornitori.id_fornitore
		LEFT JOIN dettagli ON prodotti.dettagli_id = dettagli.id_dettaglio
	WHERE prodotti.codice_prodotto = ?
	LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $codice);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dettagli</title>
  <link rel="stylesheet" href="style_dettagli.css">
  <style>
    
  </style>
</head>
<body>
  <header>
    <h1>DETTAGLI</h1>

  <div class="container">
    <?php if ($row = $res->fetch_assoc()): ?>
      <h2><!--codice prodotto--><?= !empty($row['codice_prodotto']) ? htmlspecialchars($row['codice_prodotto']) : '' ?></h2>
  </header>
      <table class="nautical-table">
        <tbody>
          <tr><th>Nome</th><td><?= htmlspecialchars($row['nome_prodotto'] ?? '') ?></td></tr>
          <tr><th>Codice Materiale</th><td><?= htmlspecialchars($row['codice_materiale'] ?? '') ?></td></tr>
          <tr><th>Materiale</th><td><?= htmlspecialchars($row['nome_materiale'] ?? '') ?></td></tr>
          <tr><th>Marca</th><td><?= htmlspecialchars($row['nome_marca'] ?? '') ?></td></tr>
          <tr><th>Nome Fornitore</th><td><?= htmlspecialchars($row['codice_fornitore'] ?? '') ?></td></tr>
          <tr><th>Ragione Sociale</th><td><?= htmlspecialchars($row['ragione_sociale'] ?? '') ?></td></tr>
          <tr><th>Stato Prodotto</th><td><?= htmlspecialchars($row['stato'] ?? '') ?></td></tr>
          <tr><th>Descrizione</th><td><?= nl2br(htmlspecialchars($row['descrizione'] ?? '')) ?></td></tr>
          <tr><th>Specifiche</th><td><?= nl2br(htmlspecialchars($row['specifiche'] ?? '')) ?></td></tr>
        </tbody>
      </table>

      <h3 style="margin-top: 30px;">Allegati</h3>
      <div class="galleria-allegati">
        <?php
        for ($i = 1; $i <= 3; $i++) {
          $path = $row["allegato$i"];
          if ($path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $basename = basename($path);
            $safePath = htmlspecialchars($path);
            $safeName = htmlspecialchars($basename);

            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
              echo "<div class='thumb-wrapper' data-img='$safePath'>
                <img src='$safePath' class='thumb-img' alt='Anteprima immagine'>
              </div>";
            } elseif ($ext === 'pdf') {
              echo "<div class='thumb-wrapper' data-img='$safePath'>
                <embed src='$safePath#toolbar=0&navpanes=0&scrollbar=0' type='application/pdf' class='thumb-img'>
              </div>";
            } else {
              echo "<div class='thumb-wrapper'>
                <div class='generic-icon'>📎</div>
                <div class='caption'><a href='$safePath' target='_blank'>$safeName</a></div>
              </div>";
            }
          }
        }
        ?>
      </div>
	  
	  <div class="galleria-allegati">
        <?php
        for ($i = 4; $i <= 6; $i++) {
          $path = $row["allegato$i"];
          if ($path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $basename = basename($path);
            $safePath = htmlspecialchars($path);
            $safeName = htmlspecialchars($basename);

            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
              echo "<div class='thumb-wrapper' data-img='$safePath'>
                <img src='$safePath' class='thumb-img' alt='Anteprima immagine'>
              </div>";
            } elseif ($ext === 'pdf') {
              echo "<div class='thumb-wrapper' data-img='$safePath'>
                <embed src='$safePath#toolbar=0&navpanes=0&scrollbar=0' type='application/pdf' class='thumb-img'>
              </div>";
            } else {
              echo "<div class='thumb-wrapper'>
                <div class='generic-icon'>📎</div>
                <div class='caption'><a href='$safePath' target='_blank'>$safeName</a></div>
              </div>";
            }
          }
        }
        ?>
      </div>
	  
      <div id="allegatoPreview" class="allegato-preview"></div>

    <?php else: ?>
      <p class="error">Prodotto non trovato.</p>
    <?php endif; ?>
  </div>

	<script>
		document.addEventListener('DOMContentLoaded', () => {

			const overlay = document.getElementById('modalOverlay');
			const modalContent = document.getElementById('modalContent');
			const closeBtn = document.querySelector('.modal-close');
			const bg = document.querySelector('.modal-background');


			document.querySelectorAll('.thumb-wrapper[data-img]').forEach(wrapper => {
			  wrapper.addEventListener('click', () => {
				const src = wrapper.dataset.img;
				const ext = src.split('.').pop().toLowerCase();
				let html = '';

				if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) {
				  html = `
					<img src="${src}" alt="Anteprima">
					<p style="text-align:center; margin-top:10px;">
					  <a href="${src}" target="_blank" class="open-btn">Apri immagine in una nuova scheda</a>
					</p>
				  `;
				} else if (ext === 'pdf') {
				  html = `
					<embed src="${src}" type="application/pdf" style="width:100%; height:80vh; border-radius:4px;">
					<p style="text-align:center; margin-top:10px;">
					  <a href="${src}" target="_blank" class="open-btn">Apri PDF in una nuova scheda</a>
					</p>
				  `;
				}

				if (html) {
				  modalContent.innerHTML = html;
				  overlay.style.display = 'flex';
				}
			  });
			});

			closeBtn.addEventListener('click', () => {
			  overlay.style.display = 'none';
			  modalContent.innerHTML = '';
			});

			document.querySelector('.modal-background').addEventListener('click', () => {
			  overlay.style.display = 'none';
			  modalContent.innerHTML = '';
			});

      // AGGIUNGI QUESTO BLOCCO:
      overlay.addEventListener('click', function(e) {
        // Se clicchi fuori dalla modal-box (cioè sull'overlay), chiudi la modale
        if (e.target === overlay) {
          overlay.style.display = 'none';
          modalContent.innerHTML = '';
        }
      });

			document.addEventListener('keydown', (e) => {
			  if (e.key === 'Escape') {
				overlay.style.display = 'none';
				modalContent.innerHTML = '';
			  }
			});
		});

	</script>
	
	<div id="modalOverlay" style="display:none;">
	  <div class="modal-background"></div>
	  <div class="modal-box">
		<span class="modal-close" title="Chiudi">&times;</span>
		<div id="modalContent"></div>
	  </div>
	</div>

  <footer>
    <!-- footer opzionale -->
  </footer>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
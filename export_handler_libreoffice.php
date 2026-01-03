<?php
session_start();
if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include_once 'connessione.php';
require_once 'export_libreoffice.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $encoding = $_POST['encoding'] ?? 'UTF-8';
    
    if ($action === 'export_database') {
        try {
            // Usa la funzione specializzata per LibreOffice
            $result = exportDatabaseToExcelLibreOffice($conn, $encoding);
            
            if ($result['success']) {
                // Avvia il download
                $filePath = $result['path'];
                
                if (file_exists($filePath)) {
                    // Headers per il download ottimizzati per l'encoding specifico
                    while (ob_get_level()) {
                        ob_end_clean();
                    }
                    
                    $fileName = basename($filePath);
                    $fileSize = filesize($filePath);
                    
                    // Headers diversi in base all'encoding
                    switch ($encoding) {
                        case 'ISO-8859-1':
                            header('Content-Type: text/csv; charset=iso-8859-1');
                            break;
                        case 'Windows-1252':
                            header('Content-Type: text/csv; charset=windows-1252');
                            break;
                        case 'UTF-8':
                        case 'UTF-8-BOM':
                        case 'UTF-8-SEMICOLON':
                        default:
                            header('Content-Type: text/csv; charset=utf-8');
                            break;
                    }
                    
                    header('Content-Disposition: attachment; filename="' . $fileName . '"');
                    header('Content-Length: ' . $fileSize);
                    header('Content-Transfer-Encoding: binary');
                    header('Cache-Control: no-cache, must-revalidate');
                    header('Pragma: no-cache');
                    header('Expires: 0');
                    
                    // Invia il file
                    readfile($filePath);
                    exit();
                } else {
                    throw new Exception('File generato non trovato.');
                }
            } else {
                throw new Exception($result['message']);
            }
            
        } catch (Exception $e) {
            // Errore durante l'export
            echo "<!DOCTYPE html>\n<html>\n<head>\n<meta charset='UTF-8'>\n<title>Errore Export</title>\n</head>\n<body>\n";
            echo "<h1>❌ Errore durante l'Export</h1>\n";
            echo "<p><strong>Messaggio:</strong> " . htmlspecialchars($e->getMessage()) . "</p>\n";
            echo "<p><a href='export_libreoffice_page.html'>← Torna alla pagina Export</a></p>\n";
            echo "</body>\n</html>";
        }
    }
} else {
    // Redirect se non è una richiesta POST
    header("Location: export_libreoffice_page.html");
    exit();
}
?>

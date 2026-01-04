<?php
// Visualizza gli ultimi log di errore PHP
echo "<h2>Ultimi Log di Errore PHP</h2>";

$log_file = ini_get('error_log');
echo "<p>File di log: $log_file</p>";

if (file_exists($log_file)) {
    $logs = file($log_file);
    $recent_logs = array_slice($logs, -50); // Ultimi 50 righe
    
    echo "<pre style='background: #f0f0f0; padding: 10px; max-height: 400px; overflow-y: scroll;'>";
    foreach ($recent_logs as $line) {
        if (strpos($line, 'DEBUG Registrazione') !== false) {
            echo "<strong style='color: blue;'>$line</strong>";
        } else {
            echo htmlspecialchars($line);
        }
    }
    echo "</pre>";
} else {
    echo "<p>File di log non trovato: $log_file</p>";
    echo "<p>Log alternativi possibili:</p>";
    $possible_logs = [
        'C:\wamp64\logs\php_error.log',
        'C:\wamp64\logs\apache_error.log',
        'C:\xampp\php\logs\php_error_log',
        '/var/log/apache2/error.log'
    ];
    
    foreach ($possible_logs as $log) {
        if (file_exists($log)) {
            echo "<p>✅ Trovato: <a href='?log=" . urlencode($log) . "'>$log</a></p>";
        } else {
            echo "<p>❌ Non trovato: $log</p>";
        }
    }
}

// Se specificato un log alternativo
if (isset($_GET['log']) && file_exists($_GET['log'])) {
    $alt_log = $_GET['log'];
    echo "<h3>Log: $alt_log</h3>";
    $logs = file($alt_log);
    $recent_logs = array_slice($logs, -30);
    
    echo "<pre style='background: #f0f0f0; padding: 10px; max-height: 400px; overflow-y: scroll;'>";
    foreach ($recent_logs as $line) {
        if (strpos($line, 'DEBUG') !== false) {
            echo "<strong style='color: blue;'>$line</strong>";
        } else {
            echo htmlspecialchars($line);
        }
    }
    echo "</pre>";
}
?>

<p><a href="registrazione.php">Vai alla Registrazione</a> | <a href="test_form_post.php">Test Form POST</a></p>
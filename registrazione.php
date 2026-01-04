<?php
session_start();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // DEBUG: Vediamo cosa arriva dal form
    error_log("DEBUG Registrazione - POST data: " . print_r($_POST, true));
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // DEBUG: Vediamo le variabili elaborate
    error_log("DEBUG Registrazione - Username: '$username', Password length: " . strlen($password));

    if (empty($username) || empty($password) || empty($confirm_password)) {
        $error = 'Tutti i campi sono obbligatori.';
    } elseif ($password !== $confirm_password) {
        $error = 'Le password non coincidono.';
    } elseif (strlen($password) < 6) {
        $error = 'La password deve essere di almeno 6 caratteri.';
    } else {
        include_once 'connessione.php';
        
        // Verifica se l'username esiste già
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username già esistente. Scegli un username diverso.';
        } else {
            // Crea nuovo utente con ruolo "utente"
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = 'utente';
            
            // DEBUG: Vediamo i valori prima dell'inserimento
            error_log("DEBUG Registrazione - Prima di INSERT: Username='$username', Role='$role', Hash=" . substr($hashedPassword, 0, 20) . "...");
            
            $stmt_insert = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("sss", $username, $hashedPassword, $role);
            
            if ($stmt_insert->execute()) {
                // DEBUG: Verifica cosa è stato effettivamente inserito
                $inserted_id = $conn->insert_id;
                $verify_stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
                $verify_stmt->bind_param("i", $inserted_id);
                $verify_stmt->execute();
                $verify_result = $verify_stmt->get_result()->fetch_assoc();
                error_log("DEBUG Registrazione - Inserito nel DB: " . print_r($verify_result, true));
                $verify_stmt->close();
                
                $message = 'Registrazione completata con successo! Ora puoi effettuare il login.';
            } else {
                error_log("DEBUG Registrazione - Errore SQL: " . $conn->error);
                $error = 'Errore durante la registrazione. Riprova più tardi.';
            }
            $stmt_insert->close();
        }
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione Utente</title>
    
    <!-- Font da Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome per le icone -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <link rel="stylesheet" href="style.css">
    
    <style>
        .register-container {
            max-width: 400px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .register-header i {
            font-size: 3em;
            color: #007bff;
            margin-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1em;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0,123,255,0.3);
        }
        
        .btn-register {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1em;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-register:hover {
            background: #218838;
        }
        
        .message {
            padding: 10px;
            margin: 15px 0;
            border-radius: 5px;
            text-align: center;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .login-link a {
            color: #007bff;
            text-decoration: none;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .password-requirements {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <i class="fas fa-user-plus"></i>
            <h2>Registrazione Nuovo Utente</h2>
            <p>Crea il tuo account per accedere al catalogo prodotti</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username">
                    <i class="fas fa-user"></i> Username
                </label>
                <input type="text" id="username" name="username" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                       required maxlength="50">
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password
                </label>
                <input type="password" id="password" name="password" required>
                <div class="password-requirements">
                    Minimo 6 caratteri
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">
                    <i class="fas fa-lock"></i> Conferma Password
                </label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> Registrati
            </button>
        </form>
        
        <div class="login-link">
            <p>Hai già un account? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Effettua il login</a></p>
        </div>
    </div>
    
    <footer style="text-align: center; margin-top: 50px; color: #666;">
        <p>&copy; <?php echo date("Y"); ?> La Mia Azienda. Tutti i diritti riservati.</p>
    </footer>
    
    <script>
        // Validazione in tempo reale delle password
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword && confirmPassword !== '') {
                this.setCustomValidity('Le password non coincidono');
            } else {
                this.setCustomValidity('');
            }
        });
        
        document.getElementById('password').addEventListener('input', function() {
            const confirmPassword = document.getElementById('confirm_password');
            confirmPassword.dispatchEvent(new Event('input'));
        });
    </script>
</body>
</html>
<?php
session_start();
require_once('../config/database.php');

// Check if user is already logged in
if (isset($_SESSION['admin_user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            // Record login attempt
            $stmt = $pdo->prepare("INSERT INTO Login_Attempts (username, ip_address) VALUES (?, ?)");
            $stmt->execute([$username, $_SERVER['REMOTE_ADDR']]);

            // Check for too many failed attempts
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Login_Attempts WHERE username = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stmt->execute([$username]);
            $attempts = $stmt->fetchColumn();

            if ($attempts > 5) {
                $error = 'Too many failed attempts. Please try again later.';
            } else {
                // Verify user credentials
                $stmt = $pdo->prepare("SELECT * FROM Users WHERE username = ? AND status = 'active' AND (role = 'admin' OR role = 'staff')");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Login successful
                    $_SESSION['admin_user_id'] = $user['user_id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_role'] = $user['role'];

                    // Update last login
                    $stmt = $pdo->prepare("UPDATE Users SET last_login = CURRENT_TIMESTAMP WHERE user_id = ?");
                    $stmt->execute([$user['user_id']]);

                    // Create session record
                    $token = bin2hex(random_bytes(32));
                    $stmt = $pdo->prepare("INSERT INTO Sessions (user_id, token, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                    $stmt->execute([
                        $user['user_id'],
                        $token,
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT']
                    ]);

                    $_SESSION['admin_session_token'] = $token;

                    header('Location: dashboard.php');
                    exit();
                } else {
                    $error = 'Invalid username or password';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - WebSaler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .login-container {
            max-width: 400px;
            margin: 100px auto;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .card-header {
            background: #2c3e50;
            color: white;
            text-align: center;
            border-radius: 10px 10px 0 0 !important;
            padding: 20px;
        }
        .btn-primary {
            background: #2c3e50;
            border-color: #2c3e50;
        }
        .btn-primary:hover {
            background: #34495e;
            border-color: #34495e;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">WebSaler Admin Login</h4>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                                   required autofocus>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Login</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
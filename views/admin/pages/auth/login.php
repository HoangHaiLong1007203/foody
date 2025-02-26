<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
} catch(Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Fix redirect path
if (isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/pages/dashboard/index.php');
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
            // Check login attempts
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM Login_Attempts WHERE username = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stmt->execute([$username]);
            $attempts = $stmt->fetchColumn();

            if ($attempts > 5) {
                $error = 'Too many failed attempts. Please try again later.';
            } else {
                // Verify credentials
                $stmt = $pdo->prepare("SELECT * FROM Users WHERE username = ? AND status = 'active' AND (role = 'admin' OR role = 'staff')");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Login successful
                    $_SESSION['admin_user_id'] = $user['user_id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_role'] = $user['role'];

                    // Create session token
                    $token = bin2hex(random_bytes(32));
                    $stmt = $pdo->prepare("INSERT INTO Sessions (user_id, token, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                    $stmt->execute([
                        $user['user_id'],
                        $token,
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT']
                    ]);

                    $_SESSION['admin_session_token'] = $token;

                    header('Location: /views/admin/pages/dashboard/index.php');
                    exit();
                } else {
                    // Record failed attempt
                    $stmt = $pdo->prepare("INSERT INTO Login_Attempts (username, ip_address) VALUES (?, ?)");
                    $stmt->execute([$username, $_SERVER['REMOTE_ADDR']]);
                    $error = 'Invalid username or password';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error occurred. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="light-style customizer-hide">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - WebSaler Admin</title>

    <!-- Fix asset paths -->
    <link rel="icon" type="image/x-icon" href="/assets/admin/img/favicon/favicon.ico" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="/assets/admin/vendor/fonts/boxicons.css" />
    <link rel="stylesheet" href="/assets/admin/vendor/css/core.css" />
    <link rel="stylesheet" href="/assets/admin/vendor/css/theme-default.css" />
    <link rel="stylesheet" href="/assets/admin/css/demo.css" />
    <link rel="stylesheet" href="/assets/admin/vendor/css/pages/page-auth.css" />
</head>

<body>
    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-2">Welcome to WebSaler! 👋</h4>
                        <p class="mb-4">Please sign-in to your account</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <form class="mb-3" action="" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" name="username" placeholder="Enter your username" autofocus />
                            </div>
                            <div class="mb-3 form-password-toggle">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" placeholder="Enter your password" />
                            </div>
                            <button class="btn btn-primary d-grid w-100" type="submit">Sign in</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/admin/vendor/libs/jquery/jquery.js"></script>
    <script src="/assets/admin/vendor/js/bootstrap.js"></script>
    <script src="/assets/admin/vendor/js/menu.js"></script>
    <script src="/assets/admin/js/main.js"></script>
</body>
</html>
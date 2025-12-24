<?php
/**
 * Customer Login Page
 */

// Load config (but don't require login)
require_once __DIR__ . '/includes/config.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'لطفاً نام کاربری و رمز عبور را وارد کنید';
        } else {
            // Find user
            $stmt = $pdo->prepare("
                SELECT * FROM users 
                WHERE (username = ? OR mobile = ? OR email = ?)
                AND is_active = 1
                AND user_role = 'customer'
            ");
            $stmt->execute([$username, $username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['customer_type'] = $user['customer_type'];
                $_SESSION['user_role'] = $user['user_role'];
                
                // Update last login - field doesn't exist, skip
                // $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                // $stmt->execute([$user['id']]);
                
                header('Location: ' . SITE_URL . '/index.php');
                exit;
            } else {
                $error = 'نام کاربری یا رمز عبور اشتباه است';
            }
        }
    } catch (PDOException $e) {
        $error = 'خطا در اتصال به دیتابیس';
    }
}

// Get site settings
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('site_title', 'login_welcome', 'login_video')");
    $settings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    $settings = [];
}

$siteTitle = $settings['site_title'] ?? 'سیستم سفارشات';
$welcomeText = $settings['login_welcome'] ?? 'به پنل مشتریان خوش آمدید';
$videoUrl = $settings['login_video'] ?? '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود | <?= htmlspecialchars($siteTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css');
        
        body {
            font-family: 'Vazirmatn', 'Tahoma', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 50%, #3b82f6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            display: flex;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            max-width: 1000px;
            width: 90%;
        }
        
        .login-form {
            flex: 1;
            padding: 50px;
        }
        
        .login-banner {
            flex: 1;
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 50px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .login-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        
        .login-banner i {
            font-size: 5rem;
            margin-bottom: 20px;
            opacity: 0.9;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .input-group-text {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            background: #f8fafc;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .logo i {
            font-size: 2.5rem;
            color: white;
        }
        
        @media (max-width: 768px) {
            .login-banner {
                display: none;
            }
            
            .login-form {
                padding: 30px;
            }
            
            .login-container {
                margin: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-form">
            <div class="text-center">
                <div class="logo mx-auto">
                    <i class="bi bi-shop"></i>
                </div>
                <h4 class="mb-4">ورود به حساب کاربری</h4>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="post" autocomplete="off">
                <div class="mb-4">
                    <label class="form-label">نام کاربری یا شماره موبایل</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="نام کاربری" required autofocus>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">رمز عبور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="رمز عبور" required>
                        <button type="button" class="input-group-text" onclick="togglePassword(this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-4 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">مرا به خاطر بسپار</label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-login w-100">
                    <i class="bi bi-box-arrow-in-left"></i> ورود
                </button>
            </form>
            
            <div class="text-center mt-4">
                <a href="#" class="text-muted text-decoration-none">
                    <i class="bi bi-question-circle"></i> رمز عبور را فراموش کرده‌اید؟
                </a>
            </div>
        </div>
        
        <div class="login-banner">
            <i class="bi bi-box-seam"></i>
            <h3 class="mb-3"><?= htmlspecialchars($welcomeText) ?></h3>
            <p class="opacity-75 text-center">
                با ورود به پنل مشتریان می‌توانید سفارشات خود را ثبت و پیگیری کنید
            </p>
            <?php if ($videoUrl): ?>
                <a href="<?= htmlspecialchars($videoUrl) ?>" target="_blank" class="btn btn-outline-light mt-3">
                    <i class="bi bi-play-circle"></i> مشاهده راهنما
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function togglePassword(btn) {
            const input = btn.previousElementSibling;
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>
</html>

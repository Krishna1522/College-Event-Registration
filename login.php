<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

if (signed_in()) {
    redirect_to('dashboard.php');
}

$error = '';
$success = !empty($_SESSION['registration_success']);
unset($_SESSION['registration_success']);
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim(post_string('identity'));
    $password = post_string('password');

    if (!valid_csrf()) {
        http_response_code(403);
        $error = 'Your form expired. Please reload the page and try again.';
    } elseif ($identity === '' || strlen($identity) > 254 || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Invalid username/email or password.';
    } else {
        try {
            // Usernames cannot contain @, so there is no ambiguity with an email address.
            if (str_contains($identity, '@')) {
                $stmt = database()->prepare('SELECT id, username, password FROM users WHERE email = ? LIMIT 1');
            } else {
                $stmt = database()->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
            }
            $stmt->bind_param('s', $identity);
            $stmt->execute();
            $stmt->bind_result($id, $username, $hash);
            $found = $stmt->fetch();
            $stmt->close();

            // Use the same generic failure message for unknown accounts and wrong passwords.
            if ($found && password_verify($password, $hash)) {
                session_regenerate_id(true);
                $_SESSION = [
                    'user_id' => $id,
                    'username' => $username,
                ];
                redirect_to('dashboard.php');
            }
            $error = 'Invalid username/email or password.';
        } catch (RuntimeException $exception) {
            error_log('Login database/configuration error code: ' . $exception->getCode());
            $error = 'Login is temporarily unavailable. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | College Event Registration</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
            font-size: 28px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #5a67d8;
        }
        .error {
            background: #fee;
            color: #a32323;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
        }
        .success {
            background: #e8f7ec;
            color: #185a31;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Welcome Back</h2>
        <?php if ($success): ?>
            <div class="success" role="status">Account created. You can now log in.</div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <div class="form-group">
                <label for="identity">Username or Email</label>
                <input id="identity" type="text" name="identity" maxlength="254" autocomplete="username" value="<?= h($identity) ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" maxlength="72" autocomplete="current-password" required>
            </div>
            <button type="submit">Log In</button>
        </form>
        
        <div class="login-link">
            New here? <a href="register.php">Create an account</a><br><a href="home.html">Back to home</a>
        </div>
    </div>
</body>
</html>
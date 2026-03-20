<!DOCTYPE html>
<html>
<head>
    <title><?= $pageTitle ?? 'VB EXPLORER' ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Google Sans', Roboto, Arial, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .public-nav {
            background: #ffffff;
            padding: 0 24px;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border-bottom: 1px solid #e0e0e0;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 64px;
        }

        .logo {
            color: #1a73e8;
            text-decoration: none;
            font-size: 24px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo svg {
            width: 32px;
            height: 32px;
            fill: currentColor;
        }

        .auth-buttons {
            display: flex;
            gap: 16px;
        }

        .auth-buttons a {
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: 500;
            transition: color 0.2s, background 0.2s, border-color 0.2s;
        }

        .login-btn {
            color: #1a73e8;
            background: transparent;
            border: 1px solid #1a73e8;
        }

        .register-btn {
            color: #ffffff;
            background: #1a73e8;
            border: 1px solid #1a73e8;
        }

        .login-btn:hover {
            background: rgba(26,115,232,0.08);
        }

        .register-btn:hover {
            background: #1557b0;
            border-color: #1557b0;
        }

        .content-wrapper {
            max-width: 1200px;
            margin: 84px auto 20px;
            padding: 0 24px;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-container {
            background: white;
            padding: 32px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .auth-header h1 {
            color: #202124;
            font-size: 24px;
            margin-bottom: 8px;
        }

        .auth-header p {
            color: #5f6368;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #202124;
            font-weight: 500;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #dadce0;
            border-radius: 4px;
            font-size: 14px;
            color: #202124;
            transition: border-color 0.2s;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #1a73e8;
        }

        .submit-btn {
            width: 100%;
            padding: 12px;
            background: #1a73e8;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }

        .submit-btn:hover {
            background: #1557b0;
        }

        .auth-footer {
            text-align: center;
            margin-top: 24px;
            color: #5f6368;
            font-size: 14px;
        }

        .auth-footer a {
            color: #1a73e8;
            text-decoration: none;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .content-wrapper {
                padding: 0 16px;
            }

            .auth-container {
                padding: 24px;
            }
        }
    </style>
</head>
<body>
    <nav class="public-nav">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <svg viewBox="0 0 24 24">
                    <path d="M12 3L1 9l11 6l9-4.91V17h2V9L12 3z"/>
                    <path d="M17 12.5L12 15l-8.5-5V16l8.5 5l8.5-5v-3.5h-3.5z"/>
                </svg>
                VB EXPLORER
            </a>
            <div class="auth-buttons">
                <a href="login.php" class="login-btn">Login</a>
                <a href="register.php" class="register-btn">Register</a>
            </div>
        </div>
    </nav>
    
    <div class="content-wrapper">

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - Ticket CRM</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
            font-family: "Poppins", sans-serif;
            background: linear-gradient(to bottom right, #1a1e21, #011c24);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 900px;
            height: 520px;
            background: white;
            display: flex;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .left {
            width: 45%;
            background: url('reg.jpg') center/cover no-repeat;
            color: white;
            padding: 50px 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .left h1 {
            font-size: 36px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .left p {
            font-size: 16px;
            width: 85%;
            line-height: 1.5;
            opacity: 0.9;
        }

        .right {
            width: 55%;
            background: #ffffff;
            padding: 50px 60px;
        }

        .right h2 {
            font-size: 28px;
            margin-bottom: 25px;
            font-weight: 700;
            text-align: center;
        }

        .input-box {
            margin-bottom: 15px;
        }

        .input-box input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 15px;
        }

        .btn-main {
            width: 100%;
            padding: 14px;
            background: #000;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }

        .btn-main:hover {
            background: #333;
        }

        .divider {
            text-align: center;
            margin: 15px 0;
            font-size: 14px;
            color: #777;
        }

        .small-text {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .small-text a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
        }

        .small-text a:hover {
            color: #0056b3;
        }

        /* RESPONSIVE FOR TABLETS AND PHONES ONLY */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                height: auto;
                border-radius: 15px;
            }
            .left, .right {
                width: 100%;
                padding: 30px 20px;
            }
            .left {
                height: 180px;
                padding: 20px;
            }
            .left h1 { font-size: 26px; }
            .left p { font-size: 14px; }
            .right h2 { font-size: 24px; margin-bottom: 20px; }
            .input-box input { padding: 12px; font-size: 14px; }
            .btn-main { padding: 14px; font-size: 15px; }
        }

        @media (max-width: 480px) {
            .left { display: none; } /* hide left image for very small screens */
            .right { width: 100%; padding: 20px; }
            .right h2 { font-size: 22px; }
            .input-box input { padding: 12px; font-size: 14px; }
            .btn-main { padding: 12px; font-size: 14px; }
        }

    </style>
</head>

<body>

<div class="container">

    <div class="left">
        <h1>Welcome Back</h1>
        <p>Manage your tickets, track progress, and stay organized from your dashboard.</p>
    </div>

    <div class="right">
        <h2>Login</h2>

        <form method="POST" action="login_process.php">
            <div class="input-box">
                <input type="email" name="email" placeholder="Email address" required>
            </div>

            <div class="input-box">
                <input type="password" name="password" placeholder="Password" required>
            </div>

            <button type="submit" class="btn-main">Login →</button>
        </form>

        <div class="divider"></div>

        <div class="small-text">
            Don't have an account?  
            <a href="register.php">Register here</a>
        </div>

    </div>

</div>

</body>
</html>

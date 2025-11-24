<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create Account - Ticket CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: "Poppins", sans-serif;
            background: linear-gradient(to bottom right, #1a1e21, #011c24);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            width: 100%;
            max-width: 900px;
            background: white;
            display: flex;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
            flex-direction: row;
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
        .left h1 { font-size: 32px; margin-bottom: 15px; font-weight: 700; }
        .left p { font-size: 15px; line-height: 1.5; opacity: 0.9; }
        .right {
            width: 55%;
            background: #ffffff;
            padding: 50px 40px;
        }
        .right h2 { font-size: 28px; margin-bottom: 25px; font-weight: 700; text-align: center; }
        .input-box { margin-bottom: 15px; }
        .input-box input {
            width: 100%;
            padding: 14px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 15px;
        }
        .terms { margin: 10px 0; font-size: 14px; display: flex; align-items: center; }
        .terms input { margin-right: 10px; }
        .btn-main {
            width: 100%;
            padding: 16px;
            background: #000;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }
        .btn-main:hover { background: #333; }
        .success-msg {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            font-size: 16px;
            display: none;
        }

        /* MOBILE STYLES */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                border-radius: 15px;
            }
            .left, .right {
                width: 100%;
                padding: 30px 20px;
            }
            .left {
                height: 200px;
                padding: 20px;
            }
            .left h1 { font-size: 26px; }
            .left p { font-size: 14px; }
            .right h2 { font-size: 24px; margin-bottom: 20px; }
            .input-box input { padding: 12px; font-size: 14px; }
            .btn-main { padding: 14px; font-size: 15px; }
            .terms { font-size: 13px; }
        }

        @media (max-width: 480px) {
            body { padding: 10px; }
            .container { box-shadow: none; }
            .left { height: 180px; }
            .left h1 { font-size: 22px; }
            .left p { font-size: 13px; }
            .right h2 { font-size: 22px; }
            .input-box input { padding: 10px; font-size: 13px; }
            .btn-main { padding: 12px; font-size: 14px; }
        }
    </style>
</head>
<body>

<div class="success-msg" id="successMsg">Registration Successful! Redirecting...</div>

<div class="container">
    <div class="left">
        <h1>Create your<br>Account</h1>
        <p>Join our Ticket CRM system and manage support tickets efficiently.</p>
    </div>

    <div class="right">
        <h2>Sign Up</h2>

        <form method="POST" action="register_process.php">
            <div class="input-box">
                <input type="text" name="first_name" placeholder="First name" required>
            </div>
            <div class="input-box">
                <input type="text" name="last_name" placeholder="Last name" required>
            </div>
            <div class="input-box">
                <input type="email" name="email" placeholder="Email address" required>
            </div>
            <div class="input-box">
                <input type="password" name="password" placeholder="Password (min 6 chars)" minlength="6" required>
            </div>
            <div class="terms">
                <input type="checkbox" required> I accept the <a href="#" style="color:#007bff;">Terms & Conditions</a>
            </div>
            <button class="btn-main" type="submit">Join us</button>
        </form>

        <p style="text-align:center; margin-top:20px; font-size:14px;">
            Already have an account? <a href="login.php" style="color:#007bff;">Login here</a>
        </p>
    </div>
</div>

</body>
</html>


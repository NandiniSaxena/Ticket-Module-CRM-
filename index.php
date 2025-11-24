<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket CRM - Landing Page</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;900&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Nunito", sans-serif;
        }

        body {
            background: #ffffff;
            background-image: url('background.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            opacity: 1;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('background.jpeg');
            background-size: cover;
            background-position: center;
            opacity: 0.18; 
            z-index: -1;
        }

        /* Navigation */
        .nav {
            width: 90%;
            height: 80px;
            background: white;
            backdrop-filter: blur(8px);
            border-radius: 45px;
            position: fixed;
            top: 15px;
            left: 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            color: black;
            z-index: 1000;
            transition: 0.3s ease;
        }

        /* .nav:hover {
            background: rgba(15, 70, 85, 0.9);
        } */

        .logo {
            height: 60px;
            width: 60px;
            border-radius: 50%;
        }

        .logo-text {
            font-size: 26px;
            font-weight: 900;
            margin-left: 10px;
        }

        .logo-section {
            display: flex;
            align-items: center;
            color: black;
            text-decoration: none;
        }

        .menu li {
            display: inline-block;
            margin: 0 15px;
        }

        .menu a {
            color: black;
            text-decoration: none;
            font-size: 18px;
            font-weight: bold;
            transition: 0.3s ease;
        }

        .menu a:hover {
            color: #df343dff;
        }

        .nav-btn {
            background: #0d8b94;
            color: white;
            padding: 14px 30px;
            border-radius: 45px;
            font-size: 20px;
            font-weight: bold;
            text-decoration: none;
            transition: 0.3s ease;
        }

        .nav-btn:hover {
            background: white;
            color: #0d8b94;
        }

        .hero {
            width: 100%;
            padding-top: 160px;
            text-align: center;
            padding-bottom: 80px;
        }

        .hero h1 {
            font-size: 60px;
            font-weight: 900;
            color: white;
            animation: fadeInDown 1s ease;
        }

        .hero p {
            font-size: 22px;
            margin-top: 15px;
            color: white;
            animation: fadeInUp 1.2s ease;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px);} to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px);} to { opacity: 1; transform: translateY(0); }
        }

        /* Features */
        .features {
            padding: 80px 5%;
        }

        .section-title {
            text-align: center;
            font-size: 44px;
            font-weight: 900;
            margin-bottom: 40px;
            color: white;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .feature-box {
            background: white;
            padding: 30px;
            border-radius: 20px;
            font-size: 18px;
            border: 1px solid #dce6e8;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: 0.3s ease;
        }

        .feature-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
        }

        .feature-box h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #0f5f68;
        }

        /* Buttons */
        .buttons {
            text-align: center;
            margin-top: 50px;
        }

        .btn {
            padding: 16px 38px;
            font-size: 20px;
            border-radius: 50px;
            text-decoration: none;
            margin: 0 15px;
            font-weight: 700;
            transition: 0.3s ease;
        }

        .btn-register {
            background: #0d8b94;
            color: white;
        }

        .btn-register:hover {
            background: #094e53;
        }

        .btn-login {
            background: #111;
            color: white;
        }

        .btn-login:hover {
            background: #0d8b94;
        }

        /* Footer */
        .footer {
            background: #0d4d56;
            color: white;
            padding: 50px;
            text-align: center;
            margin-top: 60px;
            border-radius: 0;
        }

        @media (max-width: 768px) {
            .menu { display: none; }
            .nav-btn { display: none; }

            .hero h1 { font-size: 42px; }
            .hero p { font-size: 18px; }
        }
    </style>
</head>

<body>

    <nav class="nav">
        <a href="#" class="logo-section">
            <img src="https://cdn-icons-png.flaticon.com/512/833/833593.png" class="logo">
            <span class="logo-text">Ticket CRM</span>
        </a>

        <ul class="menu">
            <li><a href="index.php">Home</a></li>
            <li><a href="guest_users.php">Users</a></li>
            <li><a href="#features">Features</a></li>
        </ul>

        <a href="login.php" class="nav-btn">Login</a>
    </nav>

    <section id="hero" class="hero">
        <h1>Ticket Management CRM</h1>
        <p>A clean, secure & efficient system to manage issues and workflows.</p>
    </section>

    <section id="features" class="features">
        <h2 class="section-title">Core Features</h2>

        <div class="feature-grid">

            <div class="feature-box">
                <h3>🔐 Authentication</h3>
                <p>Secure Login, Registration & Session Management</p>
            </div>

            <div class="feature-box">
                <h3>📝 Ticket Creation</h3>
                <p>Create tickets with attachments, status & details</p>
            </div>

            <div class="feature-box">
                <h3>👤 User Management</h3>
                <p>Manage user roles, assignments & permissions</p>
            </div>

            <div class="feature-box">
                <h3>📊 Ticket Listing</h3>
                <p>View, sort & filter tickets in real-time</p>
            </div>

            <div class="feature-box">
                <h3>⚙ Access Control</h3>
                <p>Only authors & assignees can manage their own tickets</p>
            </div>

        </div>

        <div class="buttons">
            <a href="register.php" class="btn btn-register">Register</a>
            <a href="login.php" class="btn btn-login">Login</a>
        </div>

    </section>

    <footer class="footer">
        <p>© 2025 TicketCRM. All Rights Reserved.</p>
    </footer>

</body>
</html>


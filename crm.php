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
        }
        .nav {
            width: 90%;
            height: 80px;
            background-color: rgba(26, 24, 24, 0.616);
            border-radius: 45px;
            position: fixed;
            top: 15px;
            left: 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            color: white;
            z-index: 1000;
        }

        .logo {
            height: 60px;
            width: 60px;
            border-radius: 50%;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 900;
            margin-left: 10px;
        }

        .logo-section {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
        }

        .menu li {
            display: inline-block;
            margin: 0 15px;
        }

        .menu a {
            color: white;
            text-decoration: none;
            font-size: 18px;
            font-weight: bold;
        }

        .menu a:hover {
            color: brown;
        }

        .nav-btn {
            background: darkcyan;
            color: white;
            padding: 14px 30px;
            border-radius: 45px;
            font-size: 20px;
            font-weight: bold;
            text-decoration: none;
        }

        .nav-btn:hover {
            background: white;
            color: black;
        }
        .hero {
            width: 100%;
            padding-top: 150px;
            text-align: center;
            padding-bottom: 50px;
        }

        .hero h1 {
            font-size: 55px;
            font-weight: 900;
            color: #111;
        }

        .hero p {
            font-size: 22px;
            margin-top: 10px;
            color: #333;
        }
        .features {
            padding: 50px 5%;
            background: white;
        }

        .section-title {
            text-align: center;
            font-size: 42px;
            font-weight: 900;
            margin-bottom: 40px;
            color: #111;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .feature-box {
            background: #f3f6f8;
            padding: 25px;
            border-radius: 18px;
            font-size: 18px;
            border: 1px solid #e1e4e7;
        }

        .feature-box h3 {
            font-size: 22px;
            margin-bottom: 8px;
        }

        .buttons {
            text-align: center;
            margin-top: 40px;
        }

        .btn {
            padding: 15px 35px;
            font-size: 20px;
            border-radius: 50px;
            text-decoration: none;
            margin: 0 15px;
            font-weight: 700;
        }

        .btn-register {
            background: darkcyan;
            color: white;
        }

        .btn-register:hover {
            background: black;
        }

        .btn-login {
            background: #222;
            color: white;
        }

        .btn-login:hover {
            background: darkcyan;
        }

        .footer {
            background: #222;
            color: white;
            padding: 40px;
            text-align: center;
            margin-top: 40px;
        }

        @media (max-width: 768px) {
            .menu { display: none; }
            .nav-btn { display: none; }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .hero h1 { font-size: 40px; }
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
            <li><a href="crm.php">Home</a></li>
            <li><a href="guest_tickets.php">Tickets</a></li>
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

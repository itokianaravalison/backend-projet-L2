<?php
include 'config.php';
include 'auth.php';

?>
<?php include 'header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Accueil</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Arial', sans-serif;
            background: linear-gradient(to right, #6a11cb, #2575fc);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100vh;
            text-align: center;
        }

        h1 {
            font-size: 80px;
            margin-top: 100px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
            animation: fadeIn 2s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-50px);}
            to { opacity: 1; transform: translateY(0);}
        }

        .footer-image {
            margin-bottom: 50px;
            animation: fadeIn 5s ease-in-out;
        }
    </style>
</head>
<body>
    <h1>Bienvenue !</h1>

    <div class="footer-image">
        <h3>bonjour à vous tous</h3>
    </div>
</body>
</html>

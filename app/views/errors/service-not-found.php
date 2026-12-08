
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service introuvable</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #f5eadb;
            font-family: Arial, sans-serif;
        }

        .error-container {
            text-align: center;
            padding: 40px;
        }

        .error-container h1 {
            font-size: 55px;
            color: #8b5e3c;
            margin-bottom: 20px;
        }

        .error-container p {
            font-size: 20px;
            color: #765c46;
            margin-bottom: 30px;
        }

        .error-container a {
            display: inline-block;
            padding: 12px 25px;
            background-color: #a8754f;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: 0.3s;
        }

        .error-container a:hover {
            background-color: #805536;
        }
    </style>
</head>

<body>

    <div class="error-container">
        <h1>WHOOPS !</h1>

        <p>Service inexistant </p>

        <a href="/services">Retour aux services</a>
    </div>

</body>
</html>

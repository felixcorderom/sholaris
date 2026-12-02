<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '404') - Scholaris</title>
    <link rel="icon" type="image/png" href="{{ \App\Support\BrandAssets::faviconUrl() }}">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #262626 0%, #308C58 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
        }

        .container {
            text-align: center;
            padding: 2rem;
            max-width: 600px;
        }

        .error-code {
            font-size: 8rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .message {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .description {
            font-size: 1rem;
            margin-bottom: 2rem;
            opacity: 0.7;
            line-height: 1.6;
        }

        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: #38A668;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn:hover {
            background: #2d8a56;
        }

        .logo {
            width: min(15rem, 100%);
            height: auto;
            margin-bottom: 2rem;
            background: #f8fafb;
            border-radius: .75rem;
        }
    </style>
</head>

<body>
    <div class="container">
        <img src="{{ \App\Support\BrandAssets::logoUrl() }}" alt="Scholaris" class="logo" width="2172" height="724">
        <div class="error-code">@yield('code', '404')</div>
        <h1 class="message">@yield('title', 'Página no encontrada')</h1>
        <p class="description">@yield('message', 'La página que buscas no existe o ha sido movida.')</p>
        <a href="/" class="btn">Volver al inicio</a>
    </div>
</body>

</html>

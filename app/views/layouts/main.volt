<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preset Booking</title>
    <link rel="stylesheet" href="/build/style.css">
    <script>
        window.__APP_CONFIG__ = {
            apiBaseUrl: "/api/v1",
            apiToken: "{{ api_token }}"
        };
    </script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="/">Preset Booking</a>
            <a class="nav-link text-white-50" href="/">Change role</a>
        </div>
    </nav>
    <main class="container">
        {{ content() }}
    </main>
</body>
</html>

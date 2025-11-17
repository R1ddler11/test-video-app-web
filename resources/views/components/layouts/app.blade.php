<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Laravel' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @livewireStyles <!-- PENTING: Harus ada di sini -->
</head>
<body>
    <div class="container mt-4">
        {{ $slot }}
    </div>

    <!-- Bootstrap JS (dibutuhkan untuk komponen interaktif seperti dropdown) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @livewireScripts <!-- PENTING: Harus ada di sini, sebelum </body> -->
</body>
</html>
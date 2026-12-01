<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Virtual FitCheck')</title>

    <!-- Fonts, Bootstrap 5 & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --vf-bg: #f6f7fb;
            --vf-surface: #ffffff;
            --vf-ink: #0f172a;
            --vf-muted: #64748b;
            --vf-accent: #4f46e5;
            --vf-accent-hover: #4338ca;
            --vf-accent-soft: rgba(79, 70, 229, 0.1);
            --vf-border: rgba(15, 23, 42, 0.08);
            --vf-radius: 1.1rem;
            --vf-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 10px 28px -14px rgba(15, 23, 42, 0.1);
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: var(--vf-bg);
            background-image: radial-gradient(1100px 380px at 50% -140px, rgba(79, 70, 229, 0.08), transparent);
            background-repeat: no-repeat;
            color: var(--vf-ink);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        main {
            flex: 1;
        }

        .card {
            background-color: var(--vf-surface);
            border: 1px solid var(--vf-border) !important;
            border-radius: var(--vf-radius);
            box-shadow: var(--vf-shadow) !important;
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid var(--vf-border);
            border-top-left-radius: var(--vf-radius) !important;
            border-top-right-radius: var(--vf-radius) !important;
        }

        .card-hover {
            transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease;
        }

        .card-hover:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px -12px rgba(15, 23, 42, 0.14) !important;
        }

        .btn {
            border-radius: 0.7rem;
            font-weight: 600;
            transition: all 0.16s ease;
        }

        .btn-primary {
            background-color: var(--vf-accent);
            border-color: var(--vf-accent);
        }

        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--vf-accent-hover);
            border-color: var(--vf-accent-hover);
        }

        .btn-ink {
            background-color: var(--vf-ink);
            border-color: var(--vf-ink);
            color: #ffffff;
        }

        .btn-ink:hover, .btn-ink:focus {
            background-color: #1e293b;
            border-color: #1e293b;
            color: #ffffff;
        }

        .form-control, .form-select {
            border-color: rgba(15, 23, 42, 0.12);
            border-radius: 0.7rem;
            padding-top: 0.52rem;
            padding-bottom: 0.52rem;
            font-size: 0.93rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--vf-accent);
            box-shadow: 0 0 0 0.22rem rgba(79, 70, 229, 0.14);
        }

        .form-range::-webkit-slider-thumb {
            background: var(--vf-accent);
        }

        .form-range::-moz-range-thumb {
            background: var(--vf-accent);
        }

        .form-check-input:checked {
            background-color: var(--vf-accent);
            border-color: var(--vf-accent);
        }

        .table thead th {
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
            color: var(--vf-muted);
            border-bottom-color: var(--vf-border);
        }

        .garment-thumb {
            width: 100%;
            height: 210px;
            object-fit: contain;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 1rem;
        }

        .history-thumb {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 0.65rem;
            border: 1px solid var(--vf-border);
            background: #f8fafc;
        }

        .text-accent {
            color: var(--vf-accent) !important;
        }

        .bg-accent-soft {
            background-color: var(--vf-accent-soft) !important;
            color: var(--vf-accent) !important;
        }
    </style>
    @stack('styles')
</head>
<body>
    @include('partials.navbar')

    <main class="container py-4 py-lg-5">
        @include('partials.alert')
        @yield('content')
    </main>

    @include('partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>

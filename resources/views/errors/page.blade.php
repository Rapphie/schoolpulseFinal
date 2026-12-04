<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $code }} — {{ $title }}</title>
    @include('components.head')
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: #f8fafc;
        }

        .error-card {
            max-width: 680px;
            width: 100%;
        }

        .code {
            font-weight: 800;
            font-size: 4rem;
        }
    </style>
</head>

<body>
    <div class="container px-3">
        <div class="card shadow-sm border-0 mx-auto error-card">
            <div class="card-body p-4 p-md-5 text-center">
                <div class="display-5 code text-{{ $tone }}">{{ $code }}</div>
                <h1 class="h3 fw-bold mt-2">{{ $title }}</h1>
                <p class="text-muted mb-4">{{ $message }}</p>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="{{ route($primaryRoute) }}" class="btn btn-primary">
                        <i class="fa-solid {{ $primaryIcon }} me-1"></i> {{ $primaryLabel }}
                    </a>
                    <a href="{{ $secondaryRoute === 'back' ? 'javascript:history.back()' : route($secondaryRoute) }}"
                        class="btn btn-outline-secondary">
                        <i class="fa-solid {{ $secondaryIcon }} me-1"></i> {{ $secondaryLabel }}
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
        // This page does not extend the base layout, so Feather is not loaded.
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    </script>
</body>

</html>

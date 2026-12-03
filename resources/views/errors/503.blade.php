<!DOCTYPE html>
<html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>503 - Maintenance Mode</title>

        <!-- Bootstrap 5.3.6 CSS (CDN) -->
        <link rel="stylesheet"
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css"
            crossorigin="anonymous">

        <!-- Font Awesome 6 (CDN) -->
        <link rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
            crossorigin="anonymous" referrerpolicy="no-referrer">

        <!-- Favicon -->
        <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛠️</text></svg>">

        <style>
            :root {
                --maintenance-primary: #7c3aed;
                --maintenance-primary-soft: rgba(124, 58, 237, 0.12);
                --maintenance-secondary: #fbbf24;
                --maintenance-text: #f3f4f6;
                --maintenance-muted: #9ca3af;
            }

            * {
                -webkit-font-smoothing: antialiased;
                -moz-osx-font-smoothing: grayscale;
            }

            body {
                min-height: 100vh;
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background:
                    radial-gradient(circle at 15% 20%, rgba(124, 58, 237, 0.10), transparent 40%),
                    radial-gradient(circle at 85% 80%, rgba(251, 191, 36, 0.10), transparent 40%),
                    linear-gradient(145deg, #0a0618 0%, #120a24 45%, #070310 100%);
                background-attachment: fixed;
                color: var(--maintenance-text);
                font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
                overflow-x: hidden;
                position: relative;
            }

            /* Subtle grid overlay */
            body::before {
                content: "";
                position: fixed;
                inset: 0;
                background-image:
                    linear-gradient(rgba(124, 58, 237, 0.035) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(124, 58, 237, 0.035) 1px, transparent 1px);
                background-size: 48px 48px;
                pointer-events: none;
                z-index: 0;
                mask-image: radial-gradient(ellipse at center, black 40%, transparent 80%);
                -webkit-mask-image: radial-gradient(ellipse at center, black 40%, transparent 80%);
            }

            .maintenance-wrap {
                position: relative;
                z-index: 1;
                width: 100%;
                max-width: 760px;
            }

            .maintenance-orb {
                position: absolute;
                border-radius: 999px;
                filter: blur(2px);
                z-index: 0;
                animation: float 9s ease-in-out infinite;
            }

            .maintenance-orb.one {
                width: 180px;
                height: 180px;
                top: -70px;
                left: -60px;
                background: rgba(124, 58, 237, 0.22);
            }

            .maintenance-orb.two {
                width: 220px;
                height: 220px;
                right: -80px;
                bottom: -90px;
                background: rgba(251, 191, 36, 0.2);
                animation-delay: -4.5s;
            }

            @keyframes float {
                0%, 100% { transform: translateY(0) scale(1); }
                50% { transform: translateY(-18px) scale(1.04); }
            }

            .maintenance-card {
                position: relative;
                z-index: 1;
                border: 1px solid rgba(124, 58, 237, 0.2);
                border-radius: 1.25rem;
                box-shadow: 0 24px 48px rgba(124, 58, 237, 0.15);
                background: rgba(20, 15, 35, 0.85);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                overflow: hidden;
            }

            .maintenance-card::after {
                content: "";
                position: absolute;
                inset: 0;
                border-radius: inherit;
                padding: 1px;
                background: linear-gradient(135deg, rgba(124, 58, 237, 0.4), transparent 40%, transparent 60%, rgba(251, 191, 36, 0.4));
                -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
                -webkit-mask-composite: xor;
                mask-composite: exclude;
                pointer-events: none;
            }

            .status-chip {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
                border-radius: 999px;
                padding: 0.5rem 0.9rem;
                font-size: 0.8rem;
                font-weight: 600;
                color: #a78bfa;
                background: var(--maintenance-primary-soft);
                border: 1px solid rgba(124, 58, 237, 0.25);
            }

            .status-chip .pulse-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: var(--maintenance-primary);
                position: relative;
            }

            .status-chip .pulse-dot::after {
                content: "";
                position: absolute;
                inset: 0;
                border-radius: 50%;
                background: var(--maintenance-primary);
                animation: pulse-ring 1.6s ease-out infinite;
            }

            @keyframes pulse-ring {
                0% { transform: scale(1); opacity: 0.7; }
                100% { transform: scale(2.6); opacity: 0; }
            }

            .icon-ring {
                position: relative;
                width: 96px;
                height: 96px;
                margin: 0 auto;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                background: linear-gradient(145deg, rgba(124, 58, 237, 0.12), rgba(251, 191, 36, 0.12));
                border: 1px solid rgba(124, 58, 237, 0.18);
            }

            .icon-ring::before {
                content: "";
                position: absolute;
                inset: -6px;
                border-radius: 50%;
                border: 1px dashed rgba(124, 58, 237, 0.25);
                animation: spin 14s linear infinite;
            }

            .icon-ring i {
                font-size: 2.4rem;
                background: linear-gradient(135deg, var(--maintenance-primary), var(--maintenance-secondary));
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
                animation: wiggle 4s ease-in-out infinite;
            }

            @keyframes spin {
                to { transform: rotate(360deg); }
            }

            @keyframes wiggle {
                0%, 100% { transform: rotate(-8deg); }
                50% { transform: rotate(8deg); }
            }

            .code-display {
                line-height: 1;
                font-weight: 800;
                font-size: clamp(3.2rem, 9vw, 5rem);
                letter-spacing: -0.08em;
                background: linear-gradient(90deg, var(--maintenance-primary), var(--maintenance-secondary));
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
                text-shadow: 0 8px 24px rgba(124, 58, 237, 0.15);
            }

            .subtitle {
                max-width: 38rem;
                margin: 0 auto;
                color: var(--maintenance-muted);
            }

            .btn-maintenance {
                border: none;
                font-weight: 600;
                border-radius: 0.8rem;
                padding: 0.75rem 1.4rem;
                color: #fff;
                background: linear-gradient(90deg, #7c3aed 0%, #6d28d9 100%);
                box-shadow: 0 12px 24px rgba(124, 58, 237, 0.25);
                transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            }

            .btn-maintenance:hover {
                transform: translateY(-1px);
                box-shadow: 0 14px 28px rgba(124, 58, 237, 0.32);
                filter: brightness(1.05);
            }

            .btn-maintenance:active {
                transform: translateY(0);
            }

            .btn-outline-maintenance {
                border-radius: 0.8rem;
                border-color: rgba(124, 58, 237, 0.35);
                color: #a78bfa;
                font-weight: 600;
                padding: 0.75rem 1.4rem;
                transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
            }

            .btn-outline-maintenance:hover {
                background-color: rgba(124, 58, 237, 0.10);
                color: #a78bfa;
                border-color: rgba(124, 58, 237, 0.5);
                transform: translateY(-1px);
            }

            .progress-track {
                height: 6px;
                border-radius: 999px;
                background: rgba(124, 58, 237, 0.12);
                overflow: hidden;
                max-width: 22rem;
                margin: 0 auto;
            }

            .progress-track .bar {
                display: block;
                height: 100%;
                width: 40%;
                border-radius: inherit;
                background: linear-gradient(90deg, var(--maintenance-primary), var(--maintenance-secondary));
                animation: slide 1.8s ease-in-out infinite;
            }

            @keyframes slide {
                0% { transform: translateX(-100%); }
                100% { transform: translateX(350%); }
            }

            .countdown-timer {
                font-size: 1.35rem;
                font-weight: 700;
                color: var(--maintenance-primary);
                font-variant-numeric: tabular-nums;
            }

            .meta-list {
                list-style: none;
                padding: 0;
                margin: 0;
                display: inline-flex;
                flex-wrap: wrap;
                gap: 1rem 1.5rem;
                justify-content: center;
                color: var(--maintenance-muted);
                font-size: 0.82rem;
            }

            .meta-list li {
                display: inline-flex;
                align-items: center;
                gap: 0.4rem;
            }

            .meta-list i {
                color: var(--maintenance-primary);
            }

            @media (max-width: 576px) {
                .maintenance-card {
                    border-radius: 1rem;
                }
                .icon-ring {
                    width: 80px;
                    height: 80px;
                }
                .icon-ring i {
                    font-size: 2rem;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .maintenance-orb,
                .icon-ring::before,
                .icon-ring i,
                .progress-track .bar,
                .status-chip .pulse-dot::after {
                    animation: none;
                }
            }
        </style>
    </head>

    <body>
        <div class="container px-3 px-md-4">
            <div class="maintenance-wrap mx-auto">
                <span class="maintenance-orb one" aria-hidden="true"></span>
                <span class="maintenance-orb two" aria-hidden="true"></span>

                <div class="card maintenance-card mx-auto">
                    <div class="card-body p-4 p-md-5 text-center">
                        <span class="status-chip mb-4">
                            <span class="pulse-dot" aria-hidden="true"></span>
                            Maintenance in progress
                        </span>

                        <div class="icon-ring mb-3" aria-hidden="true">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                        </div>

                        <div class="code-display">503</div>
                        <h1 class="h3 fw-bold mt-2 mb-2">System Maintenance</h1>
                        <p class="subtitle mb-4">
                            We're applying updates to improve your experience. The service should be back online shortly — thanks for your patience.
                        </p>

                        <div class="progress-track mb-3" aria-hidden="true">
                            <span class="bar"></span>
                        </div>

                        <p class="countdown-timer mb-4" aria-live="polite">
                            Est. back in a few minutes
                        </p>

                        <div class="d-flex flex-wrap gap-2 justify-content-center mb-4">
                            <button type="button" id="retryBtn"
                                class="btn btn-maintenance">
                                <i class="fa-solid fa-rotate-right me-1"></i> Refresh Page
                            </button>
                            <a href="javascript:history.back()" class="btn btn-outline-maintenance">
                                <i class="fa-solid fa-arrow-left me-1"></i> Go Back
                            </a>
                        </div>

                        <ul class="meta-list">
                            <li><i class="fa-solid fa-shield-halved"></i> Your data is safe</li>
                            <li><i class="fa-solid fa-clock"></i> No action needed</li>
                            <li><i class="fa-solid fa-circle-info"></i> Auto-retry active</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function () {
                const btn = document.getElementById('retryBtn');
                if (btn) {
                    btn.addEventListener('click', function () {
                        const icon = btn.querySelector('i');
                        if (icon) icon.classList.add('fa-spin');
                        btn.setAttribute('disabled', 'disabled');
                        setTimeout(() => window.location.reload(), 600);
                    });
                }

                // Auto-retry every 30s while the page is open.
                setInterval(() => {
                    fetch(window.location.href, { cache: 'no-store' })
                        .then(r => { if (r.ok) window.location.reload(); })
                        .catch(() => {});
                }, 30000);
            })();
        </script>
    </body>

</html>

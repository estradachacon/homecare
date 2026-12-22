<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión</title>
    <meta name="description" content="The small framework with powerful features">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <link rel="shortcut icon" type="image/png" href="/favicon.ico">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            background: linear-gradient(135deg, #a3c9f17d, #023974);
            background-attachment: fixed;
            display: flex;
            padding: .75rem;
            padding-left: max(.75rem, env(safe-area-inset-left));
            padding-right: max(.75rem, env(safe-area-inset-right));
            padding-bottom: max(.75rem, env(safe-area-inset-bottom));
        }

        header {
            margin: auto;
        }

        header,
        .content-wrapper {
            width: 100%;
        }

        .login-card {
            width: 100%;
            max-width: 500px;
            /* probá 560 o 600 */
            margin: auto;
        }

        .card {
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, .15);
        }

        .card-header {
            background-color: #0056b3;
            color: #fff;
            border-bottom: 2px solid #004494;
        }

        .form-control:focus {
            border-color: #0056b3;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, .25);
        }

        .btn-primary {
            background-color: #0056b3;
            border-color: #0056b3;
            transition: all .3s ease;
        }

        .btn-primary:hover {
            background-color: #004494;
            border-color: #004494;
            transform: translateY(-1px);
        }

        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
        }

        .input-group .form-control {
            border-left: none;
        }

        #togglePassword {
            border-left: none;
        }

        .form-check-input:checked {
            background-color: #0056b3;
            border-color: #0056b3;
        }

        .alert {
            border-radius: 8px;
        }

        /* Fade + slide */
        .fade-slide {
            animation: fadeSlide .35s ease;
        }

        @keyframes fadeSlide {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Botón bloqueado */
        .btn-loading {
            pointer-events: none;
            opacity: .75;
        }

        /* Spinner pequeño */
        .btn-spinner {
            width: 1rem;
            height: 1rem;
            border: 2px solid #fff;
            border-top-color: transparent;
            border-radius: 50%;
            display: inline-block;
            animation: spin .6s linear infinite;
            vertical-align: middle;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* ===== Móvil / pantalla ampliada ===== */
        /* El logo se reduce según el espacio disponible */
        header img {
            max-height: clamp(70px, 20vh, 200px) !important;
            max-width: min(260px, 70vw) !important;
        }

        /* 16px evita el zoom automático de iOS; áreas táctiles amplias */
        .login-card .form-control,
        .login-card .input-group-text,
        .login-card .btn {
            font-size: 1rem;
        }

        .login-card .form-control {
            min-height: 50px;
            min-width: 0;
        }

        .login-card .input-group-text,
        #togglePassword {
            min-width: 48px;
            justify-content: center;
        }

        .login-card .form-check-input {
            width: 1.3em;
            height: 1.3em;
        }

        .login-card .btn-primary {
            min-height: 52px;
            border-radius: .8rem;
        }

        .login-card .alert,
        .login-card label {
            overflow-wrap: anywhere;
        }

        #forgotPasswordLink {
            display: inline-block;
            padding: .6rem .5rem;
        }

        /* Pantallas angostas (o con la vista ampliada) */
        @media (max-width: 400px) {
            body {
                padding: .4rem;
            }

            .login-card .card-body {
                padding: 1rem !important;
            }

            .login-card .card-header h5 {
                font-size: 1.05rem;
            }

            header .mb-4 {
                margin-bottom: .75rem !important;
            }
        }

        /* Poca altura: horizontal o con el teclado abierto */
        @media (max-height: 560px) {
            header img {
                max-height: 60px !important;
            }

            header .mb-4 {
                margin-bottom: .5rem !important;
            }

            .login-card .card-body {
                padding-top: .75rem !important;
                padding-bottom: .75rem !important;
            }

            .login-card + p,
            .login-card > p {
                display: none;
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="content-wrapper">

            <!-- LOGO ENCIMA DEL FORMULARIO -->
            <div class="text-center mb-4">
                <?php if (!empty($logoUrl)): ?>
                    <img src="<?= $logoUrl ?>"
                         alt="Logo"
                         style="max-height: 200px; max-width: 260px; object-fit: contain;
                                filter: drop-shadow(0 2px 8px rgba(0,0,0,.3));">
                <?php else: ?>
                    <h3 class="text-white fw-bold mb-0">
                        <?= esc($companyName) ?>
                    </h3>
                <?php endif; ?>
            </div>

            <?= $this->renderSection('content') ?>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            <?php if (session()->getFlashdata('alert')): ?>
                <?php $alert = session()->getFlashdata('alert'); ?>
                Swal.fire({
                    icon: '<?= $alert['type'] ?>',
                    title: '<?= $alert['title'] ?>',
                    text: '<?= $alert['message'] ?>',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            <?php endif; ?>
        </script>
    </header>
</body>

</html>
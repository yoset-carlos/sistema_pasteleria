<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Premium - Sweet POS</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom Theme -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        body, html {
            height: 100%;
            margin: 0;
            overflow: hidden;
            background-color: transparent !important;
        }

        body::before {
            content: "";
            position: fixed;
            top: -5%;
            left: -5%;
            width: 110%;
            height: 110%;
            background: url('<?= BASE_URL ?>/assets/img/bakery-premium-bg.png') no-repeat center center;
            background-size: cover;
            z-index: -10;
            filter: brightness(0.6) contrast(1.05) saturate(1.1);
            animation: professionalFlow 80s cubic-bezier(0.445, 0.05, 0.55, 0.95) infinite alternate;
            will-change: transform;
        }

        @keyframes professionalFlow {
            0% { transform: scale(1) translate(0, 0); }
            50% { transform: scale(1.07) translate(-1%, -0.5%); }
            100% { transform: scale(1.12) translate(-2%, -1%); }
        }

        .hero-overlay-login {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.2);
            z-index: -9;
            pointer-events: none;
        }

        .login-wrapper {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 1000px;
        }

        .login-card {
            max-width: 450px;
            width: 90%;
            padding: 3.5rem;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(30px) saturate(200%);
            -webkit-backdrop-filter: blur(30px) saturate(200%);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.4);
            animation: cardEntrance 1.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            position: relative;
            z-index: 10;
        }

        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(40px) rotateX(-10deg);
            }
            to {
                opacity: 1;
                transform: translateY(0) rotateX(0);
            }
        }

        .input-elegant {
            background: rgba(255, 255, 255, 0.6) !important;
            border: 1px solid rgba(255, 133, 161, 0.3) !important;
            border-radius: 20px !important;
            padding: 14px 20px !important;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1) !important;
            color: var(--bakery-chocolate) !important;
            font-weight: 600 !important;
        }

        .input-elegant:focus {
            background: rgba(255, 255, 255, 0.9) !important;
            border-color: var(--bakery-pink) !important;
            box-shadow: 0 10px 25px rgba(255, 133, 161, 0.2) !important;
            transform: translateY(-2px);
        }

        .brand-logo-container {
            width: 110px;
            height: 110px;
            margin: 0 auto 2rem;
            background: white;
            border-radius: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 15px 35px rgba(255, 133, 161, 0.2);
            font-size: 3.5rem;
            transform: rotate(-5deg);
            animation: logoFloat 4s ease-in-out infinite alternate;
        }

        @keyframes logoFloat {
            from { transform: rotate(-5deg) translateY(0); }
            to { transform: rotate(5deg) translateY(-10px); }
        }

        /* Improved Particles */
        .particles-layer {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            pointer-events: none;
            z-index: 1;
        }

        .particle-item {
            position: absolute;
            will-change: transform, opacity;
            animation: floatAdvanced var(--duration) ease-in-out infinite;
            filter: drop-shadow(0 5px 10px rgba(0,0,0,0.1));
        }

        @keyframes floatAdvanced {
            0% { transform: translate(0, 0) rotate(0deg); opacity: 0; }
            10% { opacity: 0.8; }
            90% { opacity: 0.8; }
            100% { transform: translate(var(--moveX), var(--moveY)) rotate(var(--rotate)); opacity: 0; }
        }
    </style>
</head>
<body>

<div class="particles-layer" id="particlesLayer"></div>

<div class="login-wrapper">
    <div class="card login-card text-center border-0">
        <div class="brand-logo-container border-0 shadow-lg" style="background: white; border-radius: 50%; width: 120px; height: 120px;">
            <img src="https://cdn-icons-png.flaticon.com/512/1869/1869042.png" alt="Sweet POS Premium" style="width: 80%; height: auto;">
        </div>
        
        <h1 class="display-5 fw-bold mb-1" style="color: var(--luxury-dark); font-family: 'Playfair Display';">Sweet <span style="color: var(--bakery-pink);">POS</span></h1>
        <p class="text-muted fw-500 mb-5" style="letter-spacing: 2px; font-size: 0.85rem; text-transform: uppercase;">Experiencia Gourmet Digital</p>

        <?php if(isset($error)): ?>
            <div class="alert bg-danger bg-opacity-10 border-0 text-danger rounded-4 py-3 mb-4">
                <i class="bi bi-shield-lock-fill me-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/auth/authenticate" method="POST">
            <?= Csrf::input() ?>
            
            <div class="mb-4 text-start">
                <label class="form-label ms-3 small fw-bold text-uppercase opacity-50" style="letter-spacing: 1px;">Credenciales de acceso</label>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-transparent border-0 pe-0"><i class="bi bi-person fs-5" style="color: var(--bakery-pink);"></i></span>
                    <input type="text" class="form-control input-elegant px-4" id="usuario" name="usuario" required autofocus placeholder="Nombre de usuario">
                </div>
                
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 pe-0"><i class="bi bi-key fs-5" style="color: var(--bakery-pink);"></i></span>
                    <input type="password" class="form-control input-elegant px-4" id="password" name="password" required placeholder="Contraseña">
                </div>
            </div>

            <div class="d-grid gap-2 mt-5">
                <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-lg py-3 fw-bold fs-5 border-0">
                    INGRESAR AL PANEL <i class="bi bi-arrow-right-short ms-2"></i>
                </button>
            </div>
        </form>
        
        <div class="mt-5 text-muted small opacity-50 fw-500">
            &copy; <?= date('Y') ?> Sweet POS Luxury v2.5.0
        </div>
    </div>
</div>

<script>
    const layer = document.getElementById('particlesLayer');
    const emojis = ['🍪', '🍰', '🍓', '🍩', '🍫', '🧁', '✨', '💖'];
    
    function createParticle() {
        const p = document.createElement('div');
        p.className = 'particle-item';
        p.innerText = emojis[Math.floor(Math.random() * emojis.length)];
        
        const startX = Math.random() * 100;
        const startY = 100 + (Math.random() * 20);
        const duration = 10 + (Math.random() * 10);
        const size = 15 + (Math.random() * 25);
        
        // Final positions
        const moveX = (Math.random() - 0.5) * 40; // Horizontal drift
        const moveY = -120; // Move up
        const rotate = (Math.random() * 360) + 180;
        
        p.style.left = startX + 'vw';
        p.style.bottom = '-50px';
        p.style.fontSize = size + 'px';
        p.style.setProperty('--moveX', moveX + 'vw');
        p.style.setProperty('--moveY', moveY + 'vh');
        p.style.setProperty('--rotate', rotate + 'deg');
        p.style.setProperty('--duration', duration + 's');
        
        layer.appendChild(p);
        
        setTimeout(() => p.remove(), duration * 1000);
    }

    // Initial particles
    for(let i=0; i<15; i++) {
        setTimeout(createParticle, Math.random() * 5000);
    }
    
    // Continuous generation
    setInterval(createParticle, 800);
</script>

</body>
</html>

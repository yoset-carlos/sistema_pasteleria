<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de venta · MYN SYSTEMS</title>
    <script src="<?= BASE_URL ?>/assets/js/theme.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/theme.js') ?>"></script>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Quicksand:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        /* POS Specific Styles */
        body { overflow: hidden; }
        
        .pos-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid #EEE;
            height: 60px;
        }

        .cat-btn {
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(139, 69, 19, 0.15); /* Light chocolate border */
            background: white;
            color: var(--bakery-chocolate);
            white-space: nowrap;
            /* Using grid to stack text and pseudo-element perfectly */
            display: inline-grid;
            place-items: center;
            padding: 0 28px; 
            height: 44px;    
            min-width: 100px; 
            margin: 5px 0; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            font-size: 15px; 
            position: relative;
        }

        /* Pseudo-element stacks on top of text but is invisible */
        .cat-btn::after {
            content: attr(data-text);
            font-weight: 800;
            grid-area: 1/1; /* Stacked in the same grid cell as the text */
            visibility: hidden;
            pointer-events: none;
            user-select: none;
        }

        /* The text itself also needs to be in the same grid area */
        .cat-btn span {
            grid-area: 1/1;
        }
        
        .cat-btn:hover {
            transform: translateY(-3px);
            background: #fff;
            color: var(--bakery-pink);
            box-shadow: 0 6px 15px rgba(255, 182, 193, 0.3);
            border-color: var(--bakery-pink);
        }
        
        .cat-btn.active {
            font-weight: 800 !important; 
            background: var(--bakery-pink) !important;
            color: white !important;
            border-color: var(--bakery-pink) !important;
            box-shadow: 0 5px 15px rgba(255, 182, 193, 0.5) !important;
        }

        .categories-scroll {
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding: 20px 25px !important; /* Increased padding to give "air" to the first button's shadow */
            background: white;
            box-shadow: inset 0 -2px 10px rgba(0,0,0,0.02);
            display: flex;
            align-items: center; /* Ensure buttons don't stretch vertically */
        }
        .categories-scroll::-webkit-scrollbar {
            display: none;
        }

        /* Product Cards */
        .product-card {
            border-radius: 20px;
            border: 2px solid var(--bakery-pink); /* Pink Border */
            background: white;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(255, 182, 193, 0.3);
            border-color: var(--bakery-coral);
        }

        .circle-bg {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 120px;
            height: 120px;
            background: var(--bakery-lavender);
            border-radius: 50%;
            transform: translate(-50%, -50%) scale(0.8);
            z-index: 0;
            transition: transform 0.5s ease;
            opacity: 0.5;
        }

        .product-card:hover .circle-bg {
            transform: translate(-50%, -50%) scale(1.2) rotate(15deg);
        }

        .product-img-wrapper {
            position: relative;
            z-index: 1;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-img {
            max-height: 80px;
            transition: transform 0.3s ease;
        }
        
        .product-card:hover .product-img {
            transform: scale(1.1);
        }

        /* Cart Sidebar */
        .cart-sidebar {
            background: rgba(255, 255, 255, 0.85); /* Semi-transparent */
            backdrop-filter: blur(15px);
            border-left: 1px solid rgba(0,0,0,0.05);
        }

        /* Buttons */
        .btn-cobrar {
            background: linear-gradient(135deg, #FF9966 0%, #FF5E62 100%); /* Orange/Red default */
            border: none;
            color: white;
            font-weight: 700;
            border-radius: 20px;
        }
        
        .btn-mint-vibrant {
            background: linear-gradient(135deg, #00b09b, #96c93d) !important; /* Vibrant Mint */
            color: white !important;
            box-shadow: 0 4px 15px rgba(0, 176, 155, 0.4);
        }
        
        .btn-mint-vibrant:hover {
            transform: scale(1.02);
            box-shadow: 0 6px 20px rgba(0, 176, 155, 0.6);
        }
        
        /* Lucide Avatars y círculos estilizados */
        .product-img-wrapper {
            height: 64px !important;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .pos-avatar-circle {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.28s ease, filter 0.2s ease;
            position: relative;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        .product-card:hover .pos-avatar-circle {
            transform: scale(1.1) translateY(-2px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.14);
        }
        .pos-prod-lucide {
            width: 25px;
            height: 25px;
            stroke-width: 1.9;
            stroke: currentColor;
            display: block;
            transition: transform 0.25s ease;
        }
        .product-card:hover .pos-prod-lucide {
            transform: scale(1.08);
        }

        /* Paleta temática modo claro */
        .pos-avatar-circle.circle-amber   { background: rgba(244, 140, 6, 0.12); color: #d97706; border: 1.5px solid rgba(244, 140, 6, 0.26); }
        .pos-avatar-circle.circle-cyan    { background: rgba(14, 165, 233, 0.12); color: #0284c7; border: 1.5px solid rgba(14, 165, 233, 0.26); }
        .pos-avatar-circle.circle-rose    { background: rgba(244, 63, 94, 0.12); color: #e11d48; border: 1.5px solid rgba(244, 63, 94, 0.26); }
        .pos-avatar-circle.circle-emerald { background: rgba(16, 185, 129, 0.12); color: #059669; border: 1.5px solid rgba(16, 185, 129, 0.26); }
        .pos-avatar-circle.circle-red     { background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1.5px solid rgba(239, 68, 68, 0.26); }
        .pos-avatar-circle.circle-orange  { background: rgba(249, 115, 22, 0.12); color: #ea580c; border: 1.5px solid rgba(249, 115, 22, 0.26); }
        .pos-avatar-circle.circle-blue    { background: rgba(59, 130, 246, 0.12); color: #2563eb; border: 1.5px solid rgba(59, 130, 246, 0.26); }
        .pos-avatar-circle.circle-yellow  { background: rgba(234, 179, 8, 0.14); color: #b45309; border: 1.5px solid rgba(234, 179, 8, 0.28); }
        .pos-avatar-circle.circle-purple  { background: rgba(168, 85, 247, 0.12); color: #9333ea; border: 1.5px solid rgba(168, 85, 247, 0.26); }
        .pos-avatar-circle.circle-warm    { background: rgba(217, 119, 6, 0.12); color: #b45309; border: 1.5px solid rgba(217, 119, 6, 0.26); }
        .pos-avatar-circle.circle-slate   { background: rgba(100, 116, 139, 0.12); color: #475569; border: 1.5px solid rgba(100, 116, 139, 0.26); }

        /* Paleta temática modo oscuro (data-theme="dark") */
        html[data-theme="dark"] .pos-avatar-circle.circle-amber   { background: rgba(244, 140, 6, 0.18); color: #ffb74d; border: 1.5px solid rgba(244, 140, 6, 0.35); box-shadow: 0 0 14px rgba(244, 140, 6, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-cyan    { background: rgba(14, 165, 233, 0.18); color: #38bdf8; border: 1.5px solid rgba(14, 165, 233, 0.35); box-shadow: 0 0 14px rgba(14, 165, 233, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-rose    { background: rgba(244, 63, 94, 0.18); color: #fb7185; border: 1.5px solid rgba(244, 63, 94, 0.35); box-shadow: 0 0 14px rgba(244, 63, 94, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-emerald { background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1.5px solid rgba(16, 185, 129, 0.35); box-shadow: 0 0 14px rgba(16, 185, 129, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-red     { background: rgba(239, 68, 68, 0.18); color: #f87171; border: 1.5px solid rgba(239, 68, 68, 0.35); box-shadow: 0 0 14px rgba(239, 68, 68, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-orange  { background: rgba(249, 115, 22, 0.18); color: #fb923c; border: 1.5px solid rgba(249, 115, 22, 0.35); box-shadow: 0 0 14px rgba(249, 115, 22, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-blue    { background: rgba(59, 130, 246, 0.18); color: #60a5fa; border: 1.5px solid rgba(59, 130, 246, 0.35); box-shadow: 0 0 14px rgba(59, 130, 246, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-yellow  { background: rgba(234, 179, 8, 0.18); color: #facc15; border: 1.5px solid rgba(234, 179, 8, 0.35); box-shadow: 0 0 14px rgba(234, 179, 8, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-purple  { background: rgba(168, 85, 247, 0.18); color: #c084fc; border: 1.5px solid rgba(168, 85, 247, 0.35); box-shadow: 0 0 14px rgba(168, 85, 247, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-warm    { background: rgba(217, 119, 6, 0.18); color: #f59e0b; border: 1.5px solid rgba(217, 119, 6, 0.35); box-shadow: 0 0 14px rgba(217, 119, 6, 0.12); }
        html[data-theme="dark"] .pos-avatar-circle.circle-slate   { background: rgba(148, 163, 184, 0.16); color: #cbd5e1; border: 1.5px solid rgba(148, 163, 184, 0.3); box-shadow: 0 0 14px rgba(148, 163, 184, 0.08); }

        /* Categorías icons */
        .cat-btn {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .cat-lucide-icon {
            width: 15px;
            height: 15px;
            stroke-width: 2;
            flex: none;
        }

        /* Buscador Lucide */
        .search-wrapper { position: relative; }
        .search-lucide-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 17px;
            height: 17px;
            stroke-width: 2;
            color: var(--myn-muted);
            pointer-events: none;
        }

        /* Search Bar */
        .search-container {
            background: white;
            padding: 10px 20px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .search-wrapper {
            position: relative;
            max-width: 500px;
            margin: 0 auto;
        }
        .search-input {
            width: 100%;
            padding: 10px 20px 10px 45px;
            border-radius: 30px;
            border: 2px solid #f1f1f1;
            background: #fdfdfd;
            font-family: var(--font-body);
            transition: all 0.3s ease;
            outline: none;
        }
        .search-input:focus {
            border-color: var(--bakery-pink);
            background: #fff;
            box-shadow: 0 4px 12px rgba(255, 182, 193, 0.2);
        }
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--bakery-pink);
            font-size: 1.2rem;
        }

        /* Inline Price Editing Styles */
        .editable-price {
            cursor: pointer;
            padding: 2px 4px;
            border-radius: 4px;
            transition: background 0.2s;
            border-bottom: 1px dashed var(--bakery-pink);
        }
        .editable-price:hover {
            background: rgba(255, 182, 193, 0.1);
        }
        .input-precio-inline {
            width: 70px;
            border: 2px solid var(--bakery-pink);
            border-radius: 4px;
            padding: 2px 4px;
            font-weight: bold;
            text-align: right;
            outline: none;
        }

        /* Responsive Container Height */
        .pos-container {
            height: calc(100vh - 60px) !important;
        }
        @media (max-width: 767.98px) {
            .pos-container {
                height: 100vh !important;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/myn.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/myn.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/myn-pos.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/myn-pos.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/comanda.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/comanda.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/theme.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/theme.css') ?>">
</head>
<body class="bg-light">
<?php
$module = 'pos';
$submodule = '';
$role = (string)Session::get('user_role');
$userName = (string)Session::get('user_name');

function resolverIconoLucidePos($nombre, $catId) {
    $n = mb_strtolower(trim($nombre), 'UTF-8');

    // 1. Carnes, Bisteck, Lomo, Saltados, Parrilla (Alta prioridad: evita que 'bisteck al jugo' se confunda con jugo)
    if (str_contains($n, 'bisteck') || str_contains($n, 'bistec') || str_contains($n, 'carne') || str_contains($n, 'lomo') || str_contains($n, 'asado') || str_contains($n, 'churrasco') || str_contains($n, 'parrilla') || (str_contains($n, 'saltado') && !str_contains($n, 'pollo'))) {
        return ['icon' => 'beef', 'circle' => 'circle-red'];
    }
    // 2. Pollo, Aves, Milanesa
    if (str_contains($n, 'pollo') || str_contains($n, 'milanesa') || str_contains($n, 'alita') || str_contains($n, 'broaster') || str_contains($n, 'nugget')) {
        return ['icon' => 'drumstick', 'circle' => 'circle-orange'];
    }
    // 3. Pescados / Mariscos / Trucha
    if (str_contains($n, 'trucha') || str_contains($n, 'pescado') || str_contains($n, 'ceviche') || str_contains($n, 'marisco') || str_contains($n, 'chicharron de pescado')) {
        return ['icon' => 'fish', 'circle' => 'circle-blue'];
    }
    // 4. Sopas, caldos (ej: caldo de gallina)
    if (str_contains($n, 'sopa') || str_contains($n, 'caldo') || str_contains($n, 'crema') || str_contains($n, 'menestron') || str_contains($n, 'chupe')) {
        return ['icon' => 'soup', 'circle' => 'circle-emerald'];
    }
    // 5. Agua y botellas minerales
    if (str_contains($n, 'agua') || str_contains($n, 'cielo') || str_contains($n, 'loa') || str_contains($n, 'mineral') || str_contains($n, 'san mateo')) {
        return ['icon' => 'glass-water', 'circle' => 'circle-cyan'];
    }
    // 6. Jugos, gaseosas, refrescos, bebidas frías
    if (str_contains($n, 'jugo') || str_contains($n, 'gaseosa') || str_contains($n, 'refresco') || str_contains($n, 'chicha') || str_contains($n, 'limonada') || str_contains($n, 'maracuya') || str_contains($n, 'naranja') || str_contains($n, 'papaya') || str_contains($n, 'fresa') || str_contains($n, 'surtido') || str_contains($n, 'frugos') || str_contains($n, 'caribeño') || str_contains($n, 'caribeno') || str_contains($n, 'bebida')) {
        return ['icon' => 'cup-soda', 'circle' => 'circle-cyan'];
    }
    // 7. Cerveza / Licores
    if (str_contains($n, 'cerveza') || str_contains($n, 'pilsen') || str_contains($n, 'cusqueña') || str_contains($n, 'corona') || str_contains($n, 'cristal')) {
        return ['icon' => 'beer', 'circle' => 'circle-amber'];
    }
    if (str_contains($n, 'vino') || str_contains($n, 'pisco') || str_contains($n, 'trago') || str_contains($n, 'coctel') || str_contains($n, 'cocktail')) {
        return ['icon' => 'wine', 'circle' => 'circle-rose'];
    }
    // 8. Cafés, chocolates calientes, infusiones, té (usando palabra exacta para 'te')
    if (str_contains($n, 'cafe') || str_contains($n, 'café') || str_contains($n, 'capuchino') || str_contains($n, 'cappu') || str_contains($n, 'americano') || str_contains($n, 'espresso') || str_contains($n, 'moka') || str_contains($n, 'latte') || str_contains($n, 'chocolate') || str_contains($n, 'infusion') || str_contains($n, 'manzanilla') || str_contains($n, 'anis') || preg_match('/\b(te|té)\b/u', $n)) {
        return ['icon' => 'coffee', 'circle' => 'circle-amber'];
    }
    // 9. Platos principales / Almuerzo / Arroz / Chaufa / Tallarín
    if (str_contains($n, 'arroz') || str_contains($n, 'chaufa') || str_contains($n, 'cubana') || str_contains($n, 'almuerzo') || str_contains($n, 'segundo') || str_contains($n, 'menu') || str_contains($n, 'menú') || str_contains($n, 'tallarin') || str_contains($n, 'spaghetti') || str_contains($n, 'pasta')) {
        return ['icon' => 'utensils', 'circle' => 'circle-emerald'];
    }
    // 10. Huevos / Desayunos
    if (str_contains($n, 'huevo') || str_contains($n, 'omelette') || str_contains($n, 'desayuno') || str_contains($n, 'revuelto') || str_contains($n, 'frito')) {
        return ['icon' => 'egg-fried', 'circle' => 'circle-yellow'];
    }
    // 11. Sándwiches / Panes / Empanadas / Salteñas / Tostadas / Briosh
    if (str_contains($n, 'sandwich') || str_contains($n, 'sandwhich') || str_contains($n, 'pan') || str_contains($n, 'bocadillo') || str_contains($n, 'empanada') || str_contains($n, 'salteña') || str_contains($n, 'saltena') || str_contains($n, 'tostada') || str_contains($n, 'hamburguesa') || str_contains($n, 'croissant') || str_contains($n, 'briosh') || str_contains($n, 'brioche')) {
        return ['icon' => 'sandwich', 'circle' => 'circle-warm'];
    }
    // 12. Tortas enteras / Cakes
    if (str_contains($n, 'torta') || str_contains($n, '3 leches') || str_contains($n, 'tres leches') || str_contains($n, 'peppa') || str_contains($n, 'selva') || str_contains($n, 'keke') || str_contains($n, 'vainilla') || str_contains($n, 'afrutad') || (str_contains($n, 'cake') && !str_contains($n, 'slice'))) {
        return ['icon' => 'cake', 'circle' => 'circle-rose'];
    }
    // 13. Tajadas / Pasteles / Tartaletas / Postres
    if (str_contains($n, 'tajada') || str_contains($n, 'pastel') || str_contains($n, 'pie') || str_contains($n, 'tartaleta') || str_contains($n, 'pudin') || str_contains($n, 'flan') || str_contains($n, 'suspiro') || str_contains($n, 'struden') || str_contains($n, 'porcion') || str_contains($n, 'porción')) {
        return ['icon' => 'cake-slice', 'circle' => 'circle-rose'];
    }
    // 14. Galletas / Alfajores / Dulces
    if (str_contains($n, 'alfajor') || str_contains($n, 'galleta') || str_contains($n, 'cookie') || str_contains($n, 'brownie') || str_contains($n, 'dulce') || str_contains($n, 'bocadito') || str_contains($n, 'qq')) {
        return ['icon' => 'cookie', 'circle' => 'circle-purple'];
    }
    // 15. Ensaladas
    if (str_contains($n, 'ensalada') || str_contains($n, 'vegetal') || str_contains($n, 'palta')) {
        return ['icon' => 'salad', 'circle' => 'circle-emerald'];
    }
    // 16. Empaques / Extras / Servicios
    if (str_contains($n, 'taper') || str_contains($n, 'vaso') || str_contains($n, 'vela') || str_contains($n, 'bolsa') || str_contains($n, 'descartable') || str_contains($n, 'baño') || str_contains($n, 'caja')) {
        return ['icon' => 'package', 'circle' => 'circle-slate'];
    }

    // Por categoría si no coincide con las palabras clave
    return match ((int)$catId) {
        1 => ['icon' => 'cake', 'circle' => 'circle-rose'],
        2 => ['icon' => 'utensils', 'circle' => 'circle-emerald'],
        3 => ['icon' => 'coffee', 'circle' => 'circle-amber'],
        4 => ['icon' => 'cake-slice', 'circle' => 'circle-rose'],
        6 => ['icon' => 'cup-soda', 'circle' => 'circle-cyan'],
        8 => ['icon' => 'egg-fried', 'circle' => 'circle-yellow'],
        11 => ['icon' => 'sparkles', 'circle' => 'circle-slate'],
        default => ['icon' => 'utensils', 'circle' => 'circle-amber']
    };
}
?>
<div class="myn-app myn-app--pos" id="mynApp">
    <div class="myn-overlay" data-sidebar-close></div>
    <?php require APP_PATH . '/views/layouts/myn_sidebar.php'; ?>
    <main class="myn-main myn-main--pos">
        <header class="myn-topbar myn-pos-topbar">
            <button class="myn-icon-button myn-sidebar-toggle d-none d-lg-inline-grid" type="button" data-sidebar-toggle aria-controls="mynSidebar" aria-label="Contraer menú" title="Contraer menú" aria-expanded="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="3" width="19" height="18" rx="2"/><path d="M7.5 3v18M15 8l-4 4 4 4"/></svg></button>
            <button class="myn-icon-button d-lg-none" type="button" data-sidebar-open aria-controls="mynSidebar" aria-label="Abrir menú" aria-expanded="false"><i class="bi bi-list" aria-hidden="true"></i></button>
            <div class="myn-breadcrumb"><span>MYN</span><i class="bi bi-chevron-right" aria-hidden="true"></i><strong>Punto de venta</strong></div>
            <?php if ($mesa_id): ?><span class="myn-pos-table">Mesa: <?= htmlspecialchars((string)$mesa_nombre, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            <div class="myn-pos-toolbar">
                <button class="btn btn-sm btn-outline-secondary" type="button" onclick="abrirModalCategorias()" aria-label="Categorías" title="Categorías"><i class="bi bi-tags" aria-hidden="true"></i><span class="d-none d-xl-inline">Categorías</span></button>
                <a href="<?= BASE_URL ?>/mesas" class="btn btn-sm btn-outline-secondary" aria-label="Mesas" title="Mesas"><i class="bi bi-grid-3x3" aria-hidden="true"></i><span class="d-none d-xl-inline">Mesas</span></a>
                <button class="btn btn-sm btn-outline-secondary" type="button" onclick="reimprimirUltimo()" aria-label="Último ticket" title="Último ticket"><i class="bi bi-printer" aria-hidden="true"></i><span class="d-none d-xl-inline">Último ticket</span></button>
            </div>
            <button class="myn-icon-button myn-theme-toggle" type="button" data-theme-toggle aria-label="Usar tema claro" title="Usar tema claro"><i class="bi bi-sun" aria-hidden="true"></i></button>
        </header>

<div class="container-fluid pos-container myn-pos-container pb-5">
    <div class="row h-100">
        
        <!-- COLUMNA IZQUIERDA: PRODUCTOS -->
        <div id="panelProductos" class="col-md-7 col-lg-8 h-100 d-flex flex-column p-0">
            <!-- Categorías -->
            <!-- Categorías -->
            <div class="categories-scroll p-3 d-flex flex-nowrap overflow-auto gap-2 border-bottom" style="background: rgba(255,255,255,0.5);">
                <button class="btn cat-btn active" data-id="all" onclick="filtrarProductos('all')" data-text="Todo">
                    <i data-lucide="layout-grid" class="cat-lucide-icon"></i>
                    <span>Todo</span>
                </button>
                <?php foreach($categorias as $cat): ?>
                    <?php 
                        $cn = mb_strtolower($cat->nombre, 'UTF-8');
                        $catIcon = 'tag';
                        if (str_contains($cn, 'cafe') || str_contains($cn, 'café')) $catIcon = 'coffee';
                        elseif (str_contains($cn, 'desayuno')) $catIcon = 'egg-fried';
                        elseif (str_contains($cn, 'extra')) $catIcon = 'sparkles';
                        elseif (str_contains($cn, 'jugo') || str_contains($cn, 'bebida')) $catIcon = 'cup-soda';
                        elseif (str_contains($cn, 'menu') || str_contains($cn, 'menú')) $catIcon = 'utensils';
                        elseif (str_contains($cn, 'pastel')) $catIcon = 'cake-slice';
                        elseif (str_contains($cn, 'torta')) $catIcon = 'cake';
                    ?>
                    <button class="btn cat-btn" 
                            data-id="<?= $cat->id ?>" 
                            onclick="filtrarProductos(<?= $cat->id ?>)"
                            data-text="<?= htmlspecialchars((string)$cat->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <i data-lucide="<?= $catIcon ?>" class="cat-lucide-icon"></i>
                        <span><?= htmlspecialchars((string)$cat->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <!-- Buscador de Productos -->
            <div class="search-container">
                <div class="d-flex gap-2 align-items-center">
                    <div class="search-wrapper flex-grow-1">
                        <i data-lucide="search" class="search-lucide-icon"></i>
                        <input type="search" id="txtBuscarProducto" class="search-input" placeholder="Buscar producto..." aria-label="Buscar producto" oninput="filtrarGeneral()">
                    </div>
                </div>
            </div>
            
            <!-- Grid Productos -->
            <div class="products-grid p-4 overflow-auto flex-grow-1" style="background: var(--bakery-bg); padding-bottom: 80px !important;"> <!-- Added padding-bottom for mobile bar -->
                <p id="productosSinResultados" class="myn-pos-empty" role="status" hidden>No se encontraron productos. Prueba otra búsqueda o categoría.</p>
                <div class="row g-3" id="gridProductos">
                    <?php foreach($productos as $prod): ?>
                        <?php 
                            $theme = resolverIconoLucidePos($prod->nombre, $prod->categoria_id);
                            $isOutOfStock = ($prod->control_stock === 'MANUAL' && $prod->stock_actual <= 0);
                        ?>
                        <div class="col-6 col-md-4 col-xl-3 prod-card-container" data-cat="<?= $prod->categoria_id ?>">
                            <div class="card h-100 product-card shadow-sm <?= $isOutOfStock ? 'opacity-50' : '' ?>" 
                                 onclick="<?= $isOutOfStock ? 'return false;' : "agregarPorId({$prod->id})" ?>"
                                 style="<?= $isOutOfStock ? 'cursor: not-allowed; filter: grayscale(1);' : '' ?>">
                                <div class="card-body p-2 text-center d-flex flex-column">
                                    <?php if($isOutOfStock): ?>
                                        <div class="position-absolute top-50 start-50 translate-middle badge bg-danger fs-5 z-3 shadow">
                                            AGOTADO
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="product-img-wrapper mb-2">
                                        <?php if($prod->imagen): ?>
                                            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($prod->imagen, ENT_QUOTES) ?>" class="product-img" alt="">
                                        <?php else: ?>
                                            <div class="pos-avatar-circle <?= $theme['circle'] ?>">
                                                <i data-lucide="<?= $theme['icon'] ?>" class="pos-prod-lucide"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <h6 class="fw-bold mb-0 text-truncate" style="color: var(--bakery-coffee);"><?= htmlspecialchars((string)$prod->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h6>
                                    <small class="text-muted text-truncate mb-2"><?= htmlspecialchars((string)($prod->descripcion ?? 'Delicioso'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small>
                                    <div class="mt-auto">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2 fw-bold fs-6">
                                            S/ <?= number_format($prod->precio_venta, 2) ?>
                                        </span>
                                        <?php if ($prod->control_stock === 'MANUAL'): ?>
                                            <br><small class="<?= $prod->stock_actual <= 5 ? 'text-danger fw-bold' : 'text-muted' ?>" style="font-size: 0.7rem;">Stock: <?= floatval($prod->stock_actual) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: CARRITO -->
        <div id="panelCarrito" class="col-md-5 col-lg-4 h-100 d-flex flex-column cart-sidebar shadow-lg p-0 d-none d-md-flex">
            
            <div class="p-3 border-bottom bg-white">
                <div class="myn-cart-heading">
                    <div class="d-flex align-items-center gap-2">
                        <button class="myn-icon-button d-md-none" type="button" onclick="mostrarProductosMobile()" aria-label="Volver a productos"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                        <i class="bi bi-bag-check" aria-hidden="true"></i>
                        <strong>Carrito</strong>
                    </div>
                    <span id="cartItemCount" aria-live="polite">0 productos</span>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <!-- Selector Tipo Comprobante -->
                    <div class="btn-group w-100 shadow-sm" role="group">
                        <input type="radio" class="btn-check" name="tipoComprobante" id="btnRadioTicket" autocomplete="off" value="TICKET" checked onchange="cambiarTipoComprobante()">
                        <label class="btn btn-outline-secondary btn-sm" for="btnRadioTicket">TICKET</label>

                        <input type="radio" class="btn-check" name="tipoComprobante" id="btnRadioBoleta" autocomplete="off" value="BOLETA" onchange="cambiarTipoComprobante()">
                        <label class="btn btn-outline-secondary btn-sm" for="btnRadioBoleta">BOLETA</label>

                        <input type="radio" class="btn-check" name="tipoComprobante" id="btnRadioFactura" autocomplete="off" value="FACTURA" onchange="cambiarTipoComprobante()">
                        <label class="btn btn-outline-secondary btn-sm" for="btnRadioFactura">FACTURA</label>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <!-- Input DNI/RUC -->
                    <div class="input-group" style="width: 79%; min-width: 200px;">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-card-heading text-muted"></i></span>
                        <input type="tel" class="form-control ps-0" placeholder="DNI/RUC" aria-label="DNI o RUC del cliente" id="clienteDocumento" maxlength="11" oninput="validarLongitudDoc(this.value)">
                        <span class="input-group-text bg-transparent border-start-0 d-none" id="spinnerSearchWrap">
                            <span class="spinner-border spinner-border-sm text-primary" id="spinnerSearch" role="status"></span>
                        </span>
                    </div>

                    <!-- Input Nombre -->
                    <div class="input-group flex-grow-1">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-person text-primary"></i></span>
                        <input type="text" class="form-control border-start-0" placeholder="Cliente General" aria-label="Nombre del cliente" id="clienteNombre">
                    </div>
                </div>
                <div id="bloqueClienteDireccion" class="mt-2 d-none">
                    <label for="clienteDireccion" class="form-label mb-1">Dirección del cliente <span class="text-muted">(opcional)</span></label>
                    <input type="text" class="form-control form-control-sm" id="clienteDireccion" maxlength="255" autocomplete="street-address">
                </div>
                <div id="msgCliente" class="small mt-1 d-none" role="status" aria-live="polite"></div>

                <div id="bloqueSerieCorrelativo" class="d-none mt-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-12">
                            <input type="text" class="form-control form-control-sm font-mono text-uppercase" id="selectSerie" list="listaSeries" placeholder="Serie" maxlength="4">
                            <datalist id="listaSeries">
                                <option value="BP01">
                                <option value="FP01">
                            </datalist>
                            <input type="hidden" id="inputCorrelativo">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista Items -->
            <div class="cart-items flex-grow-1 overflow-auto p-0">
                <table class="table table-hover mb-0" style="font-size: 0.9rem;">
                    <thead class="bg-light sticky-top" style="z-index: 5;">
                        <tr>
                            <th class="ps-3 border-0 text-muted">Producto</th>
                            <th class="text-center border-0 text-muted">Cant</th>
                            <th class="text-end border-0 text-muted">Total</th>
                            <th class="border-0"></th>
                        </tr>
                    </thead>
                    <tbody id="cartBody" class="bg-transparent">
                        <!-- Items JS -->
                    </tbody>
                </table>
            </div>

            <!-- Totales -->
            <div class="cart-totals p-4 bg-white border-top shadow-up" style="border-radius: 30px 30px 0 0; z-index: 10;">
                <div class="d-flex justify-content-between mb-2 text-muted">
                    <span>Importe de productos:</span>
                    <span class="fw-bold" id="cartSubtotal">S/ 0.00</span>
                </div>
                <!--
                <div class="d-flex justify-content-between mb-2 text-muted">
                    <span>IGV:</span>
                    <span class="fw-bold" id="lblIgv">S/ 0.00</span>
                </div>
                -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fs-4 fw-bold text-dark">Total</span>
                    <span class="fs-2 fw-bold text-primary" id="cartTotal" style="color: var(--bakery-chocolate) !important;">S/ 0.00</span>
                    <span id="cartTotalFinal" class="d-none">0.00</span>
                </div>
                
                <div class="row g-2">
                    <div class="col-4">
                        <button class="btn btn-outline-danger w-100 py-3 rounded-4" onclick="limpiarCarrito()" aria-label="Vaciar carrito" title="Vaciar carrito">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="col-8">
                        <?php 
                            $modoCobro = isset($_GET['mode']) && $_GET['mode'] === 'cobro';
                        ?>
                        <?php if($mesa_id && !$modoCobro): ?>
                            <div class="d-flex gap-2">
                                <button class="btn btn-primary w-50 py-3 rounded-4" onclick="enviarPedidoMesa()">
                                    Pedido
                                </button>
                                <button class="btn btn-mint-vibrant w-50 py-3 rounded-4" onclick="pagar(true)">
                                    Cobrar
                                </button>
                            </div>
                        <?php else: ?>
                            <button class="btn btn-mint-vibrant w-100 py-3 rounded-4 fs-5 fw-bold" onclick="pagar()">
                                <i class="bi bi-check-circle-fill me-2"></i> COBRAR
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    </main>
</div>

<!-- Mobile Bottom Bar -->
<div id="mobileBottomBar" class="d-md-none fixed-bottom bg-white border-top p-3 shadow-lg d-flex justify-content-between align-items-center" style="z-index: 1050; padding-bottom: 20px !important;">
    <div class="d-flex flex-column">
        <small class="text-muted" style="font-size: 0.75rem;">Total Estimado</small>
        <span class="fs-4 fw-bold text-primary" id="mobileTotal" style="color: var(--bakery-chocolate) !important;">S/ 0.00</span>
    </div>
    <button class="btn btn-dark rounded-pill px-4 py-2 shadow-sm d-flex align-items-center gap-2" type="button" onclick="mostrarCarritoMobile()" aria-label="Ver carrito">
        <i class="bi bi-bag-check" aria-hidden="true"></i>
        <span>Ver carrito</span>
        <span class="badge bg-white text-dark rounded-pill" id="mobileCount">0</span>
    </button>
</div>

<!-- Modal Categorias (Igual que antes, pero styled) -->
<div class="modal fade" id="modalCategorias" tabindex="-1">
  <div class="modal-dialog glass-card">
    <div class="modal-content border-0 bg-transparent">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold">Categorías</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body bg-white rounded-3 shadow-sm mx-3 mb-3">
         <!-- Existing Form logic... reused simplificado -->
         <p class="text-muted small">Gestión rápida de categorías...</p>
         <!-- (Mantengo la funcionalidad original simplificada visualmente) -->
         <ul class="list-group list-group-flush" id="listaCategorias"></ul>
      </div>
    </div>
  </div>
</div>

<!-- Modal Pago -->
<div class="modal fade" id="modalPago" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden" style="background: #f8f9fa;">
      <!-- Header CAJA -->
      <div class="modal-header border-0 py-3" style="background: white;">
        <h6 class="modal-title text-warning d-flex align-items-center gap-2" style="font-weight: 600;">
          <i class="bi bi-wallet2" style="font-size: 1.2rem;"></i> CAJA
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      
      <!-- Body -->
      <div class="modal-body p-4">
        <!-- Total Amount - Large Display -->
        <div class="text-center mb-2">
            <small class="text-muted d-block" style="font-size: 0.75rem; letter-spacing: 2px;">S/</small>
            <h1 class="fw-bold mb-0" id="modalTotalPagar" style="font-size: 2.8rem; line-height: 1; color: #212529;">35.00</h1>
            <p class="text-muted text-uppercase mt-2" style="font-size: 0.75rem; letter-spacing: 1.5px; font-weight: 300;">TOTAL A PAGAR</p>
        </div>

        <!-- Efectivo Recibido Section -->
        <div class="mb-3">
            <label class="form-label text-uppercase fw-bold mb-2" style="font-size: 0.7rem; color: #9e9e9e; letter-spacing: 0.5px;">
                <i class="bi bi-cash-coin"></i> EFECTIVO RECIBIDO
            </label>
            <div class="input-group mb-2">
                <input type="number" class="form-control border-0 bg-white shadow-sm" 
                       id="txtEfectivoRecibido" placeholder="0.00" 
                       style="font-size: 1.3rem; font-weight: 400; text-align: center; color: #424242; padding: 12px;"
                       oninput="calcularVueltoNuevo()">
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill py-2" onclick="setMonto(40)" style="border-radius: 10px; font-weight: 600;">S/ 40</button>
                <button class="btn btn-outline-secondary flex-fill py-2" onclick="setMonto(50)" style="border-radius: 10px; font-weight: 600;">S/ 50</button>
                <button class="btn btn-warning text-white flex-fill py-2" onclick="setMontoExacto()" style="border-radius: 10px; font-weight: 600;">Exacto</button>
            </div>
        </div>

        <!-- Yape Section -->
        <div class="mb-3">
            <label class="form-label text-uppercase fw-bold mb-2" style="font-size: 0.7rem; color: #9e9e9e; letter-spacing: 0.5px;">
                <i class="bi bi-phone"></i> YAPE
            </label>
            <div class="input-group">
                <input type="number" class="form-control border-0 bg-white shadow-sm" 
                       id="txtYape" placeholder="0.00" 
                       style="font-size: 1.3rem; font-weight: 400; text-align: center; color: #424242; padding: 12px;"
                       oninput="calcularVueltoNuevo()">
                <button class="btn" style="background: transparent; border: none;">
                    <i class="bi bi-arrow-up-circle" style="font-size: 1.5rem; color: #bdbdbd;"></i>
                </button>
            </div>
        </div>

        <!-- Faltante/Vuelto -->
        <div class="d-flex justify-content-between align-items-center py-3 mb-3">
            <span class="text-uppercase fw-bold" style="font-size: 0.8rem; letter-spacing: 0.5px; color: #757575;">FALTANTE</span>
            <span class="fw-bold" id="lblFaltante" style="font-size: 1.4rem; color: #f44336;">S/ 35.00</span>
        </div>

        <!-- Confirm Button -->
        <button class="btn w-100 btn-lg py-3 fw-bold text-white shadow-sm" 
                id="btnConfirmarVenta" 
                onclick="finalizarVentaNuevo()" 
                style="background: linear-gradient(135deg, #66bb6a 0%, #43a047 100%); border-radius: 15px; font-size: 1.1rem; letter-spacing: 0.5px;"
                disabled>
            RESOLVER PENDIENTES
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Selección Menú -->
<div class="modal fade" id="modalMenuSeleccion" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 20px;">
            <div class="modal-header border-0 text-white" style="background-color: #0d6efd; padding-bottom: 25px;">
                <h5 class="modal-title fw-bold">Armar Menú</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                <div class="position-absolute bottom-0 start-0 w-100" style="height: 5px; background-color: #ffc107; margin-bottom: 5px; width: 40% !important; margin-left: 5%; border-radius: 5px;" id="menuProgressBar"></div>
                <small class="position-absolute bottom-0 end-0 me-3 mb-1 text-white-50" style="font-size: 0.8rem;" id="lblPasoIndicador">Paso 1 de 3</small>
            </div>
            <div class="modal-body p-0">
                <div class="p-3 bg-white border-bottom">
                    <div id="lblResumenMenu" class="fw-bold text-primary" style="font-size: 1.1rem;">Seleccionando...</div>
                </div>

                <div class="p-4 bg-light" style="min-height: 400px;">

                    <!-- NUEVO: Paso Elección Básica (SOPA O ENTRADA) -->
                    <div id="pasoEleccionBasica" class="step-container d-none text-center">
                        <h5 class="fw-bold mb-4" style="color: #0d6efd;"><i class="bi bi-question-circle"></i> ¿Qué desea como acompañamiento?</h5>
                        <div class="d-grid gap-3">
                            <button class="btn btn-white border shadow-sm py-4 px-4 d-flex align-items-center rounded-pill mb-2" onclick="seleccionarOpcion('SOPA', 'SOPA')">
                                <i class="bi bi-cup-hot fs-2 me-4" aria-hidden="true"></i>
                                <div class="text-start">
                                    <div class="fs-4 fw-bold text-primary">SOPA</div>
                                    <small class="text-muted text-uppercase">Seleccionar sopa del día</small>
                                </div>
                            </button>
                            <button class="btn btn-white border shadow-sm py-4 px-4 d-flex align-items-center rounded-pill" onclick="seleccionarOpcion('ENTRADA', 'ENTRADA')">
                                <i class="bi bi-basket-fill fs-2 me-4" aria-hidden="true"></i>
                                <div class="text-start">
                                    <div class="fs-4 fw-bold text-primary">ENTRADA</div>
                                    <small class="text-muted text-uppercase">Seleccionar entrada de la casa</small>
                                </div>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Paso 0: Dashboard de Categorías (MENU COMPLETO) -->
                    <div id="pasoSelector" class="step-container d-none text-center">
                        <h5 class="fw-bold mb-4" style="color: #2e7d32;" id="dashTitle"><i class="bi bi-list-check"></i> Arme su Menú</h5>
                        <div class="d-grid gap-3">
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" onclick="abrirSopasDashboard()">
                                <i class="bi bi-cup-hot fs-4 me-3" aria-hidden="true"></i>
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary text-uppercase">Sopa</div>
                                    <small class="text-muted" id="resumenSopa">Sin elegir</small>
                                </div>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </button>
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" onclick="seleccionarOpcion('ENTRADA', (seleccionMenu.entrada === 'ENTRADA' ? 'SIN ENTRADA' : 'ENTRADA'))">
                                <i class="bi bi-basket-fill fs-4 me-3" aria-hidden="true"></i>
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary">ENTRADA</div>
                                    <small class="text-muted" id="resumenEntrada">Ninguno</small>
                                </div>
                            </button>
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" onclick="mostrarPaso(2)">
                                <i class="bi bi-egg-fried fs-4 me-3" aria-hidden="true"></i>
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary text-uppercase">Segundos</div>
                                    <small class="text-muted" id="resumenSegundo">Sin elegir</small>
                                </div>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </button>
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" id="btnCaterogiaBebida" onclick="mostrarPaso(3)">
                                <i class="bi bi-cup-straw fs-4 me-3" aria-hidden="true"></i>
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary">BEBIDAS</div>
                                    <small class="text-muted" id="resumenRefresco">Sin elegir</small>
                                </div>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </button>
                        </div>
                        <div class="mt-4 pt-4 border-top">
                            <button class="btn btn-success btn-lg w-100 rounded-pill fw-bold shadow-sm" id="btnFinalizarMenu" onclick="cerrarModalYAgregar()" disabled>
                                <i class="bi bi-check-circle me-2"></i> LISTO / AGREGAR
                            </button>
                        </div>
                    </div>
                    <div id="pasoSopa" class="step-container d-none">
                        <h5 class="fw-bold mb-4" style="color: #0d6efd;"><i class="bi bi-cup-hot"></i> Elija la Sopa</h5>
                        <div class="d-grid gap-2 mb-3">
                            <button class="btn btn-white border shadow-sm w-100 py-3 mb-2 rounded-pill text-start ps-4 fw-bold text-uppercase" style="color: #444;" onclick="seleccionarOpcion('SOPA', 'SIN SOPA')">
                                <span class="me-2 fs-5"><i class="bi bi-x-circle text-danger"></i></span> SIN SOPA
                            </button>
                        </div>
                        <div class="d-grid gap-2" id="gridSopas"></div>
                    </div>

                    <!-- Paso 1.5: Entrada -->
                    <div id="pasoEntrada" class="step-container d-none">
                        <h5 class="fw-bold mb-4" style="color: #0d6efd;"><i class="bi bi-basket-fill" aria-hidden="true"></i> Elija la Entrada / Otro</h5>
                        <div class="d-grid gap-2 mb-3">
                            <button class="btn btn-white border shadow-sm w-100 py-3 mb-2 rounded-pill text-start ps-4 fw-bold text-uppercase" style="color: #444;" onclick="seleccionarOpcion('ENTRADA', 'SIN ENTRADA')">
                                <span class="me-2 fs-5"><i class="bi bi-x-circle text-danger"></i></span> SIN ENTRADA
                            </button>
                        </div>
                        <div class="d-grid gap-2" id="gridEntradas"></div>
                    </div>

                    <!-- Paso 2: Segundo -->
                    <div id="pasoSegundo" class="step-container d-none">
                        <h5 class="fw-bold mb-4" style="color: #2e7d32;"><i class="bi bi-flower1"></i> Elija el Segundo</h5>
                        <div class="d-grid gap-2" id="gridSegundos"></div>
                    </div>

                    <!-- Paso 3: Bebida -->
                    <div id="pasoRefresco" class="step-container d-none">
                        <h5 class="fw-bold mb-4" style="color: #0d6efd;"><i class="bi bi-cup-straw"></i> ¿Qué bebida prefiere?</h5>
                        <div class="d-grid gap-2" id="gridRefrescos"></div>
                        <div class="mt-3 text-center">
                            <button class="btn btn-sm btn-link text-muted" onclick="seleccionarOpcion('REFRESCO', 'SIN BEBIDA')">Sin Bebida</button>
                        </div>
                    </div>

                    <!-- Paso Desayuno -->
                    <div id="pasoDesayuno" class="step-container d-none">
                        <h5 class="mb-3 text-center"><i class="bi bi-cup-hot" aria-hidden="true"></i> Opciones de Desayuno</h5>
                        <div class="d-grid gap-2" id="gridDesayunos"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Visor posterior a la venta: el usuario decide qué documento imprimir -->
<div class="modal fade" id="modalComprobanteVenta" tabindex="-1" aria-labelledby="tituloComprobanteVenta" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-comprobante">
        <div class="modal-content comprobante-modal-content">
            <header class="comprobante-modal-header">
                <div class="min-w-0">
                    <h2 class="comprobante-modal-title" id="tituloComprobanteVenta">Comprobante de venta</h2>
                    <p class="comprobante-modal-status mb-0" id="estadoComprobanteVenta" aria-live="polite">Preparando comprobante</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </header>

            <div class="comprobante-preview-stage" id="contenedorComprobanteVenta">
                <div class="comprobante-preview-loading" id="cargandoComprobanteVenta" role="status">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Preparando vista del comprobante...</span>
                </div>
                <iframe
                    class="comprobante-preview-frame d-none"
                    id="visorComprobanteVenta"
                    title="Vista previa del comprobante de venta">
                </iframe>
                <div class="comprobante-preview-error d-none" id="errorComprobanteVenta" role="alert">
                    <i class="bi bi-file-earmark-x" aria-hidden="true"></i>
                    <h3>No se pudo mostrar el comprobante</h3>
                    <p id="mensajeErrorComprobanteVenta">Revisa el estado de la emisión en Facturación SUNAT.</p>
                </div>
            </div>

            <footer class="comprobante-modal-actions">
                <button type="button" class="btn btn-primary comprobante-action-primary" id="btnImprimirComprobanteVenta" onclick="imprimirComprobanteVentaActual()" disabled>
                    <i class="bi bi-printer" aria-hidden="true"></i>
                    <span id="textoBtnImprimirComprobante">Imprimir comprobante</span>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="btnImprimirComandaVenta" onclick="imprimirComandaVentaActual()">
                    <i class="bi bi-receipt-cutoff" aria-hidden="true"></i>
                    <span>Imprimir comanda</span>
                </button>
            </footer>
        </div>
    </div>
</div>

<div id="zonaImpresionComanda" class="comanda-print-zone" aria-hidden="true"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/lucide.min.js"></script>
<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/main.js') ?>"></script>
<script>
    const BASE_URL = '<?= BASE_URL ?>';
    const POS_CAN_EDIT_PRICE = <?= Session::get('user_role') === 'ADMIN' ? 'true' : 'false' ?>;
    const POS_CSRF_TOKEN = '<?= Csrf::getToken() ?>';
    const MESA_ID = '<?= $mesa_id ?>';
    // Global Products for JS lookup to avoid HTML Attribute encoding issues
    const POS_PRODUCTS = <?= json_encode($productos, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?: '[]' ?>;

    // Opciones del Menú del Día (Dinámicas desde DB)
    const menuOptions = <?= json_encode($menu_options, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?: '{}' ?>;

    // Próximos correlativos por serie
    const NEXT_CORR_BP01 = '<?= $nextCorrBP01 ?? "00000001" ?>';
    const NEXT_CORR_FP01 = '<?= $nextCorrFP01 ?? "00000001" ?>';
</script>
<script src="<?= BASE_URL ?>/assets/js/comanda-print.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/comanda-print.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/pos.js?v=<?= microtime(true) ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            lucide.createIcons();
        }
    });
</script>
</body>
</html>

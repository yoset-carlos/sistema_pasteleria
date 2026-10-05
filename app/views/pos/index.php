<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>POS - Sweet POS</title>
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
        
        /* Auto Colors for Categories */
        .circle-orange { background: #FFE0B2; }
        .circle-pink { background: #F8BBD0; }
        .circle-green { background: #C8E6C9; }
        .circle-blue { background: #BBDEFB; }
        .circle-brown { background: #D7CCC8; }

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
</head>
<body class="bg-light">

<!-- Header -->
<nav class="navbar pos-header px-3 d-none d-md-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
        <a class="btn btn-outline-secondary rounded-pill btn-sm" href="<?= BASE_URL ?>/dashboard">
            <i class="bi bi-arrow-left"></i> <span class="d-none d-md-inline">Salir</span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <img src="https://cdn-icons-png.flaticon.com/512/1869/1869042.png" alt="Logo" class="shadow-sm rounded-circle bg-white p-1" style="width: 35px; height: 35px; border: 1px solid var(--bakery-pink);">
            <div class="d-none d-md-flex flex-column">
                 <span class="fw-bold fs-6" style="color: var(--bakery-chocolate);">Caja: <?= $user_name ?></span>
                 <?php if($mesa_id): ?>
                    <span class="badge bg-warning text-dark" style="font-size: 0.7rem;">Mesa: <?= $mesa_nombre ?></span>
                 <?php else: ?>
                    <small class="text-muted" style="font-size: 0.7rem;">Venta Rápida</small>
                 <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="d-flex gap-2">
        <button class="btn btn-sm btn-outline-info rounded-pill" onclick="abrirModalCategorias()"><i class="bi bi-tag-fill"></i> Cats</button>
        <a href="<?= BASE_URL ?>/mesas" class="btn btn-sm btn-outline-primary rounded-pill"><i class="bi bi-grid-3x3"></i> Mesas</a>
        <button class="btn btn-sm btn-warning rounded-pill text-white" onclick="reimprimirUltimo()"><i class="bi bi-printer"></i> Ticket</button>
    </div>
</nav>

<div class="container-fluid pos-container pb-5">
    <div class="row h-100">
        
        <!-- COLUMNA IZQUIERDA: PRODUCTOS -->
        <div id="panelProductos" class="col-md-7 col-lg-8 h-100 d-flex flex-column p-0">
            <!-- Categorías -->
            <div class="categories-scroll p-3 d-flex flex-nowrap overflow-auto gap-2 border-bottom" style="background: rgba(255,255,255,0.5);">
                <button class="btn cat-btn active" data-id="all" onclick="filtrarProductos('all')" data-text="Todo"><span>Todo</span></button>
                <?php foreach($categorias as $cat): ?>
                    <button class="btn cat-btn" 
                            data-id="<?= $cat->id ?>" 
                            onclick="filtrarProductos(<?= $cat->id ?>)"
                            data-text="<?= $cat->nombre ?>">
                        <span><?= $cat->nombre ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <!-- Buscador de Productos -->
            <div class="search-container">
                <div class="d-flex gap-2 align-items-center">
                    <!-- Mobile Exit Button -->
                    <a href="<?= BASE_URL ?>/dashboard" class="btn btn-outline-secondary rounded-circle d-md-none flex-shrink-0" style="width: 42px; height: 42px; display: grid; place-items: center;">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    
                    <div class="search-wrapper flex-grow-1">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" id="txtBuscarProducto" class="search-input" placeholder="Buscar producto..." onkeyup="filtrarGeneral()">
                    </div>
                </div>
            </div>
            
            <!-- Grid Productos -->
            <div class="products-grid p-4 overflow-auto flex-grow-1" style="background: var(--bakery-bg); padding-bottom: 80px !important;"> <!-- Added padding-bottom for mobile bar -->
                <div class="row g-3" id="gridProductos">
                    <?php foreach($productos as $prod): ?>
                        <?php 
                            // Lógica de Colores y Emojis "Smart"
                            $nameLower = strtolower($prod->nombre);
                            $circleClass = 'circle-blue'; 
                            $emoji = '🧁'; // Default

                            // 1. Reglas Específicas (Prioridad Alta)
                            if (str_contains($nameLower, 'almuerzo')) {
                                $circleClass = 'circle-green';
                                $emoji = '🍲';
                            }
                            elseif (str_contains($nameLower, 'sopa')) {
                                $circleClass = 'circle-green';
                                $emoji = '🥣';
                            }
                            elseif (str_contains($nameLower, 'americano') || str_contains($nameLower, 'capu') || str_contains($nameLower, 'cappu')) {
                                $circleClass = 'circle-brown';
                                $emoji = '🥤';
                            }
                            elseif (str_contains($nameLower, 'segundo')) {
                                $circleClass = 'circle-orange';
                                if(str_contains($nameLower, 'tallarin') || str_contains($nameLower, 'pasta') || str_contains($nameLower, 'spaguetti')) {
                                    $emoji = '🍝';
                                } else {
                                    $emoji = '🍛';
                                }
                            }
                            // 2. Reglas Generales
                            elseif (str_contains($nameLower, 'jugo') || str_contains($nameLower, 'naranja') || str_contains($nameLower, 'refresco')) {
                                $circleClass = 'circle-orange';
                                $emoji = '🧃';
                            }
                            elseif (str_contains($nameLower, 'torta') || str_contains($nameLower, 'pastel') || str_contains($nameLower, 'keke') || str_contains($nameLower, 'pie')) {
                                $circleClass = 'circle-pink';
                                $emoji = '🍰';
                            }
                            elseif (str_contains($nameLower, 'café') || str_contains($nameLower, 'cafe') || str_contains($nameLower, 'espresso')) {
                                $circleClass = 'circle-brown';
                                $emoji = '☕';
                            }
                            elseif (str_contains($nameLower, 'choco') || str_contains($nameLower, 'cacao') || str_contains($nameLower, 'brownie')) {
                                $circleClass = 'circle-brown';
                                $emoji = '🍫';
                            }
                            elseif (str_contains($nameLower, 'ensalada') || str_contains($nameLower, 'vegetariana')) {
                                $circleClass = 'circle-green';
                                $emoji = '🥗';
                            }
                            elseif (str_contains($nameLower, 'pan') || str_contains($nameLower, 'bocadillo') || str_contains($nameLower, 'sandwich')) {
                                $circleClass = 'circle-orange';
                                $emoji = '🥪';
                            }
                            elseif (str_contains($nameLower, 'galleta') || str_contains($nameLower, 'cookie')) {
                                $circleClass = 'circle-brown';
                                $emoji = '🍪';
                            }
                            elseif (str_contains($nameLower, 'helado') || str_contains($nameLower, 'frappe')) {
                                $circleClass = 'circle-pink';
                                $emoji = '🍦';
                            }
                            // 3. Stock Check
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
                                        <div class="circle-bg <?= $circleClass ?>"></div>
                                        <?php if($prod->imagen): ?>
                                            <img src="<?= BASE_URL ?>/<?= $prod->imagen ?>" class="product-img" alt="...">
                                        <?php else: ?>
                                            <span class="fs-1 position-relative z-1" style="font-size: 3rem !important; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));" role="img"><?= $emoji ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h6 class="fw-bold mb-0 text-truncate" style="color: var(--bakery-coffee);"><?= $prod->nombre ?></h6>
                                    <small class="text-muted text-truncate mb-2"><?= $prod->descripcion ?? 'Delicioso' ?></small>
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
                <!-- Mobile Back Button -->
                <div class="d-flex align-items-center gap-2 mb-2">
                     <button class="btn btn-sm btn-outline-secondary rounded-circle d-md-none me-2" onclick="mostrarProductosMobile()" style="width: 38px; height: 38px;">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    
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
                        <input type="tel" class="form-control ps-0" placeholder="DNI/RUC" id="clienteDocumento" maxlength="11" oninput="validarLongitudDoc(this.value)">
                        <span class="input-group-text bg-transparent border-start-0 d-none" id="spinnerSearchWrap">
                            <span class="spinner-border spinner-border-sm text-primary" id="spinnerSearch" role="status"></span>
                        </span>
                    </div>

                    <!-- Input Nombre -->
                    <div class="input-group flex-grow-1">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-person text-primary"></i></span>
                        <input type="text" class="form-control border-start-0" placeholder="Cliente General" id="clienteNombre">
                    </div>
                </div>
                <input type="hidden" id="clienteDireccion" value="-">
                <div id="msgCliente" class="small mt-1 d-none"></div>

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
                    <span>Subtotal:</span>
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
                        <button class="btn btn-outline-danger w-100 py-3 rounded-4" onclick="limpiarCarrito()">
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

<!-- Mobile Bottom Bar -->
<div id="mobileBottomBar" class="d-md-none fixed-bottom bg-white border-top p-3 shadow-lg d-flex justify-content-between align-items-center" style="z-index: 1050; padding-bottom: 20px !important;">
    <div class="d-flex flex-column">
        <small class="text-muted" style="font-size: 0.75rem;">Total Estimado</small>
        <span class="fs-4 fw-bold text-primary" id="mobileTotal" style="color: var(--bakery-chocolate) !important;">S/ 0.00</span>
    </div>
    <button class="btn btn-dark rounded-pill px-4 py-2 shadow-sm d-flex align-items-center gap-2" onclick="mostrarCarritoMobile()">
        <span>Ver Pedido</span>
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

<!-- Modal Fraccionamiento (Tortas) -->
<div class="modal fade" id="modalFraccion" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 overflow-hidden" style="border-radius: 20px;">
            <div class="modal-header border-0 text-dark justify-content-center position-relative" style="background-color: #FFC007;"> <!-- Yellow Header -->
                <h5 class="modal-title fw-bold fs-5">¿Cómo desea vender?</h5>
                <button type="button" class="btn-close position-absolute end-0 top-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center bg-white">
                
                <!-- Nombre del Producto -->
                <p class="fw-bold text-dark mb-3" id="fraccionProdNombre">Producto</p>
                
                <!-- Botón Entera -->
                <button class="btn btn-light border shadow-sm w-100 py-3 mb-3 d-flex flex-column align-items-center justify-content-center" 
                        style="border-radius: 50px; height: 100px;" onclick="confirmarFraccion(false)">
                    <span class="fw-bold text-dark fs-6">ENTERA / UNIDAD</span>
                    <span class="fw-bold fs-5" id="lblPrecioEntero">S/ 0.00</span>
                </button>

                <!-- Botón Porción -->
                <button class="btn w-100 py-3 d-flex flex-column align-items-center justify-content-center" 
                        style="background-color: #FF8A65; border-radius: 50px; height: 100px; color: white;" onclick="confirmarFraccion(true)">
                    <span class="fw-bold fs-6">PORCIÓN / TAJADA</span>
                    <span class="fw-bold fs-5" id="lblPrecioFraccion">S/ 0.00</span>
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
                                <span class="fs-2 me-4">🥣</span> 
                                <div class="text-start">
                                    <div class="fs-4 fw-bold text-primary">SOPA</div>
                                    <small class="text-muted text-uppercase">Seleccionar sopa del día</small>
                                </div>
                            </button>
                            <button class="btn btn-white border shadow-sm py-4 px-4 d-flex align-items-center rounded-pill" onclick="seleccionarOpcion('ENTRADA', 'ENTRADA')">
                                <span class="fs-2 me-4">🥗</span> 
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
                                <span class="fs-4 me-3">🥣</span> 
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary text-uppercase">Sopa</div>
                                    <small class="text-muted" id="resumenSopa">Sin elegir</small>
                                </div>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </button>
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" onclick="seleccionarOpcion('ENTRADA', (seleccionMenu.entrada === 'ENTRADA' ? 'SIN ENTRADA' : 'ENTRADA'))">
                                <span class="fs-4 me-3">🥗</span> 
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary">ENTRADA</div>
                                    <small class="text-muted" id="resumenEntrada">Ninguno</small>
                                </div>
                            </button>
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" onclick="mostrarPaso(2)">
                                <span class="fs-4 me-3">🍛</span> 
                                <div class="text-start flex-grow-1">
                                    <div class="fw-bold text-primary text-uppercase">Segundos</div>
                                    <small class="text-muted" id="resumenSegundo">Sin elegir</small>
                                </div>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </button>
                            <button class="btn btn-white border shadow-sm py-3 px-4 d-flex align-items-center rounded-pill mb-1" id="btnCaterogiaBebida" onclick="mostrarPaso(3)">
                                <span class="fs-4 me-3">🥤</span> 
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
                        <h5 class="fw-bold mb-4" style="color: #0d6efd;">🥗 Elija la Entrada / Otro</h5>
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
                        <h5 class="mb-3 text-center">Opciones de Desayuno 🍳</h5>
                        <div class="d-grid gap-2" id="gridDesayunos"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const BASE_URL = '<?= BASE_URL ?>';
    const MESA_ID = '<?= $mesa_id ?>';
    // Global Products for JS lookup to avoid HTML Attribute encoding issues
    const POS_PRODUCTS = <?= json_encode($productos, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?: '[]' ?>;

    // Opciones del Menú del Día (Dinámicas desde DB)
    const menuOptions = <?= json_encode($menu_options, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?: '{}' ?>;

    // Próximos correlativos por serie
    const NEXT_CORR_BP01 = '<?= $nextCorrBP01 ?? "00000001" ?>';
    const NEXT_CORR_FP01 = '<?= $nextCorrFP01 ?? "00000001" ?>';
</script>
<script src="<?= BASE_URL ?>/assets/js/pos.js?v=<?= microtime(true) ?>"></script>
</body>
</html>
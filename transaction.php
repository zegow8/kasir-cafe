<?php
require_once 'config/database.php';
require_once 'includes/session.php';
requireLogin();

// Inisialisasi cart di session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$success = '';
$error = '';

// ========== TAMBAH KE CART (SINGLE ITEM) - FIXED ==========
if (isset($_POST['add_to_cart'])) {
    $menu_id = (int)$_POST['menu_id'];
    $jumlah = (int)$_POST['jumlah'];
    
    if ($jumlah < 1) {
        $error = 'Jumlah harus minimal 1!';
    } else {
        // Ambil data menu
        $stmt = $pdo->prepare("SELECT id, nama, harga FROM menus WHERE id = ?");
        $stmt->execute([$menu_id]);
        $menu = $stmt->fetch();
        
        if ($menu) {
            // CARA FIX: Cari index menu di cart (TANPA REFERENCE &)
            $found_index = null;
            
            // Loop untuk cari menu_id yang sama
            foreach ($_SESSION['cart'] as $index => $item) {
                if ($item['menu_id'] == $menu_id) {
                    $found_index = $index;
                    break;
                }
            }
            
            if ($found_index !== null) {
                // Menu sudah ada, UPDATE jumlahnya
                $_SESSION['cart'][$found_index]['jumlah'] += $jumlah;
                $_SESSION['cart'][$found_index]['subtotal'] = $_SESSION['cart'][$found_index]['jumlah'] * $_SESSION['cart'][$found_index]['harga'];
                $success = 'Jumlah menu "' . htmlspecialchars($menu['nama']) . '" ditambah! (Total: ' . $_SESSION['cart'][$found_index]['jumlah'] . ')';
            } else {
                // Menu belum ada, TAMBAH BARU
                $_SESSION['cart'][] = [
                    'menu_id' => $menu_id,
                    'nama' => $menu['nama'],
                    'harga' => $menu['harga'],
                    'jumlah' => $jumlah,
                    'subtotal' => $menu['harga'] * $jumlah
                ];
                $success = 'Menu "' . htmlspecialchars($menu['nama']) . '" ditambahkan ke keranjang!';
            }
        } else {
            $error = 'Menu tidak ditemukan!';
        }
    }
}

// ========== UPDATE CART - FIXED ==========
if (isset($_POST['update_cart'])) {
    $has_change = false;
    
    foreach ($_POST['jumlah'] as $menu_id => $jumlah) {
        $menu_id = (int)$menu_id;
        $jumlah = (int)$jumlah;
        
        // Cari index menu di cart
        $found_index = null;
        foreach ($_SESSION['cart'] as $index => $item) {
            if ($item['menu_id'] == $menu_id) {
                $found_index = $index;
                break;
            }
        }
        
        if ($found_index !== null) {
            if ($jumlah < 1) {
                // Hapus item jika jumlah 0
                unset($_SESSION['cart'][$found_index]);
                $has_change = true;
            } else {
                // Update jumlah
                $_SESSION['cart'][$found_index]['jumlah'] = $jumlah;
                $_SESSION['cart'][$found_index]['subtotal'] = $jumlah * $_SESSION['cart'][$found_index]['harga'];
                $has_change = true;
            }
        }
    }
    
    // Re-index array jika ada perubahan
    if ($has_change) {
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        $success = 'Keranjang diperbarui!';
    }
}

// ========== HAPUS ITEM CART ==========
if (isset($_GET['remove'])) {
    $menu_id = (int)$_GET['remove'];
    
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['menu_id'] == $menu_id) {
            unset($_SESSION['cart'][$key]);
            break;
        }
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    $success = 'Item dihapus dari keranjang!';
}

// ========== KOSONGKAN CART ==========
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    $success = 'Keranjang dikosongkan!';
}

// ========== CHECKOUT ==========
if (isset($_POST['checkout'])) {
    $uang_dibayar = (int)$_POST['uang_dibayar'];
    $total_harga = 0;
    
    // Hitung total harga dari cart
    foreach ($_SESSION['cart'] as $item) {
        $total_harga += $item['subtotal'];
    }
    
    // Validasi
    if (empty($_SESSION['cart'])) {
        $error = 'Keranjang kosong! Tambahkan menu terlebih dahulu.';
    } elseif ($uang_dibayar < $total_harga) {
        $error = 'Uang dibayar kurang!';
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Simpan transaksi
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, total_harga, uang_dibayar, kembalian) VALUES (?, ?, ?, ?)");
            $kembalian = $uang_dibayar - $total_harga;
            $stmt->execute([
                $_SESSION['user_id'],
                $total_harga,
                $uang_dibayar,
                $kembalian
            ]);
            
            $transaction_id = $pdo->lastInsertId();
            
            // 2. Simpan detail transaksi
            $stmt = $pdo->prepare("INSERT INTO transaction_details (transaction_id, menu_id, jumlah, subtotal) VALUES (?, ?, ?, ?)");
            
            foreach ($_SESSION['cart'] as $item) {
                $stmt->execute([
                    $transaction_id,
                    $item['menu_id'],
                    $item['jumlah'],
                    $item['subtotal']
                ]);
            }
            
            $pdo->commit();
            
            // Kosongkan cart
            $_SESSION['cart'] = [];
            
            // Redirect ke halaman struk dengan auto print
            header("Location: receipt.php?id=$transaction_id&auto_print=true");
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Transaksi gagal: ' . $e->getMessage();
        }
    }
}

// ========== AMBIL DATA MENU ==========
$stmt = $pdo->query("SELECT * FROM menus ORDER BY nama");
$menus = $stmt->fetchAll();

// Hitung total cart
$cart_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Baru - Kasir Cafe NTV</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* MAROON THEME VARIABLES - CUMA STYLE BARU */
        :root {
            --maroon-primary: #800000;
            --maroon-dark: #5a0000;
            --maroon-light: #a33d3d;
            --maroon-gradient: linear-gradient(135deg, #800000 0%, #5a0000 100%);
            --gold-accent: #daa520;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --shadow-heavy: 0 15px 35px rgba(0, 0, 0, 0.5), 0 8px 25px rgba(0, 0, 0, 0.6);
            --shadow-medium: 0 8px 25px rgba(0, 0, 0, 0.3);
            --shadow-hover: 0 20px 50px rgba(0, 0, 0, 0.7), 0 12px 30px rgba(0, 0, 0, 0.8);
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.1);
            --card-bg: rgba(255, 255, 255, 0.98);
        }
        
        /* GLOBAL STYLES - CUMA STYLE BARU */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d1b1b 100%);
            min-height: 100vh;
            padding: 20px;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* CONTAINER - CUMA STYLE BARU */
        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* PAGE HEADER - CUMA STYLE BARU */
        .page-header {
            background: var(--maroon-gradient);
            padding: 25px 40px;
            border-radius: 20px;
            box-shadow: var(--shadow-heavy);
            margin-bottom: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.6s ease-out;
            border: 3px solid rgba(218, 165, 32, 0.3);
        }
        
        @keyframes slideDown {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .page-header h1 {
            color: var(--text-light);
            font-size: 32px;
            font-weight: 700;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* NAV BUTTONS - CUMA STYLE BARU */
        .nav-buttons {
            display: flex;
            gap: 15px;
        }
        
        .nav-btn {
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            text-align: center;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 2px solid transparent;
        }
        
        .nav-btn-dashboard {
            background: rgba(0, 0, 0, 0.3);
        }
        
        .nav-btn-menu {
            background: #4299e1;
        }
        
        .nav-btn-history {
            background: #9f7aea;
        }
        
        .nav-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            border-color: var(--gold-accent);
        }
        
        /* ALERT MESSAGES - CUMA STYLE BARU */
        .alert {
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            font-weight: 500;
            animation: slideIn 0.5s ease-out;
            box-shadow: var(--shadow-medium);
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 5px solid;
        }
        
        @keyframes slideIn {
            from { transform: translateX(-30px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left-color: #28a745;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
            border-left-color: #dc3545;
        }
        
        /* TWO COLUMN - CUMA STYLE BARU */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 35px;
            animation: fadeInUp 0.8s ease-out 0.3s both;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* CARD - CUMA STYLE BARU */
        .card {
            background: var(--card-bg);
            padding: 35px;
            border-radius: 25px;
            box-shadow: var(--shadow-heavy);
            position: relative;
            overflow: hidden;
            border: 4px solid var(--maroon-primary);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--maroon-gradient);
        }
        
        .card h2 {
            color: var(--maroon-dark);
            margin-bottom: 30px;
            font-size: 26px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 3px solid var(--maroon-light);
            padding-bottom: 15px;
        }
        
        /* MENU GRID - CUMA STYLE BARU */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
            max-height: 600px;
            overflow-y: auto;
            padding-right: 15px;
            animation: fadeIn 0.6s ease-out 0.5s both;
        }
        
        /* MENU ITEM - CUMA STYLE BARU */
        .menu-item {
            background: white;
            border-radius: 18px;
            padding: 22px;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 2px solid #e9ecef;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }
        
        .menu-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--maroon-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }
        
        .menu-item:hover::before {
            transform: scaleX(1);
        }
        
        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            border-color: var(--maroon-light);
        }
        
        .menu-item h3 {
            font-size: 18px;
            margin-bottom: 12px;
            color: var(--maroon-dark);
            font-weight: 600;
            line-height: 1.4;
        }
        
        .menu-price {
            color: var(--maroon-primary);
            font-weight: 800;
            font-size: 22px;
            margin-bottom: 20px;
        }
        
        /* MENU FORM - CUMA STYLE BARU */
        .menu-form {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .qty-input {
            width: 80px;
            padding: 12px;
            border: 3px solid #dee2e6;
            border-radius: 10px;
            text-align: center;
            font-size: 18px;
            font-weight: 600;
            color: var(--maroon-dark);
            transition: all 0.3s ease;
            background: white;
        }
        
        .qty-input:focus {
            outline: none;
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 4px rgba(128, 0, 0, 0.2);
        }
        
        .add-btn {
            flex: 1;
            background: var(--maroon-gradient);
            color: white;
            padding: 12px 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .add-btn:hover {
            background: linear-gradient(135deg, #5a0000 0%, #800000 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(128, 0, 0, 0.3);
        }
        
        /* QUICK QTY BUTTONS - CUMA STYLE BARU */
        .quick-qty-buttons {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }
        
        .qty-btn {
            flex: 1;
            padding: 8px 5px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px solid #dee2e6;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #495057;
        }
        
        .qty-btn:hover {
            background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
            border-color: var(--maroon-light);
            color: var(--maroon-primary);
        }
        
        /* CART CONTAINER - CUMA STYLE BARU */
        .cart-container {
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 25px;
            border-radius: 15px;
            border: 2px solid #e9ecef;
            padding: 10px;
            background: #f8f9fa;
        }
        
        /* CART ITEM - CUMA STYLE BARU */
        .cart-item {
            background: white;
            padding: 18px;
            border-radius: 12px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .cart-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            border-color: var(--maroon-light);
        }
        
        .cart-item-info h4 {
            font-size: 18px;
            font-weight: 600;
            color: var(--maroon-dark);
            margin-bottom: 8px;
        }
        
        .cart-item-price {
            color: #6c757d;
            font-size: 16px;
            font-weight: 500;
        }
        
        .cart-item-price input {
            width: 60px;
            padding: 8px;
            border: 2px solid #ced4da;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            text-align: center;
            margin: 0 5px;
        }
        
        /* DELETE BUTTON - CUMA STYLE BARU */
        .btn-danger {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-danger:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(245, 101, 101, 0.3);
        }
        
        /* CART TOTAL - CUMA STYLE BARU */
        .cart-total {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 25px;
            border-radius: 20px;
            margin: 25px 0;
            border: 3px solid var(--maroon-primary);
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 20px;
            margin-bottom: 15px;
            color: #495057;
            font-weight: 500;
        }
        
        /* CART ACTIONS - CUMA STYLE BARU */
        .cart-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn {
            flex: 1;
            padding: 14px 20px;
            border-radius: 12px;
            border: none;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: white;
        }
        
        .btn-update {
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
        }
        
        .btn-update:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(66, 153, 225, 0.3);
        }
        
        /* PAYMENT FORM - CUMA STYLE BARU */
        .payment-form {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: var(--shadow-light);
            margin-top: 25px;
            border: 3px solid #e9ecef;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: var(--maroon-dark);
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group input {
            width: 100%;
            padding: 16px 20px;
            border: 3px solid #dee2e6;
            border-radius: 12px;
            font-size: 20px;
            font-weight: 700;
            transition: all 0.3s ease;
            background: white;
            color: var(--maroon-dark);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 4px rgba(128, 0, 0, 0.2);
        }
        
        /* CHECKOUT BUTTON - CUMA STYLE BARU */
        .btn-checkout {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            font-size: 18px;
            padding: 18px;
            margin-top: 15px;
            border: 3px solid transparent;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 8px 25px rgba(72, 187, 120, 0.4); }
            50% { box-shadow: 0 8px 30px rgba(72, 187, 120, 0.7); }
        }
        
        .btn-checkout:hover {
            transform: translateY(-3px);
            border-color: white;
        }
        
        /* EMPTY CART - CUMA STYLE BARU */
        .empty-cart {
            text-align: center;
            padding: 60px 30px;
            color: #6c757d;
            animation: fadeIn 1s ease-out;
        }
        
        .empty-cart p {
            font-size: 20px;
            font-weight: 600;
            color: var(--maroon-dark);
            margin-bottom: 10px;
        }
        
        /* LOADING INDICATOR - CUMA STYLE BARU */
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(26, 26, 26, 0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner {
            width: 70px;
            height: 70px;
            border: 5px solid rgba(218, 165, 32, 0.2);
            border-top: 5px solid var(--gold-accent);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        /* RESPONSIVE DESIGN - CUMA STYLE BARU */
        @media (max-width: 1024px) {
            .two-column {
                grid-template-columns: 1fr;
            }
            
            .nav-buttons {
                flex-direction: column;
                width: 100%;
            }
            
            .nav-btn {
                width: 100%;
                margin-bottom: 5px;
            }
            
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .menu-grid {
                max-height: 500px;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .card {
                padding: 25px;
            }
            
            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 15px;
            }
            
            .menu-item {
                padding: 18px;
            }
            
            .cart-item {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Indicator -->
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>
    
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1><i class="fas fa-shopping-cart"></i> Transaksi Baru</h1>
            <div class="nav-buttons">
                <a href="dashboard.php" class="nav-btn nav-btn-dashboard">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="menu.php" class="nav-btn nav-btn-menu">
                    <i class="fas fa-utensils"></i> Menu
                </a>
                <a href="history.php" class="nav-btn nav-btn-history">
                    <i class="fas fa-history"></i> History
                </a>
                <?php if (!empty($_SESSION['cart'])): ?>
                    <a href="transaction.php?clear=1" class="nav-btn" style="background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);" onclick="return confirm('Kosongkan keranjang?')">
                        <i class="fas fa-trash"></i> Kosongkan
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- DEBUG: Show cart content (optional) -->
        <?php if (false): // Set true untuk debug ?>
        <div style="background: #f0f0f0; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
            <strong>DEBUG Cart Content:</strong>
            <pre><?php print_r($_SESSION['cart']); ?></pre>
        </div>
        <?php endif; ?>
        
        <div class="two-column">
            <!-- Kolom Kiri: Daftar Menu -->
            <div class="card">
                <h2><i class="fas fa-utensils"></i> Menu Tersedia</h2>
                
                <?php if (empty($menus)): ?>
                    <div class="empty-cart">
                        <i class="fas fa-utensil-spoon"></i>
                        <p>Belum ada menu tersedia</p>
                        <p>Tambahkan menu terlebih dahulu di halaman Kelola Menu</p>
                    </div>
                <?php else: ?>
                    <!-- FORM UTAMA UNTUK SEMUA ITEM -->
                    <form method="POST" action="" id="mainForm">
                        <div class="menu-grid" id="menuGrid">
                            <?php foreach ($menus as $menu): ?>
                            <div class="menu-item" data-id="<?php echo $menu['id']; ?>">
                                <h3><?php echo htmlspecialchars($menu['nama']); ?></h3>
                                <div class="menu-price">Rp <?php echo number_format($menu['harga'], 0, ',', '.'); ?></div>
                                <div class="menu-form">
                                    <input type="number" 
                                           class="qty-input" 
                                           data-id="<?php echo $menu['id']; ?>" 
                                           value="1" 
                                           min="1" 
                                           max="99"
                                           id="qty_<?php echo $menu['id']; ?>">
                                    <button type="button" 
                                            class="add-btn" 
                                            data-id="<?php echo $menu['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($menu['nama']); ?>"
                                            data-price="<?php echo $menu['harga']; ?>"
                                            id="btn_<?php echo $menu['id']; ?>">
                                        <i class="fas fa-plus"></i> Tambah
                                    </button>
                                </div>
                                <div class="quick-qty-buttons">
                                    <button type="button" class="qty-btn" data-id="<?php echo $menu['id']; ?>" data-qty="1">1</button>
                                    <button type="button" class="qty-btn" data-id="<?php echo $menu['id']; ?>" data-qty="2">2</button>
                                    <button type="button" class="qty-btn" data-id="<?php echo $menu['id']; ?>" data-qty="3">3</button>
                                    <button type="button" class="qty-btn" data-id="<?php echo $menu['id']; ?>" data-qty="5">5</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- HIDDEN INPUTS AKAN DIISI OLEH JAVASCRIPT -->
                        <input type="hidden" name="menu_id" id="hiddenMenuId">
                        <input type="hidden" name="jumlah" id="hiddenJumlah">
                        <input type="hidden" name="add_to_cart" value="1">
                    </form>
                <?php endif; ?>
            </div>
            
            <!-- Kolom Kanan: Keranjang Belanja -->
            <div class="card">
                <h2><i class="fas fa-shopping-basket"></i> Keranjang Belanja 
                    <span style="font-size: 16px; font-weight: 600; color: var(--maroon-light); margin-left: 10px;">
                        (<?php echo count($_SESSION['cart']); ?> item)
                    </span>
                </h2>
                
                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Keranjang belanja kosong</p>
                        <p>Tambahkan menu dari sebelah kiri</p>
                    </div>
                <?php else: ?>
                    <!-- Form Update Cart -->
                    <form method="POST" action="" id="cartForm">
                        <div class="cart-container">
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                            <div class="cart-item">
                                <div class="cart-item-info">
                                    <h4><?php echo htmlspecialchars($item['nama']); ?></h4>
                                    <div class="cart-item-price">
                                        Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?> × 
                                        <input type="number" 
                                               name="jumlah[<?php echo $item['menu_id']; ?>]" 
                                               value="<?php echo $item['jumlah']; ?>" 
                                               min="0" 
                                               max="99" 
                                               style="width: 60px;"
                                               onchange="this.form.submit()">
                                        = <span style="color: var(--maroon-primary); font-weight: 700;">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <a href="transaction.php?remove=<?php echo $item['menu_id']; ?>" 
                                       class="btn-danger" 
                                       onclick="return confirm('Hapus item ini dari keranjang?')">
                                        <i class="fas fa-times"></i> Hapus
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="cart-total">
                            <div class="total-row">
                                <span>Total Harga:</span>
                                <span style="font-weight: 700; color: var(--maroon-primary); font-size: 24px;">
                                    Rp <?php echo number_format($cart_total, 0, ',', '.'); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="cart-actions">
                            <button type="submit" name="update_cart" class="btn btn-update">
                                <i class="fas fa-sync-alt"></i> Update Keranjang
                            </button>
                        </div>
                    </form>
                    
                    <!-- Form Checkout -->
                    <form method="POST" action="" class="payment-form">
                        <div class="form-group">
                            <label><i class="fas fa-money-bill-wave"></i> Uang Dibayar (Rp)</label>
                            <input type="number" 
                                   name="uang_dibayar" 
                                   value="<?php echo $cart_total; ?>" 
                                   min="<?php echo $cart_total; ?>" 
                                   required 
                                   id="uang_dibayar">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-exchange-alt"></i> Kembalian (Rp)</label>
                            <input type="text" 
                                   id="kembalian" 
                                   value="0" 
                                   readonly 
                                   style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                        </div>
                        
                        <button type="submit" name="checkout" class="btn btn-checkout">
                            <i class="fas fa-credit-card"></i> PROSES PEMBAYARAN
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // ========== LOADING INDICATOR ==========
        function showLoading() {
            document.getElementById('loading').style.display = 'flex';
        }
        
        function hideLoading() {
            document.getElementById('loading').style.display = 'none';
        }
        
        // ========== ADD TO CART FUNCTION ==========
        document.addEventListener('DOMContentLoaded', function() {
            // Add button click
            document.querySelectorAll('.add-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const menuId = this.getAttribute('data-id');
                    const menuName = this.getAttribute('data-name');
                    const qtyInput = document.getElementById('qty_' + menuId);
                    const quantity = parseInt(qtyInput.value) || 1;
                    
                    // Set hidden inputs
                    document.getElementById('hiddenMenuId').value = menuId;
                    document.getElementById('hiddenJumlah').value = quantity;
                    
                    // Show loading
                    showLoading();
                    
                    // Submit form
                    document.getElementById('mainForm').submit();
                });
            });
            
            // Quick quantity buttons
            document.querySelectorAll('.qty-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const menuId = this.getAttribute('data-id');
                    const qty = parseInt(this.getAttribute('data-qty'));
                    const qtyInput = document.getElementById('qty_' + menuId);
                    const addButton = document.getElementById('btn_' + menuId);
                    
                    qtyInput.value = qty;
                    
                    // Trigger add to cart
                    addButton.click();
                });
            });
            
            // Auto focus on quantity input when clicking menu item
            document.querySelectorAll('.menu-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    // Only if not clicking on button or input
                    if (!e.target.closest('.add-btn') && !e.target.closest('.qty-btn')) {
                        const menuId = this.getAttribute('data-id');
                        const qtyInput = document.getElementById('qty_' + menuId);
                        if (qtyInput) {
                            qtyInput.focus();
                            qtyInput.select();
                        }
                    }
                });
            });
        });
        
        // ========== KEMBALIAN CALCULATION ==========
        document.getElementById('uang_dibayar')?.addEventListener('input', function() {
            const uangDibayar = parseInt(this.value) || 0;
            const totalHarga = <?php echo $cart_total; ?>;
            const kembalian = uangDibayar - totalHarga;
            
            const kembalianInput = document.getElementById('kembalian');
            
            if (kembalian >= 0) {
                kembalianInput.value = 'Rp ' + kembalian.toLocaleString('id-ID');
                kembalianInput.style.color = '#38a169';
                kembalianInput.style.fontWeight = 'bold';
                kembalianInput.style.background = 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)';
            } else {
                kembalianInput.value = 'Uang kurang: Rp ' + Math.abs(kembalian).toLocaleString('id-ID');
                kembalianInput.style.color = '#e53e3e';
                kembalianInput.style.fontWeight = 'bold';
                kembalianInput.style.background = 'linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%)';
            }
        });
        
        // Trigger hitung saat page load
        if (document.getElementById('uang_dibayar')) {
            document.getElementById('uang_dibayar').dispatchEvent(new Event('input'));
        }
        
        // Auto submit ketika ubah quantity di cart
        document.querySelectorAll('input[type="number"][onchange*="submit"]').forEach(input => {
            input.addEventListener('change', function() {
                this.form.submit();
            });
        });
    </script>
</body>
</html>
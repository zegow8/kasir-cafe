<?php
require_once 'config/database.php';
require_once 'includes/session.php';
requireLogin();

// Cek apakah ada ID menu
if (!isset($_GET['id'])) {
    header('Location: menu.php');
    exit();
}

$id = (int)$_GET['id'];
$error = '';
$success = '';

// Ambil data menu saat ini
$stmt = $pdo->prepare("SELECT * FROM menus WHERE id = ?");
$stmt->execute([$id]);
$menu = $stmt->fetch();

if (!$menu) {
    header('Location: menu.php');
    exit();
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $harga = (int)$_POST['harga'];
    $hapus_gambar = isset($_POST['hapus_gambar']) ? true : false;
    $gambar = $menu['gambar']; // Default: gambar lama
    
    // Validasi
    if (empty($nama) || $harga <= 0) {
        $error = 'Nama dan harga harus diisi dengan benar!';
    } else {
        // Handle hapus gambar
        if ($hapus_gambar && $gambar) {
            $file_path = 'assets/uploads/' . $gambar;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $gambar = '';
        }
        
        // Handle upload gambar baru
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['gambar']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                // Hapus gambar lama jika ada
                if ($gambar) {
                    $old_path = 'assets/uploads/' . $gambar;
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
                
                // Upload gambar baru
                $new_filename = uniqid() . '_' . time() . '.' . $ext;
                $upload_path = 'assets/uploads/' . $new_filename;
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                    $gambar = $new_filename;
                } else {
                    $error = 'Gagal mengupload gambar!';
                }
            } else {
                $error = 'Format gambar tidak didukung! (hanya JPG, JPEG, PNG, GIF)';
            }
        }
        
        if (!$error) {
            // Update database
            $stmt = $pdo->prepare("UPDATE menus SET nama = ?, harga = ?, gambar = ? WHERE id = ?");
            if ($stmt->execute([$nama, $harga, $gambar, $id])) {
                $success = 'Menu berhasil diperbarui!';
                // Refresh data menu
                $stmt = $pdo->prepare("SELECT * FROM menus WHERE id = ?");
                $stmt->execute([$id]);
                $menu = $stmt->fetch();
            } else {
                $error = 'Gagal memperbarui menu!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu - Kasir Cafe NTV</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* MAROON THEME VARIABLES */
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
            --card-bg: rgba(255, 255, 255, 0.98);
        }
        
        /* GLOBAL STYLES */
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
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .container {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
            animation: slideIn 0.6s ease-out 0.2s both;
        }
        
        @keyframes slideIn {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* FORM CONTAINER */
        .form-container {
            background: var(--card-bg);
            padding: 50px;
            border-radius: 25px;
            box-shadow: var(--shadow-heavy);
            position: relative;
            overflow: hidden;
            border: 4px solid var(--maroon-primary);
            animation: formAppear 0.8s ease-out 0.4s both;
        }
        
        @keyframes formAppear {
            0% { transform: scale(0.9); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--maroon-gradient);
        }
        
        .form-container::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 30%, rgba(218, 165, 32, 0.05) 50%, transparent 70%);
            animation: shine 3s infinite linear;
            z-index: 0;
        }
        
        @keyframes shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* HEADER */
        .form-container h1 {
            color: var(--maroon-dark);
            margin-bottom: 40px;
            font-size: 36px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            position: relative;
            z-index: 1;
        }
        
        .form-container h1 i {
            color: var(--gold-accent);
            animation: rotateIn 1s ease-out;
        }
        
        @keyframes rotateIn {
            from { transform: rotate(-180deg); opacity: 0; }
            to { transform: rotate(0); opacity: 1; }
        }
        
        /* ALERT MESSAGES */
        .alert {
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 35px;
            font-weight: 500;
            animation: slideDown 0.5s ease-out;
            box-shadow: var(--shadow-medium);
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 5px solid;
            position: relative;
            z-index: 1;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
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
        
        .alert i {
            font-size: 24px;
        }
        
        /* CURRENT IMAGE SECTION */
        .current-image {
            text-align: center;
            margin-bottom: 40px;
            padding: 25px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px;
            box-shadow: var(--shadow-medium);
            animation: fadeInUp 0.6s ease-out 0.6s both;
            position: relative;
            z-index: 1;
            border: 3px solid #dee2e6;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .current-image p {
            font-size: 18px;
            font-weight: 600;
            color: var(--maroon-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .current-image img {
            max-width: 300px;
            max-height: 300px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border: 4px solid white;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .current-image img:hover {
            transform: scale(1.05) rotate(2deg);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
        }
        
        /* CHECKBOX GROUP */
        .checkbox-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
            padding: 15px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .checkbox-group:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 22px;
            height: 22px;
            cursor: pointer;
            accent-color: var(--maroon-primary);
            transform: scale(1.2);
        }
        
        .checkbox-group label {
            font-weight: 500;
            color: #495057;
            cursor: pointer;
            font-size: 16px;
        }
        
        /* FORM GROUPS */
        .form-group {
            margin-bottom: 35px;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
        }
        
        .form-group:nth-child(1) { animation-delay: 0.7s; }
        .form-group:nth-child(2) { animation-delay: 0.8s; }
        .form-group:nth-child(3) { animation-delay: 0.9s; }
        
        .form-group label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: var(--maroon-dark);
            font-size: 17px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group label i {
            color: var(--gold-accent);
        }
        
        .form-group input {
            width: 100%;
            padding: 18px 20px;
            border: 3px solid #dee2e6;
            border-radius: 15px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
            color: #495057;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 4px rgba(128, 0, 0, 0.2), 0 8px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        
        .form-group input[type="file"] {
            padding: 15px;
            background: #f8f9fa;
            cursor: pointer;
        }
        
        .form-group p {
            color: #6c757d;
            font-size: 14px;
            margin-top: 8px;
            font-style: italic;
        }
        
        /* BUTTON GROUP */
        .button-group {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 50px;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.6s ease-out 1s both;
        }
        
        .button-group a, .button-group button {
            padding: 18px 25px;
            border-radius: 15px;
            text-decoration: none;
            text-align: center;
            font-size: 17px;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            border: 3px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .button-group a::before, .button-group button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
        }
        
        .button-group a:hover::before, .button-group button:hover::before {
            left: 100%;
        }
        
        .btn-dashboard {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            color: white;
        }
        
        .btn-dashboard:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(45, 55, 72, 0.4);
            border-color: var(--gold-accent);
        }
        
        .btn-cancel {
            background: linear-gradient(135deg, #a0aec0 0%, #718096 100%);
            color: white;
        }
        
        .btn-cancel:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(113, 128, 150, 0.4);
            border-color: white;
        }
        
        .btn-save {
            background: var(--maroon-gradient);
            color: white;
            border: none;
            cursor: pointer;
            grid-column: span 1;
        }
        
        .btn-save:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 35px rgba(128, 0, 0, 0.5);
            border-color: var(--gold-accent);
        }
        
        .btn-save:active {
            transform: translateY(-2px) scale(1.02);
        }
        
        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .form-container {
                padding: 30px;
            }
            
            .form-container h1 {
                font-size: 28px;
                flex-direction: column;
                gap: 10px;
            }
            
            .button-group {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .current-image img {
                max-width: 200px;
                max-height: 200px;
            }
            
            .form-group input {
                padding: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .form-container {
                padding: 25px;
            }
            
            .form-container h1 {
                font-size: 24px;
            }
            
            .current-image {
                padding: 20px;
            }
            
            .checkbox-group {
                flex-direction: column;
                text-align: center;
            }
        }
        
        /* SCROLLBAR STYLING */
        ::-webkit-scrollbar {
            width: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--maroon-gradient);
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--maroon-dark);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h1><i class="fas fa-edit fa-beat-fade"></i> Edit Menu</h1>
            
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
            
            <!-- Current Image -->
            <?php if ($menu['gambar']): ?>
                <div class="current-image">
                    <p><i class="fas fa-image"></i> Gambar Saat Ini</p>
                    <img src="assets/uploads/<?php echo htmlspecialchars($menu['gambar']); ?>" 
                         alt="<?php echo htmlspecialchars($menu['nama']); ?>"
                         title="<?php echo htmlspecialchars($menu['nama']); ?>">
                    <div class="checkbox-group">
                        <input type="checkbox" id="hapus_gambar" name="hapus_gambar">
                        <label for="hapus_gambar">Hapus gambar ini</label>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Form Edit -->
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label><i class="fas fa-utensil-spoon"></i> Nama Menu</label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($menu['nama']); ?>" required 
                           placeholder="Masukkan nama menu...">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Harga (Rp)</label>
                    <input type="number" name="harga" min="1000" step="500" 
                           value="<?php echo $menu['harga']; ?>" required 
                           placeholder="Contoh: 25000">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-file-image"></i> Gambar Baru (Opsional)</label>
                    <input type="file" name="gambar" accept="image/*">
                    <p><i class="fas fa-info-circle"></i> Kosongkan jika tidak ingin mengganti gambar</p>
                </div>
                
                <div class="button-group">
                    <a href="dashboard.php" class="btn-dashboard">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="menu.php" class="btn-cancel">
                        <i class="fas fa-arrow-left"></i> Kembali ke Menu
                    </a>
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Animasi tambahan untuk interaksi
        document.addEventListener('DOMContentLoaded', function() {
            // Efek loading saat submit form
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('.btn-save');
                const originalHTML = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
                submitBtn.disabled = true;
                
                // Restore button setelah 5 detik (jika ada error)
                setTimeout(() => {
                    submitBtn.innerHTML = originalHTML;
                    submitBtn.disabled = false;
                }, 5000);
            });
            
            // Efek hover checkbox group
            const checkbox = document.getElementById('hapus_gambar');
            if (checkbox) {
                const checkboxGroup = checkbox.closest('.checkbox-group');
                checkbox.addEventListener('change', function() {
                    if (this.checked) {
                        checkboxGroup.style.background = 'linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%)';
                        checkboxGroup.style.border = '2px solid #dc3545';
                        checkboxGroup.style.transform = 'scale(1.02)';
                    } else {
                        checkboxGroup.style.background = 'white';
                        checkboxGroup.style.border = 'none';
                        checkboxGroup.style.transform = 'scale(1)';
                    }
                });
            }
            
            // Preview gambar saat upload
            const fileInput = document.querySelector('input[type="file"]');
            const currentImage = document.querySelector('.current-image img');
            
            if (fileInput && currentImage) {
                fileInput.addEventListener('change', function(e) {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            currentImage.src = e.target.result;
                            currentImage.style.border = '4px solid #48bb78';
                            currentImage.style.boxShadow = '0 10px 30px rgba(72, 187, 120, 0.4)';
                            
                            // Animation effect
                            currentImage.style.transform = 'scale(1.1) rotate(5deg)';
                            setTimeout(() => {
                                currentImage.style.transform = 'scale(1) rotate(0)';
                            }, 300);
                        }
                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }
            
            // Efek hover untuk semua tombol
            const buttons = document.querySelectorAll('.button-group a, .button-group button');
            buttons.forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.zIndex = '10';
                });
                
                btn.addEventListener('mouseleave', function() {
                    setTimeout(() => {
                        this.style.zIndex = '1';
                    }, 300);
                });
            });
            
            // Efek focus untuk input
            const inputs = document.querySelectorAll('input[type="text"], input[type="number"]');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'translateY(-5px)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>
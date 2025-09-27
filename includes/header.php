<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Sistem Tugas Online</title>

    <!-- Preload CSS for better performance -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" as="style">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" as="style">
    <link rel="preload" href="assets/css/style.css" as="style">

    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <style>
        /* Modern Navbar Styles - Override existing styles */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%) !important;
            min-height: 100vh;
        }
        
        /* Force override navbar styles */
        .navbar {
            background: var(--primary-gradient) !important;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3) !important;
            backdrop-filter: blur(10px) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            transition: var(--transition) !important;
            animation: slideDown 0.5s ease-out !important;
        }
        
        .navbar-brand {
            font-weight: 700 !important;
            font-size: 1.4rem !important;
            letter-spacing: 0.5px !important;
            transition: var(--transition) !important;
            position: relative !important;
        }
        
        .navbar-brand::before {
            content: "" !important;
            position: absolute !important;
            bottom: -2px !important;
            left: 0 !important;
            width: 0 !important;
            height: 2px !important;
            background: rgba(255, 255, 255, 0.5) !important;
            transition: width 0.3s ease !important;
        }
        
        .navbar-brand:hover::before {
            width: 100% !important;
        }
        
        .navbar-brand:hover {
            transform: translateY(-2px) !important;
        }
        
        .navbar-brand i {
            font-size: 1.8rem !important;
            transition: var(--transition) !important;
        }
        
        .navbar-brand:hover i {
            transform: rotate(10deg) scale(1.1) !important;
        }
        
        .nav-link {
            font-weight: 500 !important;
            margin: 0 0.25rem !important;
            padding: 0.5rem 1rem !important;
            border-radius: 0.5rem !important;
            transition: var(--transition) !important;
            position: relative !important;
            overflow: hidden !important;
        }
        
        .nav-link::before {
            content: "" !important;
            position: absolute !important;
            top: 0 !important;
            left: -100% !important;
            width: 100% !important;
            height: 100% !important;
            background: rgba(255, 255, 255, 0.1) !important;
            transition: left 0.3s ease !important;
        }
        
        .nav-link:hover::before {
            left: 0 !important;
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            transform: translateY(-2px) !important;
        }
        
        .nav-link i {
            transition: var(--transition) !important;
        }
        
        .nav-link:hover i {
            transform: translateX(3px) !important;
        }
        
        .dropdown-menu {
            border: none !important;
            border-radius: 1rem !important;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1) !important;
            backdrop-filter: blur(10px) !important;
            background: rgba(255, 255, 255, 0.95) !important;
            animation: fadeInUp 0.3s ease-out !important;
            margin-top: 0.5rem !important;
        }
        
        .dropdown-item {
            padding: 0.75rem 1.25rem !important;
            border-radius: 0.5rem !important;
            margin: 0.25rem 0.5rem !important;
            transition: var(--transition) !important;
            font-weight: 500 !important;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            color: white !important;
            transform: translateX(5px) !important;
        }
        
        .dropdown-item i {
            transition: var(--transition) !important;
        }
        
        .dropdown-item:hover i {
            transform: translateX(3px) !important;
        }
        
        .navbar-toggler {
            border: none !important;
            padding: 0.25rem 0.5rem !important;
            transition: var(--transition) !important;
        }
        
        .navbar-toggler:focus {
            box-shadow: none !important;
        }
        
        .navbar-toggler:hover {
            transform: scale(1.1) !important;
        }
        
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.8%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e") !important;
        }
        
        /* Animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Responsive adjustments */
        @media (max-width: 991px) {
            .navbar-collapse {
                background: var(--primary-gradient) !important;
                border-radius: 1rem !important;
                padding: 1rem !important;
                margin-top: 0.5rem !important;
                box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3) !important;
            }
            
            .nav-link {
                margin: 0.25rem 0 !important;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-mortarboard-fill me-2"></i>
                <span>Sistem Tugas Online</span>
            </a>

            <?php if (isLoggedIn()): ?>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarNav">
                    <?php if (isAdmin()): ?>
                        <!-- Admin Menu -->
                        <ul class="navbar-nav ms-auto">
                            <li class="nav-item">
                                <a class="nav-link" href="dashboard.php">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard Admin
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="guru.php">
                                    <i class="bi bi-person-badge me-1"></i> Kelola Guru
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>
                                    <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                                </ul>
                            </li>
                        </ul>

                    <?php elseif ($_SESSION['role'] === 'guru'): ?>
                        <!-- Guru Menu -->
                        <ul class="navbar-nav ms-auto">
                            <li class="nav-item">
                                <a class="nav-link" href="dashboard_guru.php">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard Guru
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="guru_create_tugas.php">
                                    <i class="bi bi-journal-plus me-1"></i> Buat Tugas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="guru_nilai_tugas.php">
                                    <i class="bi bi-clipboard-check me-1"></i> Nilai Siswa
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="guru_sertifikat.php">
                                    <i class="bi bi-award me-1"></i> Sertifikat
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="kelola_siswa.php">
                                    <i class="bi bi-people me-1"></i> Kelola Siswa
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>
                                    <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="../logout_guru.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                                </ul>
                            </li>
                        </ul>

                    <?php else: ?>
                        <!-- Student Menu -->
                        <ul class="navbar-nav ms-auto">
                            <li class="nav-item">
                                <a class="nav-link" href="dashboard.php">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="tugas.php">
                                    <i class="bi bi-journal-text me-1"></i> Tugas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="portofolio.php">
                                    <i class="bi bi-award me-1"></i> Portofolio
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>
                                    <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                                </ul>
                            </li>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
<?php
// Mencegah error jika session sudah dimulai di file utama
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil role dan nama file saat ini
$role_session = $_SESSION['role'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="sidebar close fixed top-0 left-0 h-full w-[250px] p-2.5 bg-[#1e1b4b] transition-all duration-300 z-[1000] border-r border-white/5 flex flex-col">
    <header class="relative px-2">
        <div class="flex items-center gap-3 py-4">
            <span class="min-w-[45px] h-[40px] bg-indigo-500 rounded-lg flex items-center justify-center shadow-lg shadow-indigo-500/20">
                <i class="fas fa-leaf text-white text-lg"></i>
            </span>

            <div class="flex flex-col opacity-100 transition-opacity duration-300 header-text overflow-hidden">
                <span class="text-white font-bold text-lg whitespace-nowrap">Desa<span class="text-indigo-400">Digital.</span></span>
                <span class="text-[10px] text-slate-400 font-medium uppercase tracking-wider">
                    <?= ($role_session === 'admin') ? 'Administrator Area' : 'Portal Warga'; ?>
                </span>
            </div>
        </div>

        <i class="fas fa-chevron-right toggle absolute top-1/2 -right-6 -translate-y-1/2 w-6 h-6 bg-indigo-500 text-white rounded-full flex items-center justify-center text-[10px] cursor-pointer transition-all duration-300"></i>
    </header>

    <div class="flex flex-col justify-between flex-grow overflow-y-auto no-scrollbar">
        <div class="mt-4 px-1">
            <ul class="space-y-1">
                <li>
                    <a href="index.php" class="nav-link-custom <?= ($current_page == 'index.php') ? 'active' : ''; ?>">
                        <i class="fas fa-th-large icon"></i>
                        <span class="text nav-text">Dashboard</span>
                    </a>
                </li>

                <li>
                    <a href="laporan_masuk.php" class="nav-link-custom <?= ($current_page == 'laporan_masuk.php') ? 'active' : ''; ?>">
                        <i class="fas fa-envelope-open-text icon"></i>
                        <span class="text nav-text"><?= ($role_session === 'admin') ? 'Laporan Masuk' : 'Laporan Saya'; ?></span>
                    </a>
                </li>

                <?php if($role_session === 'admin'): ?>
                    <li>
                        <a href="data_warga.php" class="nav-link-custom <?= ($current_page == 'data_warga.php') ? 'active' : ''; ?>">
                            <i class="fas fa-address-book icon"></i>
                            <span class="text nav-text">Data Warga</span>
                        </a>
                    </li>
                <?php endif; ?>

                <li>
                    <a href="tanggapan_admin.php" class="nav-link-custom <?= ($current_page == 'tanggapan_admin.php') ? 'active' : ''; ?>">
                        <i class="fas fa-comment-dots icon"></i>
                        <span class="text nav-text">Tanggapan Admin</span>
                    </a>
                </li>
                <?php if($role_session === 'admin'): ?>
                    <li>
                        <a href="riwayat_laporan.php" class="nav-link-custom <?= ($current_page == 'riwayat_laporan.php') ? 'active' : ''; ?>">
                            <i class="fas fa-history icon"></i> 
                            <span class="text nav-text">Riwayat Laporan</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <li class="pt-4 pb-2 px-3 divider-text">
                    <span class="text-[10px] uppercase font-bold text-slate-500 tracking-[0.2em] nav-text">Pengaturan</span>
                </li>

                <li>
                    <a href="pengaturan.php" class="nav-link-custom <?= ($current_page == 'pengaturan.php') ? 'active' : ''; ?>">
                        <i class="fas fa-sliders-h icon"></i>
                        <span class="text nav-text">Konfigurasi</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="bottom-content mt-auto mb-4 px-1">
            <li class="list-none border-t border-white/5 pt-4">
                <a href="logout.php" class="nav-link-custom text-red-400 hover:bg-red-500/10">
                    <i class="fas fa-power-off icon"></i>
                    <span class="text nav-text">Keluar Sistem</span>
                </a>
            </li>

            <li class="list-none h-12 flex items-center bg-white/5 rounded-xl mt-4 relative transition-all duration-200">
                <div class="sun-moon h-full min-w-[45px] flex items-center justify-center relative">
                    <i class="fas fa-moon icon moon absolute transition-all duration-300"></i>
                    <i class="fas fa-sun icon sun absolute transition-all duration-300 opacity-0 text-amber-400"></i>
                </div>
                <span class="mode-text text text-white text-sm font-medium transition-opacity duration-300 nav-text">Dark Mode</span>

                <div class="toggle-switch absolute right-0 h-full min-w-[45px] flex items-center justify-center cursor-pointer">
                    <span class="switch relative h-[18px] w-[34px] rounded-full bg-slate-600 transition-all duration-200"></span>
                </div>
            </li>
        </div>
    </div>
</nav>

<style>
    /* --- SIDEBAR MECHANISM --- */
    .sidebar.close { width: 78px; }
    
    .sidebar.close .nav-text, 
    .sidebar.close .header-text,
    .sidebar.close .divider-text {
        opacity: 0;
        pointer-events: none;
    }

    .sidebar.close .toggle { transform: translateY(-50%) rotate(0deg); }
    .sidebar .toggle { transform: translateY(-50%) rotate(180deg); }

    .nav-link-custom {
        display: flex;
        align-items: center;
        height: 50px;
        border-radius: 12px;
        color: #94a3b8;
        transition: all 0.2s ease;
        text-decoration: none;
        margin-bottom: 4px;
    }

    .nav-link-custom .icon {
        min-width: 45px;
        display: flex;
        justify-content: center;
        font-size: 1.1rem;
    }

    .nav-link-custom .nav-text {
        font-size: 0.875rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .nav-link-custom:hover {
        background-color: rgba(255, 255, 255, 0.05);
        color: #fff;
    }

    .nav-link-custom.active {
        background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
        color: #fff !important;
        box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);
    }

    /* --- DARK MODE STYLE UPDATES --- */
    body.dark {
        background-color: #0f172a;
    }

    body.dark .switch { background-color: #6366f1; }
    body.dark .switch::before { left: 18px; background-color: #fff; }
    body.dark .sun { opacity: 1 !important; }
    body.dark .moon { opacity: 0 !important; }

    .switch::before {
        content: '';
        position: absolute;
        height: 12px;
        width: 12px;
        border-radius: 50%;
        top: 50%;
        left: 4px;
        transform: translateY(-50%);
        background-color: white;
        transition: all 0.3s ease;
    }
    
    .content-area {
        transition: all 0.3s ease;
    }
    
    /* Menyesuaikan margin konten utama saat sidebar close */
    .sidebar.close ~ .content-area {
        margin-left: 78px;
    }

    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<script>
    const body = document.querySelector('body'),
    sidebar = body.querySelector('nav.sidebar'),
    toggle = body.querySelector(".toggle"),
    modeSwitch = body.querySelector(".toggle-switch"),
    modeText = body.querySelector(".mode-text");

    // Jalankan mode saat page load (sebelum interaksi)
    if(localStorage.getItem("mode") === "dark") {
        body.classList.add("dark");
        modeText.innerText = "Light Mode";
    }

    // Toggle Sidebar
    toggle.addEventListener("click", () => {
        sidebar.classList.toggle("close");
    });

    // Dark Mode Logic
    modeSwitch.addEventListener("click", () => {
        body.classList.toggle("dark");
        
        if (body.classList.contains("dark")) {
            modeText.innerText = "Light Mode";
            localStorage.setItem("mode", "dark");
        } else {
            modeText.innerText = "Dark Mode";
            localStorage.setItem("mode", "light");
        }
    });
</script>
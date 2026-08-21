<!-- FitBuddy Dark / Light Mode Theme Script & Styles -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<script>
    tailwind.config = {
        darkMode: 'class'
    };

    // Initialize Theme immediately on page load
    (function() {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    })();

    function toggleTheme() {
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
        updateThemeUI();
    }

    function updateThemeUI() {
        const isDark = document.documentElement.classList.contains('dark');
        const icons = document.querySelectorAll('.theme-toggle-icon');
        const texts = document.querySelectorAll('.theme-toggle-text');
        
        icons.forEach(el => el.textContent = isDark ? '☀️' : '🌙');
        texts.forEach(el => el.textContent = isDark ? 'โหมดสว่าง' : 'โหมดมืด');
    }

    // 🌟 Ultra-Modern Sleek Modal Popups
    function confirmCancelJoin(leaveUrl) {
        if (typeof Swal === 'undefined') {
            if (confirm("คุณแน่ใจหรือไม่ที่จะยกเลิกการเข้าร่วมกิจกรรมนี้?")) {
                window.location.href = leaveUrl;
            }
            return;
        }

        Swal.fire({
            html: `
                <div class="text-center py-2 space-y-4">
                    <div class="w-16 h-16 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-500 mx-auto flex items-center justify-center text-2xl border border-rose-100 dark:border-rose-900/50 shadow-inner">
                        👋
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white tracking-tight">ยกเลิกการเข้าร่วมกิจกรรม?</h3>
                        <p class="text-xs text-slate-700 dark:text-slate-200 max-w-xs mx-auto leading-relaxed">
                            ตำแหน่งที่คุณจองในก๊วนนี้จะถูกเปิดคืนให้สมาชิกคนอื่น คุณสามารถกลับมากดเข้าร่วมใหม่ได้หากยังมีที่ว่าง
                        </p>
                    </div>
                    <div class="flex items-center justify-center gap-3 pt-2">
                        <button onclick="Swal.close()" class="px-5 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-semibold text-xs hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                            ย้อนกลับ
                        </button>
                        <a href="${leaveUrl}" class="px-5 py-2.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-lg shadow-rose-500/25 hover:scale-[1.02] transition">
                            ยืนยันยกเลิก
                        </a>
                    </div>
                </div>
            `,
            showConfirmButton: false,
            showCancelButton: false,
            background: 'transparent',
            customClass: {
                popup: 'rounded-3xl p-6 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800 shadow-2xl max-w-sm'
            }
        });
    }

    function confirmDelete(matchId) {
        if (typeof Swal === 'undefined') {
            if (confirm("กิจกรรมนี้จะถูกลบออกจากระบบและไม่สามารถกู้คืนได้!")) {
                window.location.href = 'delete-match.php?id=' + matchId;
            }
            return;
        }

        Swal.fire({
            html: `
                <div class="text-center py-3 space-y-4">
                    <div class="w-20 h-20 rounded-3xl bg-gradient-to-br from-red-500 to-rose-600 text-white mx-auto flex items-center justify-center text-3xl shadow-xl shadow-red-500/30">
                        🗑️
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">ลบกิจกรรมนี้?</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xs mx-auto leading-relaxed">
                            สมาชิกในทีมทั้งหมด <strong class="text-red-600">จะถูกนำออกจากกิจกรรม</strong><br>และไม่สามารถกู้คืนข้อมูลได้อีก
                        </p>
                    </div>
                    <div class="flex items-center justify-center gap-3 pt-1">
                        <button onclick="Swal.close()" class="px-6 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-semibold text-xs hover:bg-slate-200 dark:hover:bg-slate-700 transition border border-slate-200 dark:border-slate-700">
                            ยกเลิก
                        </button>
                        <a href="delete-match.php?id=${matchId}" class="px-6 py-2.5 rounded-2xl bg-gradient-to-r from-red-500 to-rose-600 hover:from-red-600 hover:to-rose-700 text-white font-bold text-xs shadow-lg shadow-red-500/30 hover:scale-[1.03] transition flex items-center gap-1.5">
                            <i class="fa-solid fa-trash-can text-[11px]"></i> ใช่, ลบเลย
                        </a>
                    </div>
                </div>
            `,
            showConfirmButton: false,
            showCancelButton: false,
            background: 'transparent',
            customClass: {
                popup: 'rounded-3xl p-6 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl border border-slate-200/80 dark:border-slate-800 shadow-2xl max-w-sm'
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateThemeUI();
        
        // 🕒 Live Clock and Date Widget Injection
        (function() {
            // Helper to get Thai Date string
            function getThaiDate(now) {
                const thaiDays = ['วันอาทิตย์ที่', 'วันจันทร์ที่', 'วันอังคารที่', 'วันพุธที่', 'วันพฤหัสบดีที่', 'วันศุกร์ที่', 'วันเสาร์ที่'];
                const thaiMonths = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
                
                const dayName = thaiDays[now.getDay()];
                const day = now.getDate();
                const month = thaiMonths[now.getMonth()];
                const year = now.getFullYear() + 543; // Buddhist Era
                return `${dayName} ${day} ${month} ${year}`;
            }

            // 1. Inject Desktop Clock into Sidebar
            const sidebar = document.querySelector('aside');
            if (sidebar) {
                const firstDiv = sidebar.querySelector('div');
                if (firstDiv) {
                    const clockCard = document.createElement('div');
                    clockCard.className = 'mt-6 p-4 rounded-3xl bg-slate-50 dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800/80 shadow-sm flex flex-col gap-1.5 select-none transition-all duration-300';
                    clockCard.innerHTML = `
                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                            <span class="flex items-center gap-1">⏱️ เวลาปัจจุบัน</span>
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        </div>
                        <div class="text-2xl font-bold font-mono text-slate-800 dark:text-slate-100 tracking-wider sidebar-live-time">
                            --:--:--
                        </div>
                        <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 sidebar-live-date truncate">
                            -- -- ----
                        </div>
                    `;
                    firstDiv.appendChild(clockCard);
                }
            }

            // 2. Inject Mobile Clock Pill next to Theme Toggle
            const themeToggles = document.querySelectorAll('button[onclick="toggleTheme()"]');
            themeToggles.forEach(btn => {
                const clockPill = document.createElement('div');
                clockPill.className = 'md:hidden flex items-center gap-1.5 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-3 py-2 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm text-xs font-semibold select-none';
                clockPill.innerHTML = `
                    <span class="text-indigo-500 animate-pulse text-[13px]">⏰</span>
                    <span class="mobile-live-time font-mono">--:--</span>
                `;
                btn.parentNode.insertBefore(clockPill, btn);
            });

            // Update Function
            function updateClocks() {
                const now = new Date();
                
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                
                const fullTimeStr = `${hours}:${minutes}:${seconds}`;
                const shortTimeStr = `${hours}:${minutes}`;
                
                const fullDateStr = getThaiDate(now);

                // Update desktop sidebars
                document.querySelectorAll('.sidebar-live-time').forEach(el => el.textContent = fullTimeStr);
                document.querySelectorAll('.sidebar-live-date').forEach(el => el.textContent = fullDateStr);

                // Update mobile pills
                document.querySelectorAll('.mobile-live-time').forEach(el => el.textContent = shortTimeStr);
            }

            updateClocks();
            setInterval(updateClocks, 1000);
        })();
    });
</script>

<style>
    /* Ultra-smooth Theme Transition Effect */
    html, body, .glass-card, aside, nav, div, main, button, input, select, textarea, span, p, h1, h2, h3, h4, h5, h6, a {
        transition: background-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), 
                    border-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), 
                    color 0.35s ease, 
                    box-shadow 0.45s ease !important;
    }

    /* Dark Mode Theme Overrides */
    .dark body {
        background-color: #090d16 !important;
        color: #f1f5f9 !important;
    }
    .dark .glass-card {
        background: rgba(15, 23, 42, 0.90) !important;
        border-color: rgba(51, 65, 85, 0.8) !important;
        color: #f8fafc !important;
    }
    .dark aside {
        background-color: rgba(15, 23, 42, 0.95) !important;
        border-color: rgba(30, 41, 59, 0.8) !important;
    }
    .dark .bg-white {
        background-color: #0f172a !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    .dark .bg-slate-50, .dark .bg-slate-100 {
        background-color: #1e293b !important;
        color: #f1f5f9 !important;
    }
    .dark .text-slate-900, .dark .text-slate-800, .dark .text-slate-700 {
        color: #f8fafc !important;
    }
    .dark .text-slate-600, .dark .text-slate-500 {
        color: #cbd5e1 !important;
    }
    .dark .text-slate-400 {
        color: #94a3b8 !important;
    }
    .dark .border-slate-100, .dark .border-slate-200, .dark .border-slate-200\/80, .dark .border-slate-200\/60 {
        border-color: #1e293b !important;
    }
    .dark input, .dark select, .dark textarea {
        background-color: #1e293b !important;
        color: #f8fafc !important;
        border-color: #334155 !important;
    }
    .dark nav.md\:hidden {
        background-color: rgba(15, 23, 42, 0.95) !important;
        border-color: #1e293b !important;
    }

    /* SweetAlert2 Premium Customizations */
    .swal2-popup {
        border-radius: 28px !important;
        background: #ffffff !important;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.03) !important;
        border: 1px solid rgba(226, 232, 240, 0.8) !important;
        padding: 2.2rem 1.8rem !important;
        font-family: 'Kanit', sans-serif !important;
    }
    .dark .swal2-popup {
        background: #0f172a !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    
    .swal2-title {
        font-size: 1.45rem !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        margin-top: 1.25rem !important;
    }
    .dark .swal2-title {
        color: #ffffff !important;
    }

    .swal2-html-container {
        font-size: 0.875rem !important;
        color: #64748b !important;
        line-height: 1.625 !important;
        margin-top: 0.75rem !important;
    }
    .dark .swal2-html-container {
        color: #94a3b8 !important;
    }

    /* 🎯 Premium Gradient Buttons */
    .swal2-confirm.swal2-styled {
        background: linear-gradient(135deg, #2563eb, #4f46e5) !important;
        border: none !important;
        border-radius: 16px !important;
        padding: 0.75rem 2rem !important;
        font-weight: 600 !important;
        font-size: 0.875rem !important;
        box-shadow: 0 4px 14px 0 rgba(37, 99, 235, 0.25) !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .swal2-confirm.swal2-styled:hover {
        box-shadow: 0 6px 20px 0 rgba(37, 99, 235, 0.38) !important;
        transform: translateY(-1.5px) !important;
    }
    .swal2-confirm.swal2-styled:active {
        transform: translateY(0) !important;
    }

    .swal2-cancel.swal2-styled {
        background: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 16px !important;
        padding: 0.75rem 2rem !important;
        font-weight: 600 !important;
        font-size: 0.875rem !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .dark .swal2-cancel.swal2-styled {
        background: #1e293b !important;
        color: #cbd5e1 !important;
        border-color: #334155 !important;
    }
    .swal2-cancel.swal2-styled:hover {
        background: #e2e8f0 !important;
        color: #334155 !important;
    }
    .dark .swal2-cancel.swal2-styled:hover {
        background: #334155 !important;
        color: #ffffff !important;
    }

    /* 🟢 Success Icon Premium Glow */
    .swal2-icon.swal2-success {
        border-color: #10b981 !important;
        box-shadow: 0 0 16px 0 rgba(16, 185, 129, 0.15) !important;
    }
    .swal2-icon.swal2-success .swal2-success-ring {
        border: .25em solid rgba(16, 185, 129, 0.18) !important;
    }
    .swal2-icon.swal2-success [class^=swal2-success-line] {
        background-color: #10b981 !important;
    }

    /* 🟡 Warning Icon Premium Glow */
    .swal2-icon.swal2-warning {
        border-color: #f59e0b !important;
        color: #f59e0b !important;
        box-shadow: 0 0 16px 0 rgba(245, 158, 11, 0.12) !important;
    }
</style>

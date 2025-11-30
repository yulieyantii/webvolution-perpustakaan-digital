document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.sidebar');

    // Tombol untuk buka/tutup sidebar:
    //  - brand PERPUSTAKAAN DIGITAL (#sidebarBrandToggle)
    //  - tombol burger (.sidebar-toggle) kalau masih ada
    const toggleButtons = document.querySelectorAll('#sidebarBrandToggle, .sidebar-toggle');

    if (sidebar && toggleButtons.length > 0) {
        toggleButtons.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                // Satu class saja untuk semua ukuran layar
                sidebar.classList.toggle('sidebar-open');
            });
        });
    }

    // ================= TAB NAV UNTUK ANGGOTA (ROLE: user) =================
    const tabLinks = document.querySelectorAll('.sidebar-nav a[data-target]');
    const sections = document.querySelectorAll('.tab-section');

    if (tabLinks.length > 0 && sections.length > 0) {
        const hashMap = {
            '#cek-ketersediaan': 'tab-cek',
            '#pengajuan-peminjaman': 'tab-cek',
            '#monitoring-status': 'tab-monitor',
            '#pengembalian-buku': 'tab-pengembalian',
            '#dashboard': 'tab-dashboard'
        };

        function setActiveSection(sectionId) {
            sections.forEach(sec => {
                if (sec.id === sectionId) {
                    sec.classList.add('tab-active');
                } else {
                    sec.classList.remove('tab-active');
                }
            });

            tabLinks.forEach(link => {
                const target = link.getAttribute('data-target');
                if (target === sectionId) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });
        }

        let initialId = 'tab-dashboard';
        if (window.location.hash && hashMap[window.location.hash]) {
            initialId = hashMap[window.location.hash];
        }
        setActiveSection(initialId);

        tabLinks.forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-target');
                if (!targetId) return;
                setActiveSection(targetId);
            });
        });
    }

    // ================= TOPIC GRID (CEK KETERSEDIAAN) =================
    const topicCards = document.querySelectorAll('.topic-card');
    const searchForm = document.querySelector('.topic-search-form');
    const searchInput = searchForm ? searchForm.querySelector('input[name="q"]') : null;

    if (topicCards.length > 0 && searchInput) {
        topicCards.forEach(card => {
            card.addEventListener('click', () => {
                const keyword = card.getAttribute('data-keyword') || '';
                searchInput.value = keyword.trim();
                searchForm.submit();
            });
        });
    }
});

// Konfirmasi hapus data
function confirmDelete() {
    return confirm('Yakin ingin menghapus data ini?');
}

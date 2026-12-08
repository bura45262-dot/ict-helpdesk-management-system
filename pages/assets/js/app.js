// Sidebar toggle
const menuToggle = document.getElementById('menuToggle');
const sidebarClose = document.getElementById('sidebarClose');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

function openSidebar() {
    sidebar?.classList.add('open');
    overlay?.classList.add('show');
}
function closeSidebar() {
    sidebar?.classList.remove('open');
    overlay?.classList.remove('show');
}
menuToggle?.addEventListener('click', () => {
    if (window.innerWidth <= 768) openSidebar();
    else sidebar?.classList.toggle('collapsed');
});
sidebarClose?.addEventListener('click', closeSidebar);
overlay?.addEventListener('click', closeSidebar);

// Modal
function showModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'flex';
}
function hideModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}
document.querySelectorAll('.modal-bg').forEach(bg => {
    bg.addEventListener('click', e => { if (e.target === bg) bg.style.display = 'none'; });
});

// Auto dismiss messages
setTimeout(() => {
    document.querySelectorAll('.msg').forEach(m => {
        m.style.transition = 'opacity .5s';
        m.style.opacity = '0';
        setTimeout(() => m.remove(), 500);
    });
}, 4000);

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const t = document.querySelector(a.getAttribute('href'));
        if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
    });
});

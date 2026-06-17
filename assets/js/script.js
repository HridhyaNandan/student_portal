// assets/js/script.js

// ── Delete Confirmation ────────────────────────
function confirmDelete(url) {
    if (confirm('Are you sure you want to delete this student? This action cannot be undone.')) {
        window.location.href = url;
    }
}

// ── Live Search (AJAX) ─────────────────────────
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('keyup', function () {
        const query = this.value.trim();
        fetch('students.php?search=' + encodeURIComponent(query) + '&ajax=1')
            .then(res => res.text())
            .then(html => {
                document.getElementById('studentTableBody').innerHTML = html;
            });
    });
}

// ── Image preview before upload ────────────────
const imageInput = document.getElementById('profile_image');
if (imageInput) {
    imageInput.addEventListener('change', function () {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = e => {
                const preview = document.getElementById('imagePreview');
                if (preview) preview.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
}

// ── Auto-dismiss alerts after 4s ──────────────
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    }, 4000);
});

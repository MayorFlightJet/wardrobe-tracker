// Sidebar toggle (mobile)
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('show');
});

// Auto-dismiss alert
document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => bootstrap.Alert.getOrCreateInstance(el)?.close(), 4000);
});

// Confirm delete
document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', e => {
        if (!confirm('Yakin ingin menghapus data ini?')) e.preventDefault();
    });
});

// ── FOTO UPLOAD PREVIEW ──────────────────────────────────────
function initPhotoPreview(inputId, previewId) {
    const input   = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    if (!input || !preview) return;

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;

        // Validasi tipe
        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) {
            showPhotoError(input, preview, 'Format tidak didukung. Gunakan JPG, PNG, atau WEBP.');
            return;
        }

        // Validasi ukuran (2MB)
        if (file.size > 2 * 1024 * 1024) {
            showPhotoError(input, preview, 'Ukuran file maksimal 2MB.');
            return;
        }

        clearPhotoError(input);
        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML = `
                <div class="position-relative d-inline-block mt-2">
                    <img src="${e.target.result}"
                         style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:2px solid #dee2e6">
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0
                            rounded-circle p-0" style="width:22px;height:22px;line-height:1"
                            id="removePhoto">
                        <i class="bi bi-x" style="font-size:.75rem"></i>
                    </button>
                </div>
                <div class="text-muted small mt-1">${file.name} (${(file.size/1024).toFixed(1)} KB)</div>`;

            document.getElementById('removePhoto')?.addEventListener('click', () => {
                input.value = '';
                preview.innerHTML = '';
            });
        };
        reader.readAsDataURL(file);
    });
}

function showPhotoError(input, preview, msg) {
    input.value = '';
    input.classList.add('is-invalid');
    preview.innerHTML = `<div class="text-danger small mt-1"><i class="bi bi-exclamation-circle"></i> ${msg}</div>`;
}

function clearPhotoError(input) {
    input.classList.remove('is-invalid');
}

// Init semua halaman yang punya file input foto
initPhotoPreview('photoInput', 'photoPreview');
import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Toggle input edit nama (bucket, folder, file) hanya saat tombol diklik
    document.querySelectorAll('[data-rename-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-rename-toggle');
            const editor = targetId ? document.getElementById(targetId) : null;
            if (!editor) return;

            const willOpen = !editor.classList.contains('is-open');

            // Tutup editor lain agar tampilan tetap ringkas
            document.querySelectorAll('.rename-editor.is-open').forEach((openEditor) => {
                if (openEditor !== editor) {
                    openEditor.classList.remove('is-open');
                    const otherBtn = document.querySelector(`[data-rename-toggle="${openEditor.id}"]`);
                    if (otherBtn) otherBtn.style.display = '';
                }
            });

            if (willOpen) {
                editor.classList.add('is-open');
                button.style.display = 'none';
                const input = editor.querySelector('input[type="text"]');
                if (input) {
                    input.focus();
                    input.select();
                }
            } else {
                editor.classList.remove('is-open');
                button.style.display = '';
            }
        });
    });

    document.querySelectorAll('[data-rename-cancel]').forEach((cancelBtn) => {
        cancelBtn.addEventListener('click', () => {
            const targetId = cancelBtn.getAttribute('data-rename-cancel');
            const editor = targetId ? document.getElementById(targetId) : null;
            if (!editor) return;

            editor.classList.remove('is-open');
            const toggleBtn = document.querySelector(`[data-rename-toggle="${editor.id}"]`);
            if (toggleBtn) toggleBtn.style.display = '';
        });
    });

    // 2. Drag-and-drop & file selection preview
    const dropzone = document.getElementById('dropzone-area');
    const fileInput = document.getElementById('file-upload-input');
    const fileListPreview = document.getElementById('selected-files-preview');

    if (!dropzone || !fileInput) {
        return;
    }

    const renderSelectedFiles = (files) => {
        if (!fileListPreview) return;
        if (!files || files.length === 0) {
            fileListPreview.textContent = 'Belum ada file dipilih.';
            return;
        }
        const names = Array.from(files).map((f) => `${f.name} (${Math.max(1, Math.ceil(f.size / 1024))} KB)`);
        fileListPreview.textContent = 'File dipilih: ' + names.join(', ');
    };

    dropzone.addEventListener('click', () => fileInput.click());

    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer && e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            renderSelectedFiles(e.dataTransfer.files);
        }
    });

    fileInput.addEventListener('change', () => {
        renderSelectedFiles(fileInput.files);
    });
});
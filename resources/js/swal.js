import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

// Satu SweetAlert untuk seluruh proyek. Warna ikut tema gitcafe (terang/gelap) lewat CSS di app.css.
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (t) => {
        t.addEventListener('mouseenter', Swal.stopTimer);
        t.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

window.Swal = Swal;
window.Toast = Toast;

// Konfirmasi: <form data-confirm="Hapus menu ini?" [data-confirm-title] [data-confirm-button]>
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form.dataset.confirm || form.dataset.confirmed) return;
    e.preventDefault();

    const { isConfirmed } = await Swal.fire({
        icon: 'warning',
        titleText: form.dataset.confirmTitle || 'Yakin?',
        text: form.dataset.confirm,
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmButton || 'Ya, hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
        customClass: { confirmButton: 'swal2-danger' },
    });

    if (isConfirmed) {
        form.dataset.confirmed = '1';
        HTMLFormElement.prototype.submit.call(form);
    }
});

// Pesan flash dari server: <div id="flash" data-success="..." data-error="..."> di layout.
document.addEventListener('DOMContentLoaded', () => {
    const flash = document.getElementById('flash');
    if (flash?.dataset.success) Toast.fire({ icon: 'success', titleText: flash.dataset.success });
    if (flash?.dataset.error) Swal.fire({ icon: 'error', titleText: 'Gagal', text: flash.dataset.error });
});

<?php
/**
 * Shared Footer Layout with Universal In-System Confirmation Modals
 * Web-Based Attendance Monitoring System with Automated DTR Generation
 * Computer Laboratory, Camiguin Polytechnic State College (CPSC)
 */
?>
</div> <!-- End of d-flex -->

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 for modern in-system confirmation alerts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* Dark Theme Styling for In-System SweetAlert2 Modals */
    .swal2-popup.cpsc-swal {
        background: #1a1a2e !important;
        border: 1px solid #2d2d48 !important;
        border-radius: 16px !important;
        color: #f8f9fa !important;
        box-shadow: 0 15px 50px rgba(0, 0, 0, 0.7) !important;
    }
    .swal2-title {
        color: #ffffff !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        font-weight: 700 !important;
    }
    .swal2-html-container {
        color: #a0a0b8 !important;
        font-size: 14.5px !important;
    }
    .swal2-actions button {
        border-radius: 10px !important;
        padding: 10px 22px !important;
        font-weight: 600 !important;
        font-size: 14px !important;
    }
</style>

<script>
    // Auto dismiss alert after 4 seconds
    setTimeout(function() {
        let alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            let bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 4000);

    // Universal In-System Form Confirmation (Replaces Native Chrome Popups)
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (form.dataset.confirm && !form.dataset.confirmed) {
            e.preventDefault();
            const msg = form.dataset.confirm;
            const title = form.dataset.confirmTitle || 'Are you sure?';
            const icon = form.dataset.confirmIcon || 'warning';
            const confirmBtnText = form.dataset.confirmBtn || 'Yes, Proceed';
            const confirmBtnColor = form.dataset.confirmColor || '#e74c3c';

            Swal.fire({
                title: title,
                text: msg,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: confirmBtnColor,
                cancelButtonColor: '#35354f',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'cpsc-swal'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = "true";
                    form.submit();
                }
            });
        }
    });

    // Universal In-System Link/Button Confirmation
    document.addEventListener('click', function(e) {
        const target = e.target.closest('[data-confirm-href]');
        if (target) {
            e.preventDefault();
            const url = target.dataset.confirmHref;
            const msg = target.dataset.confirm || 'Are you sure you want to proceed?';
            const title = target.dataset.confirmTitle || 'Please Confirm';
            const icon = target.dataset.confirmIcon || 'question';
            const confirmBtnText = target.dataset.confirmBtn || 'Confirm';
            const confirmBtnColor = target.dataset.confirmColor || '#e74c3c';

            Swal.fire({
                title: title,
                text: msg,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: confirmBtnColor,
                cancelButtonColor: '#35354f',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'cpsc-swal'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }
    });
</script>
</body>
</html>

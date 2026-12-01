<?php
/**
 * includes/footer.php - Pie de página y scripts globales
 */
?>
    </main>

    <!-- Pie de página -->
    <footer class="bg-slate-900 border-t border-slate-800 text-slate-400 py-4 text-xs text-center">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row justify-between items-center space-y-2 sm:space-y-0">
            <div>
                <span class="font-bold text-slate-200">Cashea Pagos</span> &copy; <?= date('Y') ?> &bull; Sistema de Control de Asistencia
            </div>
            <div class="flex items-center space-x-2 text-amber-400 font-semibold">
                <i class="fa-solid fa-code text-xs"></i>
                <span>Elaborado por Anderson Rey supervisor de Cashea</span>
            </div>
        </div>
    </footer>

    <!-- Notificaciones Toast con SweetAlert2 -->
    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        function showSuccessToast(message) {
            Toast.fire({
                icon: 'success',
                title: message
            });
        }

        function showErrorToast(message) {
            Toast.fire({
                icon: 'error',
                title: message
            });
        }

        function showWarningToast(message) {
            Toast.fire({
                icon: 'warning',
                title: message
            });
        }
    </script>
</body>
</html>

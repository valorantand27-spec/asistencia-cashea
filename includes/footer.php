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
                <span class="font-bold text-slate-200">Cashea Pagos</span> &copy; <?= date('Y') ?> &bull; Sistema de Control de Asistencia y Mitigación de Errores
            </div>
            <div class="flex items-center space-x-4">
                <span class="inline-flex items-center text-emerald-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block mr-1.5 animate-pulse"></span>
                    Base de Datos Activa (SQLite/MySQL)
                </span>
                <span>Regla 3 semanas activa</span>
                <span>Alerta 3 E continuas activa</span>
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

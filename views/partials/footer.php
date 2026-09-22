<!-- Pie de página Institucional -->
    <footer class="footer mt-auto py-3 bg-white border-top">
        <div class="container-fluid px-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <span class="text-muted small">
                    &copy; <?= date('Y') ?> <strong>Saint Patrick School</strong>. Todos los derechos reservados.
                </span>
                <span class="text-muted small">
                    Sistema de Control de Útiles v2.0
                </span>
            </div>
        </div>
    </footer>

    <!-- Inyección global de constante BASE_URL para archivos JS externos -->
    <script>
        window.BASE_URL = '<?= BASE_URL ?>';
    </script>

    <!-- Chart.js para gráficos estadísticos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Bootstrap Bundle con Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS globales de la aplicación -->
    <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/dashboard.js"></script>
</body>
</html>
<!-- Footer -->
<footer class="bg-dark mt-5 py-4" style="background-color: #5C4033 !important; color: #D2B48C; margin-left: 250px; margin-top: 60px;">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-0">&copy; 2024 Cultural Preservation Platform. All rights reserved.</p>
                <small>San Juan, Batangas Cultural Heritage Project</small>
            </div>
            <div class="col-md-6 text-md-end">
                <small>Version 1.0.0 | Last Updated: <span id="lastUpdated"></span></small>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Update last updated time
    document.getElementById('lastUpdated').textContent = new Date().toLocaleDateString();
    
    // Auto-hide alerts
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            if (!alert.classList.contains('alert-permanent')) {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            }
        });
    });
</script>

</body>
</html>
</main>


<footer class="site-footer">
    <div class="container footer-inner">
        <!-- Left Side -->
        <div class="footer-left">
            <p>&copy; 2026 StudySpace &middot; Taylor's University Library &middot; ITS30605 Web Programming</p>
        </div>

        <!-- Right Side -->
        <div class="footer-right">
            <p class="footer-time">
                <strong>Current Time:</strong> <span id="live-datetime"></span>
            </p>
        </div>
    </div>
</footer>

<script>
    function updateDateTime() {
        const now = new Date();
        const options = { 
            weekday: 'short', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric', 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit' 
        };
        document.getElementById('live-datetime').textContent = now.toLocaleString('en-MY', options);
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);
</script>


    <script src="app.js?v=<?php echo (int) @filemtime(__DIR__ . '/app.js'); ?>"></script>
    <?php foreach ($page_scripts ?? [] as $script): ?>
        <script src="<?php echo e($script); ?>"></script>
    <?php endforeach; ?>
</body>
</html>

        </div>
    </footer>

    <script src="app.js?v=<?php echo (int) @filemtime(__DIR__ . '/app.js'); ?>"></script>
    <?php foreach ($page_scripts ?? [] as $script): ?>
        <script src="<?php echo e($script); ?>"></script>
    <?php endforeach; ?>
</body>
</html>

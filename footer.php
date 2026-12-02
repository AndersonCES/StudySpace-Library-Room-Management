</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-left">
            <p>&copy; 2026 StudySpace &middot; Taylor's University Library &middot; ITS30605 Web Programming</p>
        </div>
        <div class="footer-right">
            <p class="footer-time">
                <strong>Current Time:</strong> <span id="footer-clock"></span>
            </p>
        </div>
    </div>
</footer>

<script src="app.js?v=<?php echo (int) @filemtime(__DIR__ . '/app.js'); ?>"></script>
<?php foreach ($page_scripts ?? [] as $script): ?>
    <script src="<?php echo e($script); ?>"></script>
<?php endforeach; ?>
</body>
</html>
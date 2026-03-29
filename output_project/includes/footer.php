</main>
<!-- ─── Footer ─── -->
<footer class="footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> TripSplit &mdash; Travel Expense Splitter. University Project.</p>
        <div class="footer-links">
            <a href="<?= BASE_URL ?>">Home</a>
            <a href="<?= BASE_URL ?>/search.php">Search</a>
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>

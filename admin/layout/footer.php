<?php
/**
 * ================================================================
 * STOKPRO - Admin Panel Footer Layout
 * Tüm admin sayfalarında kullanılan alt kısım
 * ================================================================
 */

$currentPage = basename($_SERVER['PHP_SELF']);
?>
            </div><!-- .content-area -->
        </div><!-- .main-content -->
    </div><!-- .admin-wrapper -->
    
    <!-- JavaScript -->
    <script src="../assets/js/app.js"></script>
    <script src="../assets/js/charts.js"></script>
    
    <?php if (isset($pageScripts)): ?>
    <!-- Sayfa Özel Scriptleri -->
    <?= $pageScripts ?>
    <?php endif; ?>
</body>
</html>


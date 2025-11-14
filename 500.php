<?php
/**
 * 500 - Server Error
 *
 * Generic server error page. Minimal output and shared header/footer are used
 * so administrators can customize the look centrally.
 */

$page_title = "Server Error";
require_once __DIR__ . '/includes/header.php';
?>

<div style="text-align: center; padding: 100px 20px;">
    <div style="font-size: 6rem; color: var(--danger); margin-bottom: 20px;">
        <i class="fas fa-exclamation-circle"></i>
    </div>
    <h1>500 - Server Error</h1>
    <p>Something went wrong on our end. Please try again later.</p>
    <a href="index.php" class="btn">Go Home</a>
</div>

<?php include 'includes/footer.php'; ?>


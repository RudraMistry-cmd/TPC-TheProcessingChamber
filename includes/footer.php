<?php
/**
 * includes/footer.php
 *
 * Site footer template included at the bottom of public pages. Keep markup
 * simple and avoid heavy server-side logic here.
 */
?>
</main>
<footer class="site-footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-column">
                <h3>Shop</h3>
                <ul>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=1"><i class="fas fa-fan"></i> Cooling</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=2"><i class="fas fa-desktop"></i> Graphics Cards</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=3"><i class="fas fa-memory"></i> Memory</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=4"><i class="fas fa-microchip"></i> Motherboards</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=5"><i class="fas fa-bolt"></i> Power Supplies</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=6"><i class="fas fa-microchip"></i> Processors</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php?category=7"><i class="fas fa-hdd"></i> Storage</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h3>Company</h3>
                <ul>
                    <li><a href="#"><i class="fas fa-info-circle"></i> About Us</a></li>
                    <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/contact.php"><i class="fas fa-phone"></i> Contact Us</a></li>
                    <li><a href="#"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    <li><a href="#"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                    <li><a href="#"><i class="fas fa-exchange-alt"></i> Returns & Refunds</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h3>Contact Info</h3>
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>support@processingchamber.com</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <span>+91 9876543210</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>123 Tech Park, Bangalore, India</span>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <h4>Follow Us</h4>
                    <div style="display: flex; gap: 15px; margin-top: 10px;">
                        <a href="#" style="color: #ddd; font-size: 1.5rem;"><i class="fab fa-facebook"></i></a>
                        <a href="#" style="color: #ddd; font-size: 1.5rem;"><i class="fab fa-twitter"></i></a>
                        <a href="#" style="color: #ddd; font-size: 1.5rem;"><i class="fab fa-instagram"></i></a>
                        <a href="#" style="color: #ddd; font-size: 1.5rem;"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2023 The Processing Chamber. All rights reserved.</p>
        </div>
    </div>
</footer>
<script src="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/assets/js/script.js"></script>
<script src="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/assets/js/dark-mode.js"></script>
<script src="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/assets/js/fa-fallback.js"></script>
</body>
</html>


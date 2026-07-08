       </div>
    </main>

    <?php if (!isset($baseURL)) { include_once dirname(__FILE__) . '/auth.php'; $baseURL = getBaseURL(); } ?>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><?php echo __('brand_name'); ?></h5>
                    <p><?php echo __('footer_tagline'); ?></p>
                </div>
                <div class="col-md-4">
                    <h5><?php echo __('quick_links'); ?></h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white text-decoration-none"><?php echo __('about_us'); ?></a></li>
                        <li><a href="#" class="text-white text-decoration-none"><?php echo __('contact'); ?></a></li>
                        <li><a href="#" class="text-white text-decoration-none"><?php echo __('privacy_policy'); ?></a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5><?php echo __('contact_info'); ?></h5>
                    <p>
                        <i class="fas fa-phone"></i> +94 123 456 789<br>
                        <i class="fas fa-envelope"></i> info@hardwarestore.lk
                    </p>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-12 text-center">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo __('app_name'); ?>. <?php echo __('all_rights_reserved'); ?></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo $baseURL; ?>/assets/js/script.js"></script>
</body>
</html>

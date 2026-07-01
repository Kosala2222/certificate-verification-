<?php
/**
 * CPSTL Certificate Verification System
 * Admin Layout Footer — Matches new full-page design
 */
?>
        </div> <!-- /#content -->

        <!-- Footer -->
        <footer style="padding:12px 36px; background:#fff; border-top:1px solid #e5e7eb; text-align:center; flex-shrink:0;">
            <span style="font-size:0.78rem; color:#9ca3af; font-weight:500;">
                &copy; <?php echo date('Y'); ?> Ceylon Petroleum Storage Terminals Limited (CPSTL). All Rights Reserved.
            </span>
        </footer>

    </div> <!-- /#main -->
</div> <!-- /#shell -->

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const shell = document.getElementById("shell");
    const toggle = document.getElementById("sidebar-toggle");
    const overlay = document.getElementById("mobile-overlay");
    const isMobile = () => window.innerWidth <= 900;

    if (toggle) {
        toggle.addEventListener("click", function(e) {
            e.preventDefault();
            if (isMobile()) {
                shell.classList.toggle("mobile-open");
            } else {
                shell.classList.toggle("sidebar-collapsed");
            }
        });
    }

    // Close sidebar on mobile overlay click
    window.closeMobileSidebar = function() {
        shell.classList.remove("mobile-open");
    };

    // Handle window resize
    window.addEventListener("resize", function() {
        if (!isMobile()) {
            shell.classList.remove("mobile-open");
        }
    });
});
</script>
</body>
</html>

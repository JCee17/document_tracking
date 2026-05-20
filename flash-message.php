<?php
// flash-message.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['flash_success']) || isset($_SESSION['flash_error'])):
?>
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div id="flash-message" 
             class="bg-green-100 text-green-800 border border-green-300 p-3 rounded mb-4 transition-opacity duration-1000">
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
        </div>
    <?php unset($_SESSION['flash_success']); endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div id="flash-message" 
             class="bg-red-100 text-red-800 border border-red-300 p-3 rounded mb-4 transition-opacity duration-1000">
            <?= htmlspecialchars($_SESSION['flash_error']) ?>
        </div>
    <?php unset($_SESSION['flash_error']); endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const flash = document.getElementById('flash-message');
            if (flash) {
                setTimeout(() => {
                    flash.classList.add('opacity-0');
                    setTimeout(() => flash.remove(), 1000);
                }, 3000);
            }
        });
    </script>
<?php endif; ?>

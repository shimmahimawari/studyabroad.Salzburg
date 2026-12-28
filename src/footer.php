<a href="#top" aria-label="一番上へ"
   class="fixed bottom-6 right-6 w-14 h-14 rounded-full bg-brown text-white text-2xl flex items-center justify-center">▲</a>
   <?php if (function_exists('is_logged_in') && is_logged_in()): ?>
  <form method="post" action="/logout.php" class="text-center py-4">
    <button type="submit" class="underline text-sm">ログアウト</button>
  </form>
<?php endif; ?>
<footer class="bg-brown text-white text-center text-sm py-6">© POSSE, All rights reserved</footer>
<script src="js/script.js"></script>
</body>
</html>
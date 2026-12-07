<?php if (isset($_SESSION['flash'])): ?>
  <?php foreach ($_SESSION['flash'] as $message): ?>
    <div class="flash <?= e($message['type']) ?>">
      <?= e($message['message']) ?>
    </div>
  <?php endforeach; ?>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
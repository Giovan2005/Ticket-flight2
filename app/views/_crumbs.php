<?php if (isset($crumbs)): ?>
  <nav class="crumbs" aria-label="Fil d'Ariane">
    <?php
    $premier = true;
    foreach ($crumbs as $miette) {
        if (!$premier) { echo ' › '; }
        $premier = false;
        if ($miette[1]) {
            echo '<a href="' . e($miette[1]) . '">' . e($miette[0]) . '</a>';
        } else {
            echo e($miette[0]);
        }
    }
    ?>
  </nav>
<?php endif; ?>
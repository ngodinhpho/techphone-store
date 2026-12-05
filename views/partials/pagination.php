<?php
/** Phân trang giữ nguyên query string. Biến: $pager (từ paginate()) */
if ($pager['pages'] <= 1) return;
$cur = $pager['page']; $last = $pager['pages'];
$window = array_unique(array_filter([1, $cur - 2, $cur - 1, $cur, $cur + 1, $cur + 2, $last], fn($n) => $n >= 1 && $n <= $last));
sort($window);
?>
<nav aria-label="Phân trang" class="mt-4"><ul class="pagination justify-content-center">
  <li class="page-item <?= $cur <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $cur > 1 ? e(query_with(['page' => $cur - 1])) : '#' ?>" aria-label="Trang trước"><i class="fa-solid fa-chevron-left"></i></a></li>
  <?php $prev = 0; foreach ($window as $n): ?>
    <?php if ($n - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
    <li class="page-item <?= $n === $cur ? 'active' : '' ?>"><a class="page-link" href="<?= e(query_with(['page' => $n])) ?>"><?= $n ?></a></li>
    <?php $prev = $n; endforeach; ?>
  <li class="page-item <?= $cur >= $last ? 'disabled' : '' ?>"><a class="page-link" href="<?= $cur < $last ? e(query_with(['page' => $cur + 1])) : '#' ?>" aria-label="Trang sau"><i class="fa-solid fa-chevron-right"></i></a></li>
</ul></nav>

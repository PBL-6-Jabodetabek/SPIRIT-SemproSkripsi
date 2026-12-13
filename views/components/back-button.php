<?php
//  Standarisasi tombol kembali.
$href = (string) ($backHref ?? (defined('BASE_URL') ? BASE_URL . '/dashboard' : '/dashboard'));
$label = trim((string) ($backLabel ?? 'Kembali'));
?>
<a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
  class="inline-flex items-center gap-2 rounded-md text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
  <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M19 12H5"></path>
    <path d="m12 19-7-7 7-7"></path>
  </svg>
  <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
</a>
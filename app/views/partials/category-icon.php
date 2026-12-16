<?php
$slug = $category['slug'] ?? '';
?>
<svg class="cat-svg" viewBox="0 0 48 48" aria-hidden="true">
    <?php if ($slug === 'for-her'): ?>
        <path d="M20 14h8v3.2c3.2.8 5.5 3.6 5.5 7.1V34c0 2.2-1.8 4-4 4H18.5c-2.2 0-4-1.8-4-4V24.3c0-3.5 2.3-6.3 5.5-7.1V14z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
        <path d="M20.5 14V11.5A3.5 3.5 0 0 1 24 8a3.5 3.5 0 0 1 3.5 3.5V14" fill="none" stroke="currentColor" stroke-width="1.8"/>
    <?php elseif ($slug === 'for-him'): ?>
        <rect x="18" y="8" width="12" height="7" rx="1.4" fill="none" stroke="currentColor" stroke-width="1.8"/>
        <path d="M16 18h16l-1.2 16.2A3 3 0 0 1 27.8 37H20.2a3 3 0 0 1-3-2.8L16 18z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
    <?php elseif ($slug === 'signature'): ?>
        <path d="M24 7l1.6 4.8H30l-3.8 2.8 1.5 4.7L24 16.6 20.3 19.3l1.5-4.7L18 11.8h4.4L24 7z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
        <path d="M18 24h12v12a3 3 0 0 1-3 3h-6a3 3 0 0 1-3-3V24z" fill="none" stroke="currentColor" stroke-width="1.8"/>
        <path d="M20 24v-2.2A4 4 0 0 1 24 18a4 4 0 0 1 4 3.8V24" fill="none" stroke="currentColor" stroke-width="1.8"/>
    <?php else: ?>
        <path d="M20 14h8v3.2c3.2.8 5.5 3.6 5.5 7.1V34c0 2.2-1.8 4-4 4H18.5c-2.2 0-4-1.8-4-4V24.3c0-3.5 2.3-6.3 5.5-7.1V14z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
        <path d="M21 10h6v4h-6z" fill="none" stroke="currentColor" stroke-width="1.8"/>
    <?php endif; ?>
</svg>

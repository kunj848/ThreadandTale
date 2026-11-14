<?php
$pageTitle = "Thread & Tale — Haute Couture & Luxury Fashion";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 4rem 1.5rem; text-align: center;">
    <div style="max-width: 600px; margin: 0 auto;">
        <span style="font-size: 0.75rem; letter-spacing: 0.25em; text-transform: uppercase; color: var(--tt-gold, #C6A15B); font-weight: 600;">Thread &amp; Tale Haute Couture</span>
        <h1 style="font-family: var(--font-heading, 'Playfair Display', serif); font-size: clamp(2rem, 4vw, 3rem); color: var(--tt-espresso, #2D211C); margin: 1rem 0; font-weight: 500;">
            Wear Your Story
        </h1>
        <p style="color: var(--tt-muted, #81786E); font-size: 1rem; line-height: 1.7; margin-bottom: 2rem;">
            Timeless Indian fashion, handcrafted luxury weaves, and bespoke tailoring.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?= base_url('client/products.php') ?>" class="tt-btn tt-btn-primary" style="padding: 0.85rem 2rem; border-radius: var(--tt-radius-full, 50px); background: var(--tt-espresso, #2D211C); color: var(--tt-gold-light, #DFC894); text-decoration: none; font-weight: 500;">
                Explore Catalog
            </a>
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="tt-btn tt-btn-outline" style="padding: 0.85rem 2rem; border-radius: var(--tt-radius-full, 50px); border: 1px solid var(--tt-border, #E8E0D4); color: var(--tt-espresso, #2D211C); text-decoration: none; font-weight: 500;">
                Women's Edit
            </a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

const HOMEPAGE_BRAND = 'rishtaywaali';

function homepage_start(string $title, ?array $user = null, string $brand = HOMEPAGE_BRAND): void
{
    $safeTitle = e($title);
    $isHomepage = basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === 'index.php';
    $bodyClass = $isHomepage ? ' class="site-home"' : '';
    $mainClass = $isHomepage ? 'container home-container' : 'container';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . $safeTitle . ' — ' . e($brand) . '</title><link rel="stylesheet" href="/assets/homepage-original.css?v=' . (int)filemtime(__DIR__ . '/../assets/homepage-original.css') . '"></head><body' . $bodyClass . '>';
    echo '<header class="top"><div class="homepage-header-brand"><a class="brand brand-logo-link" href="/index.php"><img class="brand-logo" src="/assets/rishtaywaali-logo.png" alt="' . e($brand . ' Muslim Matrimonials') . '"></a>'
        . '<span class="release-version">' . e(trim(file_get_contents(__DIR__ . '/release-version.txt'))) . '</span></div><nav>';
    if ($user) {
        echo '<a href="dashboard.php">Dashboard</a><a href="profiles.php">Profiles</a>';
        if ($user['role'] === 'admin') {
            echo '<a href="admin.php">Admin</a>';
        } else {
            echo '<a href="edit-profile.php">My profile</a>';
        }
        echo '<a href="contact.php">Contact Us</a><a href="logout.php">Log out</a>';
    } else {
        echo '<a href="index.php#plans">Plans</a><a href="contact.php">Contact Us</a><a href="login.php">Log in</a><a class="nav-join" href="register.php">Join</a>';
    }
    echo '</nav></header><main class="' . $mainClass . '">';
}

function homepage_end(string $brand = HOMEPAGE_BRAND): void
{
    $isHomepage = basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === 'index.php';
    if ($isHomepage) {
        echo '</main><footer class="site-footer"><div class="home-shell footer-grid">'
            . '<div class="footer-about"><a class="brand brand-logo-link footer-logo-link" href="/index.php"><img class="brand-logo" src="/assets/rishtaywaali-logo.png" alt="' . e($brand . ' Muslim Matrimonials') . '"></a>'
            . '<p>Thoughtful introductions for people looking to build a life together.</p></div>'
            . '<div><h2>Explore</h2><a href="/index.php#available-profiles">Available profiles</a><a href="/index.php#plans">Membership plans</a></div>'
            . '<div><h2>Your account</h2><a href="/register.php">Create an account</a><a href="/login.php">Log in</a></div>'
            . '</div><div class="home-shell footer-bottom">© ' . date('Y') . ' ' . e($brand) . ' · Trust, respect, and meaningful introductions</div>'
            . '<div class="site-footer-linkbar"><nav class="footer-links" aria-label="Policies and support">' . site_footer_links() . '</nav></div></footer>';
    } else {
        echo '</main><footer class="footer"><div>' . e($brand) . ' · Trust, respect, and meaningful introductions</div>'
            . '<nav class="footer-links" aria-label="Policies and support">' . site_footer_links() . '</nav></footer>';
    }
    echo '</body></html>';
}

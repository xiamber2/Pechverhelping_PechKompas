<?php
$roleLabels = [
    'admin' => 'Medewerker',
    'helper' => 'Pechverhelper',
    'customer' => 'Klant',
];
$roleLabel = $roleLabels[$_SESSION['role'] ?? ''] ?? 'Gebruiker';

// Menu per rol. Voorlopig heeft alleen de medewerker meerdere pagina's.
$menus = [
    'customer' => [
        'customer.php' => 'Pechhulp',
        'vehicles.php' => 'Mijn voertuigen',
    ],
    'admin' => [
        'admin.php' => 'Oproepen',
        'customers.php' => 'Klanten',
        'stats.php' => 'Jaaroverzicht',
    ],
];
$menu = $menus[$_SESSION['role'] ?? ''] ?? [];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<header class="topbar">
    <a href="index.php"><img src="Images/Logo.png" alt="PechKompas" class="topbar__logo"></a>
    <?php if (count($menu) > 0): ?>
        <nav class="topbar__nav" aria-label="Hoofdmenu">
            <?php foreach ($menu as $page => $label): ?>
                <a href="<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>" class="topbar__link"<?= $page === $currentPage ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div class="topbar__user">
        <span class="topbar__name"><?= htmlspecialchars($_SESSION['firstname'], ENT_QUOTES, 'UTF-8') ?> <span class="badge badge--yellow"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span></span>
        <form action="logout.php" method="post">
            <button type="submit" class="btn btn--outline">Uitloggen</button>
        </form>
    </div>
</header>

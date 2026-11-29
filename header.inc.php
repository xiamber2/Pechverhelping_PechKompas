<?php
$roleLabels = [
    'admin' => 'Medewerker',
    'helper' => 'Pechverhelper',
    'customer' => 'Klant',
];
$roleLabel = $roleLabels[$_SESSION['role'] ?? ''] ?? 'Gebruiker';
?>
<header class="topbar">
    <a href="index.php"><img src="Images/Logo.png" alt="PechKompas" class="topbar__logo"></a>
    <div class="topbar__user">
        <span class="topbar__name"><?= htmlspecialchars($_SESSION['firstname'], ENT_QUOTES, 'UTF-8') ?> <span class="badge badge--yellow"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span></span>
        <form action="logout.php" method="post">
            <button type="submit" class="btn btn--outline">Uitloggen</button>
        </form>
    </div>
</header>

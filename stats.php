<?php
require_once __DIR__ . '/bootstrap.php';

use PechKompas\Report;
use PechKompas\User;

if (!User::hasRole('admin')) {
    header('Location: index.php');
    exit;
}

$year = filter_var($_GET['year'] ?? date('Y'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1000, 'max_range' => 9999]
]);
$dataYears = Report::yearsWithData();
$hasData = in_array($year, $dataYears, true);
$report = $hasData ? Report::forYear($year) : [];
$currentYear = (int) date('Y');
$bounds = array_merge($dataYears, [$currentYear - 1, $currentYear + 1]);
$years = range(max($bounds), min($bounds));
if ($year !== false && !in_array($year, $years, true)) {
    $years[] = $year;
    rsort($years);
}
$labels = [
    'customers' => 'Actieve klanten', 'helpers' => 'Actieve pechverhelpers', 'call_count' => 'Oproepen',
    'membership_income' => 'Lidgeld', 'extra_income' => 'Inkomsten uit extra oproepen',
    'call_costs' => 'Kosten afgehandelde oproepen', 'profit' => 'Winst'
];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jaaroverzicht – PechKompas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php include __DIR__ . '/stylesheet.inc.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/header.inc.php'; ?>
    <main class="dashboard">
        <div class="dashboard__head">
        <div>
            <h1 class="dashboard__title">Jaaroverzicht</h1>
            <p class="dashboard__text">De telling omvat klanten en helpers die nu actief zijn en uiterlijk in het gekozen jaar zijn geregistreerd.</p>
        </div>
        <form method="get" class="report-filter">
            <label for="year">Jaar</label>
            <select id="year" name="year" onchange="this.form.requestSubmit()">
                <?php if ($year === false): ?><option selected disabled>Kies een jaar</option><?php endif; ?>
                <?php foreach ($years as $option): ?>
                    <option value="<?= htmlspecialchars((string) $option) ?>"<?= $option === $year ? ' selected' : '' ?>><?= htmlspecialchars((string) $option) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn--primary">Jaar toepassen</button></noscript>
        </form>
        </div>
        <?php if ($year === false): ?>
            <p class="form__error">Vul een jaartal van vier cijfers in.</p>
        <?php else: ?>
            <div class="customers">
            <table class="customers__table report-table">
                <thead><tr><th scope="col">Bedrijfscijfer</th><th scope="col"><?= htmlspecialchars((string) $year) ?></th></tr></thead>
                <tbody>
                    <?php foreach ($labels as $key => $label):
                        if (!$hasData): ?>
                            <tr><th scope="row"><?= htmlspecialchars($label) ?></th><td>-</td></tr>
                        <?php continue; endif;
                        $value = in_array($key, ['customers', 'helpers', 'call_count'], true)
                            ? (string) $report[$key] : '€ ' . number_format((float) $report[$key], 2, ',', '.');
                        $tone = '';
                        $amount = (float) $report[$key];
                        if ($key === 'profit' && $amount < 0) {
                            $label = 'Verlies';
                            $tone = 'negative';
                        } elseif ($key === 'call_costs' && $amount > 0) {
                            $tone = 'negative';
                        } elseif (in_array($key, ['membership_income', 'extra_income', 'profit'], true) && $amount > 0) {
                            $tone = 'positive';
                        }
                    ?>
                        <tr><th scope="row"><?= htmlspecialchars($label) ?></th><td class="<?= htmlspecialchars($tone) ?>"><?= htmlspecialchars($value) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/callbar.inc.php'; ?>
</body>
</html>

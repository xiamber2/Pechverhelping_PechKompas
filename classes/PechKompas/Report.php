<?php
namespace PechKompas;

class Report {
    public static function yearsWithData(): array {
        $statement = Database::connect()->prepare("
            SELECT YEAR(created_at) AS year_number FROM users WHERE role IN ('customer', 'helper')
            UNION SELECT YEAR(created_at) FROM memberships
            UNION SELECT YEAR(created_at) FROM breakdowns
            UNION SELECT YEAR(resolved_at) FROM breakdowns WHERE resolved_at IS NOT NULL
            ORDER BY year_number DESC");
        $statement->execute();
        return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function forYear(int $year): array {
        $conn = Database::connect();
        $statement = $conn->prepare("
            SELECT accounts.*, calls.*, membership_income, call_costs,
                   membership_income + extra_income - call_costs AS profit
            FROM (
                SELECT COUNT(CASE WHEN role = 'customer' THEN 1 END) AS customers,
                       COUNT(CASE WHEN role = 'helper' THEN 1 END) AS helpers
                FROM users WHERE is_active = 1 AND YEAR(created_at) <= :account_year
            ) AS accounts
            CROSS JOIN (
                SELECT COUNT(*) AS call_count,
                       COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN customer_fee END), 0) AS extra_income
                FROM breakdowns WHERE YEAR(created_at) = :call_year
            ) AS calls
            CROSS JOIN (
                SELECT COALESCE(SUM(price), 0) AS membership_income
                FROM memberships WHERE YEAR(created_at) = :membership_year
            ) AS memberships_total
            CROSS JOIN (
                SELECT COALESCE(SUM(company_cost), 0) AS call_costs
                FROM breakdowns WHERE status = 'resolved'
                AND YEAR(COALESCE(resolved_at, created_at)) = :resolution_year
            ) AS costs");
        foreach (['account_year', 'call_year', 'membership_year', 'resolution_year'] as $parameter) {
            $statement->bindValue(':' . $parameter, $year, \PDO::PARAM_INT);
        }
        $statement->execute();
        return $statement->fetch(\PDO::FETCH_ASSOC);
    }
}

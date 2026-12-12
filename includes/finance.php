<?php
// includes/finance.php (Member 2) - money left in one fund right now.
// Each total is its own subquery, so the sums are never multiplied by a join.
function fund_balance(int $fund_id): float
{
    $sql = "SELECT (SELECT COALESCE(SUM(amount), 0) FROM donations       WHERE fund_id = ?)
                 - (SELECT COALESCE(SUM(amount), 0) FROM expenses        WHERE fund_id = ?)
                 - (SELECT COALESCE(SUM(amount), 0) FROM salary_payments WHERE fund_id = ?)
                   AS balance";
    return (float) db_one($sql, 'iii', [$fund_id, $fund_id, $fund_id])['balance'];
}

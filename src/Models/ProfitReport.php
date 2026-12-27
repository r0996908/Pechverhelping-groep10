<?php

namespace App\Models;

use App\Database\Db;

/**
 * Winst van één jaar: betaalde betalingen min wat de dépanneurs kregen voor afgeronde oproepen.
 * Alle bedragen zijn excl. btw.
 */
final class ProfitReport
{
    private const REVENUE_LABELS = [
        'membership' => 'Lidmaatschap',
        'extra_vehicle' => 'Extra voertuig',
        'extra_call' => 'Extra oproep',
    ];

    private int $year;
    private array $revenueLines;
    private array $customers;
    private array $technicians;

    private function __construct(int $year, array $revenueLines, array $customers, array $technicians)
    {
        $this->year = $year;
        $this->revenueLines = $revenueLines;
        $this->customers = $customers;
        $this->technicians = $technicians;
    }

    public static function forYear(int $year): self
    {
        return new self(
            $year,
            self::findRevenueLines($year),
            self::findCustomers($year),
            self::findTechnicians($year)
        );
    }

    /**
     * Het huidige jaar en elk jaar met omzet of kosten, het nieuwste eerst.
     *
     * @return int[]
     */
    public static function findYears(): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT YEAR(NOW()) AS report_year
             UNION
             SELECT YEAR(paid_at) FROM payments WHERE status = :paid_status AND paid_at IS NOT NULL
             UNION
             SELECT YEAR(completed_at) FROM breakdown_calls
             WHERE status = :completed_status AND completed_at IS NOT NULL
             ORDER BY report_year DESC'
        );
        $statement->execute(['paid_status' => 'paid', 'completed_status' => 'completed']);

        return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Eén rij per soort en prijs. Een lidmaatschap met korting is een extra voertuig.
     */
    private static function findRevenueLines(int $year): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT CASE
                        WHEN p.type = \'extra_call\' THEN \'extra_call\'
                        WHEN m.discount_percent > 0 THEN \'extra_vehicle\'
                        ELSE \'membership\'
                    END AS kind,
                    p.amount_excl_vat AS price,
                    COUNT(*) AS quantity,
                    SUM(p.amount_excl_vat) AS total
             FROM payments p
             LEFT JOIN memberships m ON m.id = p.membership_id
             WHERE p.status = :paid_status
               AND YEAR(p.paid_at) = :year
             GROUP BY kind, price
             ORDER BY FIELD(kind, \'membership\', \'extra_vehicle\', \'extra_call\'), price DESC'
        );
        $statement->execute(['paid_status' => 'paid', 'year' => $year]);

        return array_map(
            static fn (array $row): array => [
                'label' => self::REVENUE_LABELS[$row['kind']],
                'quantity' => (int) $row['quantity'],
                'price' => (float) $row['price'],
                'total' => (float) $row['total'],
            ],
            $statement->fetchAll()
        );
    }

    /**
     * Omzet en kosten per klant. Elk deel wordt eerst apart opgeteld:
     * samen joinen zou een betaling dubbel tellen bij een klant met meerdere oproepen.
     */
    private static function findCustomers(int $year): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT u.first_name, u.last_name,
                    COALESCE(p.revenue, 0) AS revenue,
                    COALESCE(c.costs, 0) AS costs
             FROM users u
             LEFT JOIN (
                 SELECT customer_id, SUM(amount_excl_vat) AS revenue
                 FROM payments
                 WHERE status = :paid_status AND YEAR(paid_at) = :payment_year
                 GROUP BY customer_id
             ) p ON p.customer_id = u.id
             LEFT JOIN (
                 SELECT customer_id, SUM(technician_payout) AS costs
                 FROM breakdown_calls
                 WHERE status = :completed_status AND YEAR(completed_at) = :call_year
                 GROUP BY customer_id
             ) c ON c.customer_id = u.id
             WHERE p.customer_id IS NOT NULL OR c.customer_id IS NOT NULL
             ORDER BY u.first_name, u.last_name'
        );
        $statement->execute([
            'paid_status' => 'paid',
            'payment_year' => $year,
            'completed_status' => 'completed',
            'call_year' => $year,
        ]);

        return array_map(
            static fn (array $row): array => [
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'revenue' => (float) $row['revenue'],
                'costs' => (float) $row['costs'],
                'profit' => (float) $row['revenue'] - (float) $row['costs'],
            ],
            $statement->fetchAll()
        );
    }

    private static function findTechnicians(int $year): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT u.first_name, u.last_name,
                    COUNT(*) AS completed_calls,
                    COALESCE(SUM(c.technician_payout), 0) AS costs
             FROM breakdown_calls c
             INNER JOIN users u ON u.id = c.technician_id
             WHERE c.status = :completed_status
               AND YEAR(c.completed_at) = :year
             GROUP BY u.id, u.first_name, u.last_name
             ORDER BY u.first_name, u.last_name'
        );
        $statement->execute(['completed_status' => 'completed', 'year' => $year]);

        return array_map(
            static fn (array $row): array => [
                'name' => $row['first_name'] . ' ' . $row['last_name'],
                'completedCalls' => (int) $row['completed_calls'],
                'costs' => (float) $row['costs'],
            ],
            $statement->fetchAll()
        );
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function getRevenue(): float
    {
        return array_sum(array_column($this->revenueLines, 'total'));
    }

    public function getCosts(): float
    {
        return array_sum(array_column($this->technicians, 'costs'));
    }

    public function getProfit(): float
    {
        return $this->getRevenue() - $this->getCosts();
    }

    public function getCompletedCalls(): int
    {
        return array_sum(array_column($this->technicians, 'completedCalls'));
    }

    /**
     * Per soort omzet: label, quantity, price en total.
     */
    public function getRevenueLines(): array
    {
        return $this->revenueLines;
    }

    /**
     * Per klant: name, revenue, costs en profit.
     */
    public function getCustomers(): array
    {
        return $this->customers;
    }

    /**
     * Per dépanneur: name, completedCalls en costs.
     */
    public function getTechnicians(): array
    {
        return $this->technicians;
    }
}

<?php

namespace Piwik\Plugins\GoalThresholds;

use Piwik\Common;
use Piwik\Db;

class Model
{
    public const TABLE = 'goal_threshold';

    public const PERIOD_DAY = 'day';
    public const PERIOD_WEEK = 'week';
    public const PERIOD_MONTH = 'month';
    public const PERIOD_YEAR = 'year';

    public const PERIODS = [
        self::PERIOD_DAY,
        self::PERIOD_WEEK,
        self::PERIOD_MONTH,
        self::PERIOD_YEAR,
    ];

    public function install(): void
    {
        Db::exec(sprintf(
            "CREATE TABLE IF NOT EXISTS `%s` (
                `idsite` INT(10) UNSIGNED NOT NULL,
                `idgoal` INT(10) NOT NULL,
                `target_value` DECIMAL(12,2) NOT NULL,
                `target_period` VARCHAR(16) NOT NULL DEFAULT 'month',
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`idsite`, `idgoal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            $this->getTable()
        ));
    }

    public function uninstall(): void
    {
        Db::query(sprintf('DROP TABLE IF EXISTS `%s`', $this->getTable()));
    }

    public function getGoalThreshold(int $idSite, int $idGoal): ?array
    {
        $row = Db::fetchRow(
            sprintf('SELECT * FROM `%s` WHERE idsite = ? AND idgoal = ?', $this->getTable()),
            [$idSite, $idGoal]
        );

        return $row ?: null;
    }

    public function getThresholdsForSite(int $idSite): array
    {
        $rows = Db::fetchAll(
            sprintf('SELECT * FROM `%s` WHERE idsite = ? ORDER BY idgoal ASC', $this->getTable()),
            [$idSite]
        );

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['idgoal']] = $row;
        }

        return $result;
    }

    public function hasThresholdsForSite(int $idSite): bool
    {
        return (bool) Db::fetchOne(
            sprintf('SELECT 1 FROM `%s` WHERE idsite = ? LIMIT 1', $this->getTable()),
            [$idSite]
        );
    }

    public function saveGoalThreshold(int $idSite, int $idGoal, float $targetValue, string $targetPeriod): void
    {
        $targetPeriod = $this->normalizePeriod($targetPeriod);

        Db::query(
            sprintf(
                'INSERT INTO `%s` (`idsite`, `idgoal`, `target_value`, `target_period`, `updated_at`)
                 VALUES (?, ?, ?, ?, UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE
                    `target_value` = VALUES(`target_value`),
                    `target_period` = VALUES(`target_period`),
                    `updated_at` = VALUES(`updated_at`)',
                $this->getTable()
            ),
            [$idSite, $idGoal, $targetValue, $targetPeriod]
        );
    }

    public function deleteGoalThreshold(int $idSite, int $idGoal): void
    {
        Db::query(
            sprintf('DELETE FROM `%s` WHERE idsite = ? AND idgoal = ?', $this->getTable()),
            [$idSite, $idGoal]
        );
    }

    public function deleteSiteThresholds(int $idSite): void
    {
        Db::query(
            sprintf('DELETE FROM `%s` WHERE idsite = ?', $this->getTable()),
            [$idSite]
        );
    }

    public function normalizePeriod(?string $period): string
    {
        $period = strtolower((string) $period);

        if (!in_array($period, self::PERIODS, true)) {
            return self::PERIOD_MONTH;
        }

        return $period;
    }

    private function getTable(): string
    {
        return Common::prefixTable(self::TABLE);
    }
}

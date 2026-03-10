<?php

namespace Piwik\Plugins\GoalThresholds;

use Piwik\API\Request;
use Piwik\Common;
use Piwik\DataTable;
use Piwik\Piwik;

class GoalProgress
{
    public const STATUS_BELOW = 'below';
    public const STATUS_ON_TARGET = 'on_target';
    public const STATUS_ABOVE = 'above';

    private Model $model;

    public function __construct(?Model $model = null)
    {
        $this->model = $model ?: new Model();
    }

    public function getPeriodLabel(string $period): string
    {
        $period = $this->model->normalizePeriod($period);

        $labels = [
            Model::PERIOD_DAY => 'GoalThresholds_PeriodDay',
            Model::PERIOD_WEEK => 'GoalThresholds_PeriodWeek',
            Model::PERIOD_MONTH => 'GoalThresholds_PeriodMonth',
            Model::PERIOD_YEAR => 'GoalThresholds_PeriodYear',
        ];

        return Piwik::translate($labels[$period]);
    }

    public function getGoalSummary(int $idSite, int $idGoal, string $date, $segment = false): ?array
    {
        $threshold = $this->model->getGoalThreshold($idSite, $idGoal);
        if (empty($threshold)) {
            return null;
        }

        $goal = Request::processRequest('Goals.getGoal', [
            'idSite' => $idSite,
            'idGoal' => $idGoal,
        ], $default = []);

        if (empty($goal)) {
            return null;
        }

        $actual = $this->getGoalConversionsForPeriod(
            $idSite,
            $idGoal,
            $threshold['target_period'],
            $date,
            $segment
        );
        $target = (float) $threshold['target_value'];
        $status = $this->resolveStatus($actual, $target);
        $ratio = $target > 0 ? ($actual / $target) : 0.0;

        return [
            'idGoal' => $idGoal,
            'goalName' => $goal['name'],
            'actual' => $actual,
            'actualPretty' => $this->formatCount($actual),
            'target' => $target,
            'targetPretty' => $this->formatCount($target),
            'targetPeriod' => $threshold['target_period'],
            'targetPeriodLabel' => $this->getPeriodLabel($threshold['target_period']),
            'status' => $status,
            'statusLabel' => $this->getStatusLabel($status),
            'progressPercent' => (int) min(999, round($ratio * 100)),
            'progressWidth' => max(0, min(100, $ratio * 100)),
        ];
    }

    public function getSiteSummaries(int $idSite, string $date, $segment = false): array
    {
        $thresholds = $this->model->getThresholdsForSite($idSite);
        if (empty($thresholds)) {
            return [];
        }

        $goals = Request::processRequest('Goals.getGoals', [
            'idSite' => $idSite,
            'filter_limit' => '-1',
            'orderByName' => true,
        ], $default = []);

        $summaries = [];
        foreach ($goals as $goal) {
            $idGoal = (int) $goal['idgoal'];
            if (!isset($thresholds[$idGoal])) {
                continue;
            }

            $summary = $this->getGoalSummary($idSite, $idGoal, $date, $segment);
            if ($summary) {
                $summaries[] = $summary;
            }
        }

        return $summaries;
    }

    private function getGoalConversionsForPeriod(int $idSite, int $idGoal, string $period, string $date, $segment): float
    {
        $table = Request::processRequest('Goals.get', [
            'idSite' => $idSite,
            'period' => $this->model->normalizePeriod($period),
            'date' => $date,
            'segment' => $segment,
            'idGoal' => $idGoal,
            'format_metrics' => 0,
        ], $default = []);

        if (!$table instanceof DataTable || !$table->getRowsCount()) {
            return 0.0;
        }

        return (float) $table->getFirstRow()->getColumn('nb_conversions');
    }

    private function resolveStatus(float $actual, float $target): string
    {
        if ($actual < $target) {
            return self::STATUS_BELOW;
        }

        if ($actual > $target) {
            return self::STATUS_ABOVE;
        }

        return self::STATUS_ON_TARGET;
    }

    private function getStatusLabel(string $status): string
    {
        $labels = [
            self::STATUS_BELOW => 'GoalThresholds_StatusBelow',
            self::STATUS_ON_TARGET => 'GoalThresholds_StatusOnTarget',
            self::STATUS_ABOVE => 'GoalThresholds_StatusAbove',
        ];

        return Piwik::translate($labels[$status] ?? 'GoalThresholds_StatusOnTarget');
    }

    private function formatCount(float $value): string
    {
        if ((int) $value === (float) $value) {
            return Common::formatNumber((int) $value);
        }

        return number_format($value, 2, '.', ',');
    }
}

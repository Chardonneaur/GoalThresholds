<?php

namespace Piwik\Plugins\GoalThresholds;

use Piwik\Piwik;

class API extends \Piwik\Plugin\API
{
    public function getGoalThreshold(int $idSite, int $idGoal): array
    {
        Piwik::checkUserHasViewAccess($idSite);

        $threshold = (new Model())->getGoalThreshold($idSite, $idGoal);
        if (empty($threshold)) {
            return [
                'enabled' => false,
                'targetValue' => '',
                'targetPeriod' => Model::PERIOD_MONTH,
            ];
        }

        return [
            'enabled' => true,
            'targetValue' => (float) $threshold['target_value'],
            'targetPeriod' => $threshold['target_period'],
        ];
    }
}

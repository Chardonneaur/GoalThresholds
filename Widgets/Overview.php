<?php

namespace Piwik\Plugins\GoalThresholds\Widgets;

use Piwik\Common;
use Piwik\Piwik;
use Piwik\View;
use Piwik\Widget\Widget;
use Piwik\Widget\WidgetConfig;
use Piwik\Plugins\GoalThresholds\GoalProgress;
use Piwik\Plugins\GoalThresholds\Model;

class Overview extends Widget
{
    public static function configure(WidgetConfig $config)
    {
        $idSite = Common::getRequestVar('idSite', 0, 'int');

        $config->setCategoryId('Goals_Goals');
        $config->setSubcategoryId('General_Overview');
        $config->setName('GoalThresholds_TargetTracking');
        $config->setOrder(28);
        $config->setIsWide();

        if (empty($idSite) || !Piwik::isUserHasViewAccess($idSite)) {
            $config->disable();
            return;
        }

        if (!(new Model())->hasThresholdsForSite($idSite)) {
            $config->disable();
        }
    }

    public function render()
    {
        $idSite = Common::getRequestVar('idSite', 0, 'int');
        $date = Common::getRequestVar('date', 'today', 'string');
        $segment = Common::getRequestVar('segment', false, 'string');

        $view = new View('@GoalThresholds/overviewWidget');
        $view->summaries = (new GoalProgress())->getSiteSummaries($idSite, $date, $segment);

        return $view->render();
    }
}

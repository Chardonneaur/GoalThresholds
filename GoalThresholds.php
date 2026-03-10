<?php

namespace Piwik\Plugins\GoalThresholds;

use Piwik\Common;
use Piwik\Piwik;
use Piwik\Request;
use Piwik\View;

class GoalThresholds extends \Piwik\Plugin
{
    public function registerEvents(): array
    {
        return [
            'AssetManager.getJavaScriptFiles' => 'getJsFiles',
            'AssetManager.getStylesheetFiles' => 'getStylesheetFiles',
            'Translate.getClientSideTranslationKeys' => 'getClientSideTranslationKeys',
            'Template.beforeGoalListActionsHead' => 'printGoalListHead',
            'Template.beforeGoalListActionsBody' => 'printGoalListBody',
            'Template.endGoalEditTable' => 'printGoalEdit',
            'Template.afterGoalConversionOverviewReport' => 'printGoalSummary',
            'API.Goals.addGoal.end' => 'saveThresholdAfterAdd',
            'API.Goals.updateGoal.end' => 'saveThresholdAfterUpdate',
            'API.Goals.deleteGoal.end' => 'deleteGoalThreshold',
            'SitesManager.deleteSite.end' => 'deleteSiteThresholds',
            'Db.getTablesInstalled' => 'getTablesInstalled',
        ];
    }

    public function install(): void
    {
        (new Model())->install();
    }

    public function uninstall(): void
    {
        (new Model())->uninstall();
    }

    public function getTablesInstalled(array &$allTablesInstalled): void
    {
        $allTablesInstalled[] = Common::prefixTable(Model::TABLE);
    }

    public function getJsFiles(array &$jsFiles): void
    {
        $jsFiles[] = 'plugins/GoalThresholds/javascripts/goalThresholds.js';
    }

    public function getStylesheetFiles(array &$stylesheets): void
    {
        $stylesheets[] = 'plugins/GoalThresholds/stylesheets/goalThresholds.less';
    }

    public function getClientSideTranslationKeys(array &$translationKeys): void
    {
        $translationKeys[] = 'GoalThresholds_Target';
        $translationKeys[] = 'GoalThresholds_TargetHelp';
        $translationKeys[] = 'GoalThresholds_TargetPeriod';
        $translationKeys[] = 'GoalThresholds_TargetPeriodHelp';
    }

    public function printGoalListHead(string &$out): void
    {
        $out .= '<th>' . Piwik::translate('GoalThresholds_Target') . '</th>';
        $out .= '<th>' . Piwik::translate('GoalThresholds_TargetPeriod') . '</th>';
    }

    public function printGoalListBody(string &$out, array $goal): void
    {
        $threshold = (new Model())->getGoalThreshold((int) $goal['idsite'], (int) $goal['idgoal']);
        $progress = new GoalProgress();

        $out .= '<td class="goalThresholdCell center">';
        $out .= $threshold ? htmlspecialchars($this->formatTargetValue((float) $threshold['target_value']), ENT_QUOTES, 'UTF-8') : '-';
        $out .= '</td>';

        $out .= '<td class="goalThresholdCell">';
        $out .= $threshold ? htmlspecialchars($progress->getPeriodLabel($threshold['target_period']), ENT_QUOTES, 'UTF-8') : '-';
        $out .= '</td>';
    }

    public function printGoalEdit(string &$out): void
    {
        $periodOptions = [
            Model::PERIOD_DAY => 'GoalThresholds_PeriodDay',
            Model::PERIOD_WEEK => 'GoalThresholds_PeriodWeek',
            Model::PERIOD_MONTH => 'GoalThresholds_PeriodMonth',
            Model::PERIOD_YEAR => 'GoalThresholds_PeriodYear',
        ];

        $options = '';
        foreach ($periodOptions as $value => $translationKey) {
            $options .= sprintf(
                '<option value="%s">%s</option>',
                htmlspecialchars($value, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars(Piwik::translate($translationKey), ENT_QUOTES, 'UTF-8')
            );
        }

        $out .= sprintf(
            '<div id="goalThresholdsEditor" class="goalThresholdsEditor">
                <h3>%s</h3>
                <div class="row">
                    <div class="col s12 m6">
                        <label for="goalThresholdValue">%s</label>
                        <input id="goalThresholdValue" type="number" min="0" step="1" />
                        <span class="goalThresholdHelp">%s</span>
                    </div>
                    <div class="col s12 m6">
                        <label for="goalThresholdPeriod">%s</label>
                        <select id="goalThresholdPeriod" class="browser-default">%s</select>
                        <span class="goalThresholdHelp">%s</span>
                    </div>
                </div>
            </div>',
            htmlspecialchars(Piwik::translate('GoalThresholds_TargetTracking'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(Piwik::translate('GoalThresholds_Target'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(Piwik::translate('GoalThresholds_TargetHelp'), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars(Piwik::translate('GoalThresholds_TargetPeriod'), ENT_QUOTES, 'UTF-8'),
            $options,
            htmlspecialchars(Piwik::translate('GoalThresholds_TargetPeriodHelp'), ENT_QUOTES, 'UTF-8')
        );
    }

    public function printGoalSummary(string &$out): void
    {
        $idSite = Common::getRequestVar('idSite', 0, 'int');
        $idGoal = Common::getRequestVar('idGoal', 0, 'int');
        $date = Common::getRequestVar('date', 'today', 'string');
        $segment = Common::getRequestVar('segment', false, 'string');

        if (empty($idSite) || empty($idGoal)) {
            return;
        }

        $summary = (new GoalProgress())->getGoalSummary($idSite, $idGoal, $date, $segment);
        if (empty($summary)) {
            return;
        }

        $view = new View('@GoalThresholds/goalSummary');
        $view->summary = $summary;
        $out .= $view->render();
    }

    public function saveThresholdAfterAdd($returnedValue, array $info): void
    {
        if (empty($returnedValue) || empty($info['parameters']['idSite'])) {
            return;
        }

        $this->persistPostedThreshold((int) $info['parameters']['idSite'], (int) $returnedValue);
    }

    public function saveThresholdAfterUpdate($value, array $info): void
    {
        if (empty($info['parameters']['idSite']) || empty($info['parameters']['idGoal'])) {
            return;
        }

        $this->persistPostedThreshold((int) $info['parameters']['idSite'], (int) $info['parameters']['idGoal']);
    }

    public function deleteGoalThreshold($value, array $info): void
    {
        if (empty($info['parameters']['idSite']) || empty($info['parameters']['idGoal'])) {
            return;
        }

        (new Model())->deleteGoalThreshold((int) $info['parameters']['idSite'], (int) $info['parameters']['idGoal']);
    }

    public function deleteSiteThresholds(int $idSite): void
    {
        (new Model())->deleteSiteThresholds($idSite);
    }

    private function persistPostedThreshold(int $idSite, int $idGoal): void
    {
        $rawValue = trim((string) Common::getRequestVar('goalThresholdValue', '', 'string'));
        $period = (string) Common::getRequestVar('goalThresholdPeriod', Model::PERIOD_MONTH, 'string');

        $model = new Model();
        if ($rawValue === '') {
            $model->deleteGoalThreshold($idSite, $idGoal);
            return;
        }

        $targetValue = (float) Common::forceDotAsSeparatorForDecimalPoint($rawValue);
        if ($targetValue < 0) {
            $targetValue = 0;
        }

        $model->saveGoalThreshold($idSite, $idGoal, $targetValue, $period);
    }

    private function formatTargetValue(float $value): string
    {
        if ((int) $value === (float) $value) {
            return Common::formatNumber((int) $value);
        }

        return number_format($value, 2, '.', ',');
    }
}

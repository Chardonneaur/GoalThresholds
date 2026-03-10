(function () {
    'use strict';

    var MAX_WAIT_MS = 10000;
    var waited = 0;

    function startWhenReady() {
        var interval = setInterval(function () {
            waited += 100;

            if (typeof window.jQuery !== 'undefined' && window.CoreHome && window.CoreHome.AjaxHelper) {
                clearInterval(interval);
                boot(window.jQuery, window.CoreHome);
            } else if (waited >= MAX_WAIT_MS) {
                clearInterval(interval);
            }
        }, 100);
    }

    function boot($, CoreHome) {
        var Matomo = CoreHome.Matomo || window.Matomo;
        var AjaxHelper = CoreHome.AjaxHelper;

        if (!Matomo || !AjaxHelper) {
            return;
        }

        function getSiteId() {
            var parsed = CoreHome.MatomoUrl && CoreHome.MatomoUrl.urlParsed && CoreHome.MatomoUrl.urlParsed.value;
            if (parsed && parsed.idSite) {
                return parsed.idSite;
            }

            if (window.broadcast && window.broadcast.getValueFromUrl) {
                return window.broadcast.getValueFromUrl('idSite') || '';
            }

            return '';
        }

        function getFields() {
            return {
                value: $.trim($('#goalThresholdValue').val() || ''),
                period: $('#goalThresholdPeriod').val() || 'month'
            };
        }

        function setFields(value, period) {
            $('#goalThresholdValue').val(value === null || typeof value === 'undefined' ? '' : value);
            $('#goalThresholdPeriod').val(period || 'month');
        }

        function resetFields() {
            setFields('', 'month');
        }

        function loadThreshold(goalId) {
            if (!goalId || goalId === '0') {
                resetFields();
                return;
            }

            AjaxHelper.fetch({
                method: 'GoalThresholds.getGoalThreshold',
                idSite: getSiteId(),
                idGoal: goalId
            }).then(function (response) {
                setFields(response.targetValue, response.targetPeriod);
            }).catch(function () {
                resetFields();
            });
        }

        function appendThresholdParams(context) {
            if (!context || !context.options) {
                return;
            }

            var fields = getFields();
            context.options.postParams = Object.assign({}, context.options.postParams || {}, {
                goalThresholdValue: fields.value,
                goalThresholdPeriod: fields.period
            });
        }

        resetFields();

        Matomo.on('Goals.beforeInitGoalForm', function (goalMethodApi, goalId) {
            window.setTimeout(function () {
                loadThreshold(goalId);
            }, 0);
        });

        Matomo.on('Goals.cancelForm', function () {
            resetFields();
        });

        Matomo.on('Goals.beforeAddGoal', appendThresholdParams);
        Matomo.on('Goals.beforeUpdateGoal', appendThresholdParams);
    }

    startWhenReady();
}());

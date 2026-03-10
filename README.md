# GoalThresholds

Adds conversion targets to goals and shows progress against those targets in goal reports.

> **Warning**
>
> This plugin is experimental and was coded using [Claude Code](https://claude.ai).
> It is provided without any warranty regarding quality, stability, or performance.
> This is a community project and is not officially supported by Matomo.

## Description

GoalThresholds lets you define a target number of conversions for each goal, scoped to a reporting period (day, week, month, or year). A progress bar and status indicator (Below / On target / Above) appear directly in the goal report, giving you an at-a-glance view of performance against your KPIs.

Features:
- Set a target conversion count and period per goal from the goal edit form
- Progress bar and status badge in the goal conversion overview report
- "Target tracking" widget for the dashboard, listing all goals with a target
- Targets are automatically cleaned up when a goal or site is deleted

## Requirements

- Matomo >= 5.0
- PHP >= 8.1

## Installation

### Manual Installation
1. Download the latest release from GitHub
2. Extract to your `matomo/plugins/` directory as `GoalThresholds/`
3. Activate the plugin in Administration → Plugins

## License

GPL v3+. See [LICENSE](LICENSE) for details.

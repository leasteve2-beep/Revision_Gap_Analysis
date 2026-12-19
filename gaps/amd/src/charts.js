// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Draws the Knowledge gaps charts: a pie chart (all students) and a stacked column chart (one column per student).
 *
 * All wording (hover text, labels) is prepared on the server, so the pie chart, the column chart and the chart
 * data tables always agree. This module only draws.
 *
 * Moodle's own chart API cannot do three things this report needs: hover text with a count and a percentage on a
 * bar chart, rotated axis names, and a labelled placeholder column for students with no data. So it draws with
 * Chart.js directly (the copy bundled with Moodle as core/chartjs).
 *
 * @module     quiz_gaps/charts
 * @copyright  2026 Revize 365
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Chart from 'core/chartjs';

const BORDER = 'rgba(0, 0, 0, 0.25)';
const PLACEHOLDER_FILL = 'rgba(173, 181, 189, 0.15)';
const PLACEHOLDER_LINE = '#adb5bd';
// Longest student name drawn on the axis. Longer names end in an ellipsis; the hover text and the data table
// always show the full name. Without a limit one long name takes over most of the chart height.
const MAX_AXIS_NAME = 24;

/**
 * Shorten a name for the axis.
 *
 * @param {String} name Full name.
 * @return {String}
 */
const shorten = (name) => (name.length > MAX_AXIS_NAME ? name.slice(0, MAX_AXIS_NAME - 1).trimEnd() + '\u2026' : name);

/**
 * Pie chart of all questions answered, split by outcome.
 *
 * @param {Object} cfg Data prepared by quiz_gaps\charts::pie_config().
 */
const drawPie = (cfg) => {
    const canvas = document.getElementById(cfg.canvasid);
    if (!canvas) {
        return;
    }
    new Chart(canvas, {
        type: 'pie',
        data: {
            labels: cfg.labels,
            datasets: [{
                data: cfg.counts,
                backgroundColor: cfg.colors,
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 6,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {position: 'bottom'},
                tooltip: {
                    callbacks: {
                        title: () => '',
                        label: (ctx) => cfg.tips[ctx.dataIndex],
                        footer: () => cfg.footer || [],
                    },
                },
            },
        },
    });
};

/**
 * Stacked column chart: one column per student, each outcome as a percentage of the questions that student answered.
 *
 * @param {Object} cfg Data prepared by quiz_gaps\charts::column_config().
 */
const drawColumns = (cfg) => {
    const canvas = document.getElementById(cfg.canvasid);
    if (!canvas) {
        return;
    }

    const datasets = cfg.series.map((series) => ({
        label: series.label,
        data: series.percents,
        tips: series.tips,
        backgroundColor: series.color,
        borderColor: BORDER,
        borderWidth: 1,
    }));

    // Students with no submitted attempts, or no answered questions, get a pale, labelled placeholder column,
    // so they are visible and can be hovered.
    if (cfg.states.some((state) => state !== 'ok')) {
        datasets.push({
            label: cfg.placeholderlabel,
            data: cfg.states.map((state) => (state === 'ok' ? 0 : 100)),
            tips: cfg.statetexts,
            backgroundColor: PLACEHOLDER_FILL,
            borderColor: PLACEHOLDER_LINE,
            borderWidth: 1,
        });
    }

    new Chart(canvas, {
        type: 'bar',
        data: {labels: cfg.names, datasets},
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {mode: 'nearest', intersect: true},
            scales: {
                x: {
                    stacked: true,
                    grid: {display: false},
                    // Student names run vertically so that up to 30 of them fit.
                    ticks: {
                        minRotation: 90,
                        maxRotation: 90,
                        autoSkip: false,
                        callback: (value) => shorten(cfg.names[value]),
                    },
                },
                y: {
                    stacked: true,
                    min: 0,
                    max: 100,
                    ticks: {stepSize: 20, callback: (value) => value + '%'},
                    title: {display: true, text: cfg.axislabel},
                },
            },
            plugins: {
                legend: {position: 'bottom'},
                tooltip: {
                    callbacks: {
                        title: (items) => cfg.names[items[0].dataIndex],
                        label: (ctx) => ctx.dataset.tips[ctx.dataIndex],
                        footer: (items) => cfg.footers[items[0].dataIndex] || [],
                    },
                },
            },
        },
    });
};

/**
 * Horizontal stacked bars: one bar per question type or level, each outcome as a percentage of that bar's questions.
 *
 * @param {Object} cfg Data prepared by quiz_gaps\breakdown::bar_config().
 */
const drawBars = (cfg) => {
    const canvas = document.getElementById(cfg.canvasid);
    if (!canvas) {
        return;
    }
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: cfg.names,
            datasets: cfg.series.map((series) => ({
                label: series.label,
                data: series.percents,
                tips: series.tips,
                backgroundColor: series.color,
                borderColor: BORDER,
                borderWidth: 1,
            })),
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            interaction: {mode: 'nearest', intersect: true},
            scales: {
                x: {
                    stacked: true,
                    min: 0,
                    max: 100,
                    ticks: {stepSize: 20, callback: (value) => value + '%'},
                    title: {display: true, text: cfg.axislabel},
                },
                y: {
                    stacked: true,
                    grid: {display: false},
                    ticks: {autoSkip: false, callback: (value) => shorten(cfg.names[value])},
                },
            },
            plugins: {
                legend: {position: 'bottom'},
                tooltip: {
                    callbacks: {
                        title: (items) => cfg.titles[items[0].dataIndex],
                        label: (ctx) => ctx.dataset.tips[ctx.dataIndex],
                        footer: (items) => cfg.footers[items[0].dataIndex] || [],
                    },
                },
            },
        },
    });
};

/**
 * Horizontal bars of a single rate: the percentage of questions left blank in each position or question type.
 *
 * @param {Object} cfg Data prepared by quiz_gaps\skipped::rate_config().
 */
const drawRates = (cfg) => {
    const canvas = document.getElementById(cfg.canvasid);
    if (!canvas) {
        return;
    }
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: cfg.names,
            datasets: [{label: cfg.axislabel, data: cfg.values, tips: cfg.tips, backgroundColor: cfg.color, borderColor: BORDER, borderWidth: 1}],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            interaction: {mode: 'nearest', intersect: true},
            scales: {
                x: {
                    min: 0,
                    // A small rate should look small: the axis runs to at least 10% but not always to 100%.
                    suggestedMax: 10,
                    ticks: {callback: (value) => value + '%'},
                    title: {display: true, text: cfg.axislabel},
                },
                y: {grid: {display: false}, ticks: {autoSkip: false, callback: (value) => shorten(cfg.names[value])}},
            },
            plugins: {
                legend: {display: false},
                tooltip: {
                    callbacks: {
                        title: (items) => cfg.names[items[0].dataIndex],
                        label: (ctx) => ctx.dataset.tips[ctx.dataIndex],
                    },
                },
            },
        },
    });
};

/**
 * Draw the charts on the page.
 *
 * @param {Object} config Data prepared by quiz_gaps\charts::render(): a pie entry and, when there is room, a column entry.
 */
export const init = (config) => {
    if (config.pie) {
        drawPie(config.pie);
    }
    if (config.column) {
        drawColumns(config.column);
    }
    (config.bars || []).forEach(drawBars);
    (config.rates || []).forEach(drawRates);
};

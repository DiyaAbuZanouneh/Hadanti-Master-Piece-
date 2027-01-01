@extends('admin.layouts.app')

@section('title_key', 'dashboard.title')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="stats-grid stats-grid--kpi stats-grid--four">
    <a class="stat stat--blue" href="/admin/nurseries">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-building)"></span>
            <span class="stat__label" data-i18n="dashboard.cards.nurseries"></span>
        </div>
        <div class="stat__value" id="statNurseries">-</div>
        <div class="stat__hint" data-i18n="dashboard.hints.nurseries"></div>
    </a>
    <a class="stat stat--blue" href="/admin/users">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-users)"></span>
            <span class="stat__label" data-i18n="dashboard.cards.users"></span>
        </div>
        <div class="stat__value" id="statUsers">-</div>
    </a>
    <a class="stat stat--amber" href="/admin/bookings">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-calendar)"></span>
            <span class="stat__label" data-i18n="dashboard.cards.bookings"></span>
        </div>
        <div class="stat__value" id="statBookings">-</div>
    </a>
    <a class="stat stat--green" href="/admin/payments">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-chart)"></span>
            <span class="stat__label" data-i18n="dashboard.cards.revenue"></span>
        </div>
        <div class="stat__value" id="statRevenue">-</div>
    </a>
</div>

<h2 class="dash-title" data-i18n="dashboard.sections.finance"></h2>
<div class="dash-grid dash-grid--wide">
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.revenuePerMonth"></h3>
        <div class="chart-box" id="chartRevenue"></div>
    </div>
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.bookingsByType"></h3>
        <div class="chart-box chart-box--donut" id="chartBookingsType"></div>
        <ul class="legend legend--center" id="legendBookingsType"></ul>
    </div>
</div>

<h2 class="dash-title" data-i18n="dashboard.sections.activity"></h2>
<div class="dash-grid">
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.bookingsByStatus"></h3>
        <div class="chart-box" id="chartBookingsStatus"></div>
    </div>
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.usersPerMonth"></h3>
        <div class="chart-box" id="chartUsersMonthly"></div>
    </div>
</div>

<h2 class="dash-title" data-i18n="dashboard.sections.overview"></h2>
<div class="dash-grid">
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.nurseriesByStatus"></h3>
        <div class="chart-box chart-box--donut" id="chartNurseriesStatus"></div>
        <ul class="legend legend--center" id="legendNurseriesStatus"></ul>
    </div>
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.ticketsByStatus"></h3>
        <div class="chart-box chart-box--donut" id="chartTicketsStatus"></div>
        <ul class="legend legend--center" id="legendTicketsStatus"></ul>
    </div>
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.usersByRole"></h3>
        <div class="chart-box" id="chartUsersRole"></div>
    </div>
    <div class="card">
        <h3 class="chart__title" data-i18n="dashboard.charts.reviewsByStars"></h3>
        <div class="chart-box" id="chartReviewsStars"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
<script>
const BLUE = '#4f7f61';
const AMBER = '#f7b733';
const RED = '#cf4642';

const pageError = document.getElementById('pageError');
const charts = {};
let stats = null;

function cssVar(name) {
    return getComputedStyle(document.body).getPropertyValue(name).trim();
}

function isRtl() {
    return getLang() === 'ar';
}

function formatMoney(value) {
    return Number(value).toLocaleString(getLang(), {
        maximumFractionDigits: 3
    });
}

function monthLabel(value) {
    const [year, month] = value.split('-');

    return new Date(Number(year), Number(month) - 1, 1)
        .toLocaleDateString(getLang(), {
            month: 'short'
        });
}

function drawChart(id, values, config) {
    const box = document.getElementById(id);
    charts[id]?.destroy();
    delete charts[id];

    if (typeof Chart === 'undefined') {
        box.replaceChildren(el('p', 'muted', t('common.error')));
        return false;
    }

    if (values.every((value) => value === 0)) {
        box.replaceChildren(el('p', 'muted', t('dashboard.noData')));
        return false;
    }

    const canvas = el('canvas');
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', config.data.labels
        .map((label, i) => label + ': ' + values[i])
        .join(', '));
    box.replaceChildren(canvas);
    charts[id] = new Chart(canvas, config);

    return true;
}

function tooltipStyle() {
    return {
        rtl: isRtl(),
        textDirection: isRtl() ? 'rtl' : 'ltr',
        backgroundColor: '#3b2f2a',
        titleFont: {
            weight: 'bold'
        },
        padding: 12,
        cornerRadius: 12,
        caretSize: 6,
        caretPadding: 8,
        displayColors: false,
    };
}

// Soft fade from the line color down to transparent, sized to the plot area
function fadeFill(color) {
    return (context) => {
        const {
            chart
        } = context;
        if (!chart.chartArea) return color + '1f';

        const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
        gradient.addColorStop(0, color + '55');
        gradient.addColorStop(1, color + '00');

        return gradient;
    };
}

// Bars grow one after another
const barAnimation = {
    duration: 900,
    easing: 'easeOutQuart',
    delay: (context) => context.type === 'data' && context.mode === 'default' ? context.dataIndex * 80 : 0,
};

function axes(horizontal) {
    const valueAxis = {
        beginAtZero: true,
        grid: {
            color: cssVar('--border')
        },
        border: {
            display: false
        },
        ticks: {
            color: cssVar('--muted'),
            precision: 0
        },
    };

    const labelAxis = {
        grid: {
            display: false
        },
        border: {
            color: cssVar('--border')
        },
        ticks: {
            color: cssVar('--muted')
        },
    };

    if (horizontal) {
        return {
            x: {
                ...valueAxis,
                reverse: isRtl()
            },
            y: {
                ...labelAxis,
                position: isRtl() ? 'right' : 'left'
            },
        };
    }

    return {
        x: {
            ...labelAxis,
            reverse: isRtl()
        },
        y: {
            ...valueAxis,
            position: isRtl() ? 'right' : 'left'
        },
    };
}

function baseOptions(horizontal = false) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: horizontal ? 'y' : 'x',
        interaction: {
            mode: 'index',
            axis: horizontal ? 'y' : 'x',
            intersect: false
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: tooltipStyle(),
        },
        animation: barAnimation,
        scales: axes(horizontal),
    };
}

function renderRevenue() {
    const items = stats.revenue_per_month;
    const values = items.map((item) => item.total);
    const color = cssVar('--primary');
    const options = baseOptions();

    options.plugins.tooltip.callbacks = {
        label: (ctx) => formatMoney(ctx.raw)
    };

    drawChart('chartRevenue', values, {
        type: 'line',
        data: {
            labels: items.map((item) => monthLabel(item.month)),
            datasets: [{
                data: values,
                borderColor: color,
                borderWidth: 3,
                backgroundColor: fadeFill(color),
                fill: 'origin',
                cubicInterpolationMode: 'monotone',
                pointRadius: 0,
                pointHoverRadius: 7,
                pointHitRadius: 16,
                pointBackgroundColor: values.map((v) => v < 0 ? RED : color),
                pointBorderColor: cssVar('--surface'),
                pointBorderWidth: 2,
            }],
        },
        options,
    });
}

function renderColumns(id, labels, values, color, horizontal = false) {
    drawChart(id, values, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: color,
                hoverBackgroundColor: color + 'cc',
                borderRadius: 8,
                borderSkipped: false,
                maxBarThickness: 28,
            }],
        },
        options: baseOptions(horizontal),
    });
}

function renderDonut(id, legendId, labels, values, colors) {
    const total = values.reduce((sum, value) => sum + value, 0);
    const legend = document.getElementById(legendId);

    const drawn = drawChart(id, values, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderColor: cssVar('--surface'),
                borderWidth: 3,
                borderRadius: 8,
                hoverOffset: 8,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '74%',
            animation: {
                duration: 1100,
                easing: 'easeOutQuart',
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: tooltipStyle(),
            },
        },
    });

    if (!drawn) {
        legend.replaceChildren();
        return;
    }

    document.getElementById(id).appendChild(el('div', 'chart-total', total));

    legend.replaceChildren(...labels.map((label, i) => {
        const dot = el('span', 'legend__dot');
        dot.style.background = colors[i];

        const li = el('li');
        li.append(dot, el('span', '', label + ': ' + values[i]));

        return li;
    }));
}

// a doughnut from counts keyed by status or type; the prefix names each key
function renderCounts(id, legendId, counts, prefix, colors) {
    const entries = Object.entries(counts);
    renderDonut(id, legendId, entries.map(([key]) => t(prefix + key)), entries.map(([, value]) => value), colors);
}

function renderCharts() {
    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    }

    renderRevenue();
    renderCounts('chartBookingsType', 'legendBookingsType', stats.bookings_by_type, 'bookings.type.', [BLUE, AMBER]);
    renderCounts('chartNurseriesStatus', 'legendNurseriesStatus', stats.nurseries_by_status, 'status.', [AMBER, BLUE, RED, '#9aa8b8']);
    renderCounts('chartTicketsStatus', 'legendTicketsStatus', stats.tickets_by_status, 'status.', [AMBER, '#4a84b5', BLUE]);

    const roles = Object.entries(stats.users_by_role);
    renderColumns('chartUsersRole',
        roles.map(([key]) => t('role.' + key)),
        roles.map(([, value]) => value),
        cssVar('--primary'));

    const stars = Object.entries(stats.reviews_by_stars);
    renderColumns('chartReviewsStars',
        stars.map(([key]) => '★ ' + key),
        stars.map(([, value]) => value),
        AMBER);

    const statuses = Object.entries(stats.bookings_by_status);
    renderColumns('chartBookingsStatus',
        statuses.map(([key]) => t('status.' + key)),
        statuses.map(([, value]) => value),
        cssVar('--primary'), true);

    renderColumns('chartUsersMonthly',
        stats.users_per_month.map((item) => monthLabel(item.month)),
        stats.users_per_month.map((item) => item.count),
        BLUE);
}

function render() {
    if (!stats) return;

    document.getElementById('statUsers').textContent = stats.totals.users;
    document.getElementById('statNurseries').textContent = stats.totals.nurseries;
    document.getElementById('statBookings').textContent = stats.totals.bookings;
    document.getElementById('statRevenue').textContent = formatMoney(stats.totals.revenue);

    renderCharts();
}

async function loadStats() {
    const {
        ok,
        data
    } = await apiFetch('/admin/stats');

    if (!ok) {
        pageError.textContent = t('common.error');
        pageError.hidden = false;
        return;
    }

    stats = data;
    render();
}

document.addEventListener('langchange', render);

loadStats();
</script>
@endpush
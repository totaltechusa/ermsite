<template>
    <section class="rounded-2xl border border-[#0A3161]/15 bg-white p-5 shadow-2xs sm:p-6">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-[#0A3161]">{{ title }}</h2>
                <p class="mt-1 text-xs text-[#0A3161]/65">Created records over the selected period</p>
            </div>
            <div class="flex flex-wrap gap-2" aria-label="Toggle chart metrics">
                <button
                    v-for="metric in metrics"
                    :key="metric.key"
                    type="button"
                    :aria-pressed="visibleMetrics.includes(metric.key)"
                    @click="toggleMetric(metric.key)"
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition-colors"
                    :class="visibleMetrics.includes(metric.key)
                        ? 'border-[#0A3161]/20 bg-[#EAF1F8] text-[#0A3161]'
                        : 'border-gray-200 bg-white text-gray-500'"
                >
                    <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: metric.color }"></span>
                    {{ metric.label }}
                </button>
            </div>
        </div>

        <div v-if="loading" class="flex h-64 items-center justify-center gap-2 text-sm font-medium text-[#0A3161]/70" role="status">
            <span class="h-5 w-5 animate-spin rounded-full border-2 border-[#0A3161]/20 border-t-[#0A3161]"></span>
            Loading chart data...
        </div>
        <div v-else-if="error" class="flex h-64 items-center justify-center text-sm font-semibold text-[#B31942]" role="alert">
            {{ error }}
        </div>
        <div v-else-if="!hasActivity || !visibleSeries.length" class="flex h-64 items-center justify-center text-sm text-[#0A3161]/60">
            {{ !visibleSeries.length ? 'Select at least one metric to display.' : 'No activity in this date range.' }}
        </div>
        <svg
            v-else
            class="h-64 w-full overflow-visible font-sans"
            viewBox="0 0 800 260"
            role="img"
            :aria-label="`${title} line chart`"
            preserveAspectRatio="none"
        >
            <g v-for="line in gridLines" :key="line.value">
                <line x1="48" :y1="line.y" x2="790" :y2="line.y" stroke="#0A3161" stroke-opacity="0.15" stroke-dasharray="4 5" />
                <text x="40" :y="line.y + 4" text-anchor="end" class="fill-[#0A3161] text-[11px] font-medium">{{ line.value }}</text>
            </g>
            <g v-for="metric in visibleSeries" :key="metric.key">
                <polyline
                    :points="metric.points"
                    fill="none"
                    :stroke="metric.color"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
                <circle
                    v-for="point in metric.coordinates"
                    :key="`${metric.key}-${point.date}`"
                    :cx="point.x"
                    :cy="point.y"
                    r="3.5"
                    :fill="metric.color"
                >
                    <title>{{ metric.label }}: {{ point.value }} on {{ formatDate(point.date) }}</title>
                </circle>
            </g>
            <text
                v-for="label in dateLabels"
                :key="label.date"
                :x="label.x"
                y="244"
                text-anchor="middle"
                class="fill-[#0A3161] text-[11px] font-medium"
            >
                {{ formatDate(label.date) }}
            </text>
        </svg>
    </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    title: { type: String, default: 'Activity' },
    series: { type: Array, default: () => [] },
    metrics: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const visibleMetrics = ref([]);

watch(
    () => props.metrics.map(metric => metric.key).join('|'),
    () => {
        visibleMetrics.value = props.metrics.map(metric => metric.key);
    },
    { immediate: true }
);

function toggleMetric(key) {
    visibleMetrics.value = visibleMetrics.value.includes(key)
        ? visibleMetrics.value.filter(metric => metric !== key)
        : [...visibleMetrics.value, key];
}

const maximum = computed(() => Math.max(
    1,
    ...props.series.flatMap(point => props.metrics
        .filter(metric => visibleMetrics.value.includes(metric.key))
        .map(metric => Number(point[metric.key]) || 0))
));

const coordinatesByMetric = computed(() => props.metrics
    .filter(metric => visibleMetrics.value.includes(metric.key))
    .map(metric => {
        const coordinates = props.series.map((point, index) => {
            const x = props.series.length < 2 ? 419 : 50 + (index / (props.series.length - 1)) * 740;
            const value = Number(point[metric.key]) || 0;
            const y = 210 - (value / maximum.value) * 180;

            return { date: point.date, value, x, y };
        });

        return {
            ...metric,
            coordinates,
            points: coordinates.map(point => `${point.x},${point.y}`).join(' '),
        };
    }));

const visibleSeries = computed(() => coordinatesByMetric.value);
const hasActivity = computed(() => props.series.some(point => props.metrics.some(
    metric => visibleMetrics.value.includes(metric.key) && Number(point[metric.key]) > 0
)));
const gridLines = computed(() => {
    const divisions = Math.min(maximum.value, 4);

    return Array.from({ length: divisions + 1 }, (_, index) => ({
        value: Math.round(maximum.value * (divisions - index) / divisions),
        y: 30 + index * (180 / divisions),
    }));
});
const dateLabels = computed(() => {
    if (!props.series.length) return [];
    const count = Math.min(6, props.series.length);
    const indexes = Array.from({ length: count }, (_, index) => Math.round(
        index * (props.series.length - 1) / Math.max(1, count - 1)
    ));

    return [...new Set(indexes)].map(index => ({
        date: props.series[index].date,
        x: props.series.length < 2 ? 419 : 50 + (index / (props.series.length - 1)) * 740,
    }));
});

function formatDate(value) {
    if (!value) return '';
    if (/^\d{4}$/.test(value)) return value;

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(year, month - 1, day || 1);
    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        ...(day ? { day: 'numeric' } : {}),
        ...(day ? {} : { year: 'numeric' }),
    }).format(date);
}
</script>

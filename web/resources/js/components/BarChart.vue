<script setup lang="ts">
/** Small dependency-free bar chart (SVG). Light theme. */
import { computed } from 'vue';

const props = defineProps<{ labels: string[]; series: { name: string; values: number[]; color: string }[]; stacked?: boolean; money?: boolean }>();

const W = 480, H = 160, PAD = 22;
const totals = computed(() => props.labels.map((_, i) => props.series.reduce((a, s) => a + (s.values[i] ?? 0), 0)));
const max = computed(() => Math.max(1, ...(props.stacked ? totals.value : props.series.flatMap((s) => s.values))));
const step = computed(() => (W - PAD) / Math.max(1, props.labels.length));
const bw = computed(() => Math.max(4, step.value * (props.stacked ? 0.6 : 0.7) / (props.stacked ? 1 : props.series.length)));
const y = (v: number) => H - PAD - (v / max.value) * (H - PAD - 8);
const fmt = (v: number) => (props.money ? `RM ${v.toLocaleString('en-MY', { maximumFractionDigits: 0 })}` : String(v));
const empty = computed(() => totals.value.every((t) => t === 0));
</script>

<template>
    <div>
        <svg :viewBox="`0 0 ${W} ${H}`" class="h-40 w-full" role="img" :aria-label="series.map((s) => s.name).join(', ')">
            <line :x1="PAD" :x2="W" :y1="H - PAD" :y2="H - PAD" stroke="#e2e8f0" />
            <text :x="0" :y="y(max) + 4" font-size="11" fill="#475569">{{ fmt(max) }}</text>
            <g v-for="(l, i) in labels" :key="l + i">
                <template v-if="stacked">
                    <rect v-for="(s, k) in series" :key="s.name"
                        :x="PAD + i * step + (step - bw) / 2" :width="bw" rx="2" :fill="s.color"
                        :y="y(series.slice(0, k + 1).reduce((a, q) => a + (q.values[i] ?? 0), 0))"
                        :height="Math.max(0, y(series.slice(0, k).reduce((a, q) => a + (q.values[i] ?? 0), 0)) - y(series.slice(0, k + 1).reduce((a, q) => a + (q.values[i] ?? 0), 0)))">
                        <title>{{ l }} · {{ s.name }}: {{ fmt(s.values[i] ?? 0) }}</title>
                    </rect>
                </template>
                <template v-else>
                    <rect v-for="(s, k) in series" :key="s.name" rx="2" :fill="s.color"
                        :x="PAD + i * step + (step - bw * series.length) / 2 + k * bw" :width="bw - 1"
                        :y="y(s.values[i] ?? 0)" :height="Math.max(0, H - PAD - y(s.values[i] ?? 0))">
                        <title>{{ l }} · {{ s.name }}: {{ fmt(s.values[i] ?? 0) }}</title>
                    </rect>
                </template>
                <text :x="PAD + i * step + step / 2" :y="H - 8" font-size="10.5" text-anchor="middle" fill="#475569">{{ l }}</text>
            </g>
        </svg>
        <p v-if="empty" class="-mt-1 text-center text-xs text-slate-500">No data yet.</p>
        <ul v-if="series.length > 1" class="mt-1 flex gap-4 text-xs text-slate-600">
            <li v-for="s in series" :key="s.name" class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-sm" :style="{ background: s.color }"></span>{{ s.name }}</li>
        </ul>
    </div>
</template>

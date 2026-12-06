<script setup lang="ts">
/** Neutral stand-in for a photo until MAP supplies real ones. Decorative, so hidden from assistive tech. */
withDefaults(defineProps<{ label?: string; tone?: 'teal' | 'ivory' }>(), { label: 'Photo', tone: 'teal' });
</script>

<template>
    <div
        class="relative flex h-full w-full items-center justify-center overflow-hidden"
        :class="tone === 'teal' ? 'bg-gradient-to-br from-brand-700 to-brand-500' : 'bg-gradient-to-br from-ivory-100 to-ivory-200'"
        aria-hidden="true"
    >
        <svg viewBox="0 0 120 60" class="w-1/2 max-w-[160px] opacity-30" :class="tone === 'teal' ? 'text-white' : 'text-brand-700'" fill="currentColor">
            <path d="M8 40c-2-14 4-24 14-24 7 0 9 4 14 4s7-4 14-4c10 0 16 10 14 24-1 8-6 12-10 8-3-3-3-9-6-9-2 0-3 4-6 4s-4-4-6-4c-3 0-3 6-6 9-4 4-9 0-10-8z" transform="translate(12 2) scale(.85)" />
        </svg>
        <span class="absolute bottom-2 right-3 text-[10px] uppercase tracking-widest" :class="tone === 'teal' ? 'text-white/85' : 'text-ink/40'">{{ label }}</span>
    </div>
</template>

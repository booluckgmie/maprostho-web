<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{ title: string; sections: { heading: string; body?: string; list?: string[]; links?: { label: string; href: string }[]; images?: { src: string; alt: string }[] }[] }>();
</script>

<template>
    <PublicLayout :title="title">
        <h1 class="mb-6 text-3xl font-bold">{{ title }}</h1>
        <section v-for="s in sections" :key="s.heading" class="mb-8">
            <h2 class="mb-2 text-xl font-semibold">{{ s.heading }}</h2>
            <p v-if="s.body" class="whitespace-pre-line leading-relaxed">{{ s.body }}</p>
            <ul v-if="s.list" class="list-disc space-y-1 pl-6"><li v-for="i in s.list" :key="i">{{ i }}</li></ul>
            <div v-if="s.images" class="mt-3 grid gap-4" :class="s.images.length > 1 ? 'md:grid-cols-2' : ''">
                <img v-for="img in s.images" :key="img.src" :src="img.src" :alt="img.alt" loading="lazy" class="h-auto max-w-full rounded-xl border" :class="img.src.endsWith('.svg') ? 'max-h-48 w-auto border-0' : 'w-full'" />
            </div>
            <ul v-if="s.links" class="list-disc space-y-1 pl-6"><li v-for="l in s.links" :key="l.href"><a :href="l.href" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">{{ l.label }}</a></li></ul>
        </section>
    </PublicLayout>
</template>
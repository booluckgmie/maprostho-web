<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ posts: { data: { title: string; slug: string; published_at: string }[]; links: { url: string | null; label: string; active: boolean }[] } }>();
</script>

<template>
    <PublicLayout title="News">
        <h1 class="mb-6 text-3xl font-bold">News</h1>
        <ul class="divide-y">
            <li v-for="p in posts.data" :key="p.slug" class="py-3"><Link :href="`/news/${p.slug}`" class="font-medium text-indigo-700 hover:underline">{{ p.title }}</Link></li>
        </ul>
        <nav class="mt-6 flex flex-wrap gap-2 text-sm">
            <template v-for="l in posts.links" :key="l.label"><Link v-if="l.url" :href="l.url" :class="l.active ? 'font-bold' : ''" v-html="l.label" /></template>
        </nav>
    </PublicLayout>
</template>
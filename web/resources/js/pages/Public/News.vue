<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    posts: { data: { title: string; slug: string; href: string; kind: 'news' | 'event'; published_at: string | null }[]; links: { url: string | null; label: string; active: boolean }[] };
}>();

const fmt = (d: string | null) => (d ? new Date(d).toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' }) : '');
</script>

<template>
    <PublicLayout title="News">
        <h1 class="mb-6 text-3xl font-bold">News</h1>
        <figure class="mb-8 flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-center">
            <img src="/img/ref/MAPNewsletterJan2026.jpg" alt="MAP newsletter, January 2026, cover" loading="lazy" width="300" class="h-auto w-full max-w-[220px] rounded-lg border" />
            <figcaption>
                <div class="text-lg font-semibold">MAP Newsletter, January 2026</div>
                <p class="mt-1 text-sm text-slate-600">The latest issue of the Association's newsletter.</p>
            </figcaption>
        </figure>
        <ul class="divide-y">
            <li v-for="p in posts.data" :key="p.href" class="py-3">
                <Link :href="p.href" class="font-medium text-brand-700 hover:underline">{{ p.title }}</Link>
                <div class="mt-0.5 flex items-center gap-2 text-sm text-slate-600">
                    <span v-if="p.kind === 'event'" class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-800">Event</span>
                    <span v-if="p.published_at">{{ fmt(p.published_at) }}</span>
                </div>
            </li>
        </ul>
        <nav class="mt-6 flex flex-wrap gap-2 text-sm">
            <template v-for="l in posts.links" :key="l.label"><Link v-if="l.url" :href="l.url" :class="l.active ? 'font-bold' : ''" v-html="l.label" /></template>
        </nav>
    </PublicLayout>
</template>
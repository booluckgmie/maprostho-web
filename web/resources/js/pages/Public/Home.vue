<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    news: { title: string; slug: string; published_at: string }[];
    events: { title: string; slug: string; starts_on: string; venue: string | null }[];
}>();
const d = (v: string) => (v ? new Date(v).toLocaleDateString('en-MY', { dateStyle: 'medium' }) : '');
</script>

<template>
    <PublicLayout>
        <section class="rounded-2xl bg-gradient-to-br from-indigo-700 to-indigo-500 px-6 py-14 text-white">
            <h1 class="text-3xl font-bold md:text-5xl">Malaysian Association for Prosthodontics</h1>
            <p class="mt-3 max-w-2xl text-indigo-100">Advancing the art and science of prosthodontics through education, research and the highest standards of patient care.</p>
            <div class="mt-6 flex gap-3">
                <Link href="/membership" class="rounded bg-white px-4 py-2 font-semibold text-indigo-700">Become a member</Link>
                <Link href="/conferences" class="rounded border border-white px-4 py-2">Conferences</Link>
            </div>
        </section>
        <div class="mt-10 grid gap-8 md:grid-cols-2">
            <section>
                <h2 class="mb-3 text-xl font-semibold">Latest news</h2>
                <ul class="space-y-2">
                    <li v-for="n in news" :key="n.slug"><Link :href="`/news/${n.slug}`" class="font-medium text-indigo-700 hover:underline">{{ n.title }}</Link> <span class="text-xs text-slate-500">{{ d(n.published_at) }}</span></li>
                    <li v-if="!news.length" class="text-slate-500">No news yet.</li>
                </ul>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-semibold">Upcoming events</h2>
                <ul class="space-y-2">
                    <li v-for="e in events" :key="e.slug"><Link :href="`/events/${e.slug}`" class="font-medium text-indigo-700 hover:underline">{{ e.title }}</Link> <span class="text-xs text-slate-500">{{ d(e.starts_on) }} {{ e.venue }}</span></li>
                    <li v-if="!events.length" class="text-slate-500">No upcoming events.</li>
                </ul>
            </section>
        </div>
    </PublicLayout>
</template>
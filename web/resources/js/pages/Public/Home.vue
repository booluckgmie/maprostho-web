<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';
import { defineAsyncComponent } from 'vue';

const HeroScene = defineAsyncComponent(() => import('@/components/HeroScene.vue'));

defineProps<{
    news: { title: string; slug: string; published_at: string }[];
    events: { title: string; slug: string; starts_on: string; venue: string | null }[];
}>();
const cards = [
    { title: 'About MAP', text: 'Also known as Persatuan Prostodontik Malaysia.', href: '/about', cta: 'More info' },
    { title: 'Our objectives', text: 'Promote and advance prosthodontics as a specialized field in dentistry.', href: '/about', cta: 'More info' },
    { title: 'Join us', text: 'Discover the dynamic and challenging industry through prosthodontics.', href: '/membership', cta: 'Membership' },
];
const fees = [
    { name: 'Student', price: 'RM 30 / yr', note: '' },
    { name: 'Ordinary', price: 'RM 80 / yr', note: 'First year RM 160 (includes RM 80 entrance fee).' },
    { name: 'Associate', price: 'RM 80 / yr', note: 'First year RM 160 (includes RM 80 entrance fee).' },
    { name: 'Life', price: 'RM 880', note: 'One-off.' },
];
const d = (v: string) => (v ? new Date(v).toLocaleDateString('en-MY', { dateStyle: 'medium' }) : '');
</script>

<template>
    <PublicLayout>
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-800 to-brand-600 px-6 py-16 text-white md:py-24">
            <HeroScene />
            <div class="relative z-10 lg:max-w-[48%]">
            <h1 class="text-3xl font-bold md:text-4xl xl:text-5xl">Malaysian Association for Prosthodontics</h1>
            <p class="mt-3 max-w-2xl text-xl italic text-brand-100">"Your Journey to Prosthodontic Excellence Begins Here"</p>
            <p class="mt-3 max-w-2xl text-brand-100">Also known as Persatuan Prostodontik Malaysia. Advancing the art and science of prosthodontics through education, research and the highest standards of patient care.</p>
            <div class="mt-6 flex gap-3">
                <Link href="/membership" class="rounded bg-white px-4 py-2 font-semibold text-brand-700">Become a member</Link>
                <Link href="/conferences" class="rounded border border-white px-4 py-2">Conferences</Link>
            </div>
        </div>
        </section>
        <div class="mt-10 grid gap-4 md:grid-cols-3">
            <div v-for="c in cards" :key="c.title" class="rounded-xl border p-5">
                <h2 class="mb-1 text-lg font-semibold">{{ c.title }}</h2>
                <p class="mb-3 text-sm text-slate-600 dark:text-slate-400">{{ c.text }}</p>
                <Link :href="c.href" class="text-sm font-medium text-brand-700 hover:underline">{{ c.cta }} &rarr;</Link>
            </div>
        </div>
        <div class="mt-10 grid gap-8 md:grid-cols-2">
            <section>
                <h2 class="mb-3 text-xl font-semibold">Latest news</h2>
                <ul class="space-y-2">
                    <li v-for="n in news" :key="n.slug"><Link :href="`/news/${n.slug}`" class="font-medium text-brand-700 hover:underline">{{ n.title }}</Link> <span class="text-xs text-slate-500">{{ d(n.published_at) }}</span></li>
                    <li v-if="!news.length" class="text-slate-500">No news yet.</li>
                </ul>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-semibold">Upcoming events</h2>
                <ul class="space-y-2">
                    <li v-for="e in events" :key="e.slug"><Link :href="`/events/${e.slug}`" class="font-medium text-brand-700 hover:underline">{{ e.title }}</Link> <span class="text-xs text-slate-500">{{ d(e.starts_on) }} {{ e.venue }}</span></li>
                    <li v-if="!events.length" class="text-slate-500">No upcoming events.</li>
                </ul>
            </section>
        </div>
        <section class="mt-12">
            <h2 class="mb-1 text-2xl font-semibold">Join our community</h2>
            <p class="mb-4 text-sm text-slate-500">Fees per year. Ordinary and Associate first-year fee includes the RM 80 entrance fee.</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="f in fees" :key="f.name" class="rounded-xl border p-5">
                    <h3 class="font-semibold">{{ f.name }}</h3>
                    <div class="my-2 text-2xl font-bold">{{ f.price }}</div>
                    <p class="text-xs text-slate-500">{{ f.note }}</p>
                </div>
            </div>
            <Link href="/register" class="mt-4 inline-block rounded bg-leaf-600 hover:bg-leaf-700 px-4 py-2 font-semibold text-white">Sign up</Link>
        </section>
    </PublicLayout>
</template>
<script setup lang="ts">
import ImagePlaceholder from '@/components/ImagePlaceholder.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    news: { title: string; slug: string; href: string; kind: 'news' | 'event'; published_at: string | null }[];
    events: { title: string; slug: string; starts_on: string; venue: string | null }[];
    conference: { name: string; slug: string; year: number; starts_on: string | null; ends_on: string | null; venue: string | null } | null;
}>();

const facts = [
    { n: '2016', t: 'Founded' },
    { n: '5', t: 'Membership categories' },
    { n: 'Annual', t: 'AGM and scientific conference' },
    { n: 'MDA', t: 'Supported by the Malaysian Dental Association' },
];

const pillars = [
    { title: 'Education', text: 'Lectures, workshops and an international certification programme that deepen clinical skill in prosthodontics.', d: 'M12 3 2 8l10 5 8-4v6h2V8L12 3Zm-6 9.5V16c0 1.7 2.7 3 6 3s6-1.3 6-3v-3.5l-6 3-6-3Z' },
    { title: 'Research and standards', text: 'Promoting study, ethics and a high standard of professional conduct within the specialty.', d: 'M10 2h4v2h-1v5.6l5.7 9.5A2 2 0 0 1 17 22H7a2 2 0 0 1-1.7-2.9L11 9.6V4h-1V2Z' },
    { title: 'Community care', text: 'MAP CARE brings oral-health promotion for older adults to the community through webinars and social media.', d: 'M12 21s-7-4.4-9.3-9A5.4 5.4 0 0 1 12 6a5.4 5.4 0 0 1 9.3 6C19 16.6 12 21 12 21Z' },
];

const tiers = [
    { name: 'Student', price: 'RM 30', per: '/ year', note: 'For undergraduate and postgraduate dental students (dean\'s approval required).' },
    { name: 'Ordinary', price: 'RM 80', per: '/ year', note: 'Registered Malaysian dentists with an interest in prosthodontics. First year RM 160 including the RM 80 entrance fee.', featured: true },
    { name: 'Associate', price: 'RM 80', per: '/ year', note: 'Non-Malaysian dentists, doctors or scientists in Malaysia, or Malaysians abroad. First year RM 160.' },
    { name: 'Life', price: 'RM 880', per: 'one-off', note: 'Lifetime membership for Ordinary members.' },
];

const date = (v: string | null, o: Intl.DateTimeFormatOptions = { dateStyle: 'medium' }) => (v ? new Date(v).toLocaleDateString('en-MY', o) : '');
const day = (v: string) => new Date(v).getDate();
const mon = (v: string) => new Date(v).toLocaleDateString('en-MY', { month: 'short' });
</script>

<template>
    <PublicLayout hero>
        <!-- HERO: sits directly on the dark backdrop and the 3D porcelain crowns -->
        <section class="relative flex min-h-[min(100svh,920px)] items-center text-white">
            <div class="mx-auto w-full max-w-6xl px-4 pt-20">
                <div class="max-w-xl">
                    <p class="mb-5 text-xs font-semibold uppercase tracking-[0.25em] text-brand-300">Persatuan Prostodontik Malaysia</p>
                    <h1 class="font-serif text-5xl font-semibold leading-[1.05] tracking-tight md:text-6xl">Your journey to prosthodontic excellence.</h1>
                    <p class="mt-6 max-w-md text-lg leading-relaxed text-white/75">
                        The Malaysian Association for Prosthodontics advances the art and science of restoring function and appearance, through education, research and the highest standards of patient care.
                    </p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <Link href="/membership" class="rounded-full bg-white px-7 py-3 font-semibold text-brand-800 transition hover:bg-ivory-100">Become a member</Link>
                        <Link href="/conferences" class="rounded-full border border-white/40 px-7 py-3 font-semibold text-white transition hover:bg-white/10">Conferences</Link>
                    </div>
                </div>
            </div>
            <div class="absolute bottom-8 left-1/2 -translate-x-1/2 text-white/50" aria-hidden="true">
                <div class="flex flex-col items-center gap-2 text-[11px] uppercase tracking-widest">Scroll<span class="h-8 w-px bg-gradient-to-b from-white/60 to-transparent"></span></div>
            </div>
        </section>

        <!-- FACTS -->
        <section id="facts" class="relative bg-ivory-50/60" aria-label="MAP at a glance">
            <dl class="mx-auto grid max-w-6xl grid-cols-2 gap-px px-4 py-10 md:grid-cols-4">
                <div v-for="f in facts" :key="f.t" class="flex flex-col-reverse px-4 py-3 text-center md:border-l md:border-ink/10 md:first:border-l-0">
                    <dt class="mt-1 text-sm text-ink/60">{{ f.t }}</dt>
                    <dd class="font-serif text-3xl font-semibold text-brand-800 md:text-4xl">{{ f.n }}</dd>
                </div>
            </dl>
        </section>

        <!-- PILLARS -->
        <section id="pillars" class="relative bg-white/60 py-20">
            <div class="mx-auto max-w-6xl px-4">
                <p class="text-xs font-semibold uppercase tracking-[0.25em] text-brand-700">What we do</p>
                <h2 class="mt-3 max-w-2xl font-serif text-3xl font-semibold tracking-tight md:text-4xl">A professional home for prosthodontists in Malaysia.</h2>
                <div class="mt-12 grid gap-10 md:grid-cols-3">
                    <article v-for="p in pillars" :key="p.title">
                        <div class="mb-4 grid h-12 w-12 place-items-center rounded-full bg-brand-50 text-brand-700">
                            <svg viewBox="0 0 24 24" class="h-6 w-6" fill="currentColor" aria-hidden="true"><path :d="p.d" /></svg>
                        </div>
                        <h3 class="font-serif text-xl font-semibold">{{ p.title }}</h3>
                        <p class="mt-2 leading-relaxed text-ink/70">{{ p.text }}</p>
                    </article>
                </div>
                <Link href="/about" class="mt-10 inline-block font-semibold text-brand-700 underline-offset-4 hover:underline">Read about our objectives &rarr;</Link>
            </div>
        </section>

        <!-- FEATURED CONFERENCE -->
        <section id="conference" class="relative bg-ivory-100/60">
            <div class="mx-auto grid max-w-6xl items-stretch md:grid-cols-2">
                <div class="min-h-64 md:min-h-[26rem]"><ImagePlaceholder label="Conference photo" /></div>
                <div class="flex flex-col justify-center px-6 py-14 md:px-12">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-brand-700">{{ conference ? 'Registration open' : 'Annual conference' }}</p>
                    <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight">{{ conference ? conference.name : 'Annual General Meeting and Scientific Conference' }}</h2>
                    <p v-if="conference" class="mt-3 text-ink/70">
                        {{ date(conference.starts_on) }}<template v-if="conference.ends_on"> to {{ date(conference.ends_on) }}</template>
                        <template v-if="conference.venue"> &middot; {{ conference.venue }}</template>
                    </p>
                    <p v-else class="mt-3 text-ink/70">Our flagship event brings members together for lectures, workshops and the Annual General Meeting.</p>
                    <div class="mt-7">
                        <Link :href="conference ? `/conferences/${conference.slug}/register` : '/conferences'" class="inline-block rounded-full bg-leaf-700 px-7 py-3 font-semibold text-white transition hover:bg-leaf-800">
                            {{ conference ? 'Register now' : 'View conferences' }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- NEWS + EVENTS -->
        <section id="news" class="relative bg-white/60 py-20">
            <div class="mx-auto grid max-w-6xl gap-14 px-4 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    <div class="mb-6 flex items-end justify-between">
                        <h2 class="font-serif text-3xl font-semibold tracking-tight">Latest news</h2>
                        <Link href="/news" class="text-sm font-semibold text-brand-700 hover:underline">All news &rarr;</Link>
                    </div>
                    <div class="grid gap-6 sm:grid-cols-2">
                        <Link v-for="n in news.slice(0, 2)" :key="n.href" :href="n.href" class="group block">
                            <div class="aspect-[16/10] overflow-hidden rounded-2xl"><ImagePlaceholder tone="ivory" label="News" class="transition duration-500 group-hover:scale-105" /></div>
                            <p class="mt-3 text-xs uppercase tracking-widest text-ink/50">{{ date(n.published_at) }}</p>
                            <h3 class="mt-1 font-serif text-xl font-semibold leading-snug group-hover:text-brand-700">{{ n.title }}</h3>
                        </Link>
                        <p v-if="!news.length" class="text-ink/60">No news yet.</p>
                    </div>
                </div>
                <div class="lg:col-span-2">
                    <div class="mb-6 flex items-end justify-between">
                        <h2 class="font-serif text-3xl font-semibold tracking-tight">Upcoming events</h2>
                        <Link href="/events" class="text-sm font-semibold text-brand-700 hover:underline">All &rarr;</Link>
                    </div>
                    <ul class="divide-y divide-ink/10">
                        <li v-for="e in events" :key="e.slug">
                            <Link :href="`/events/${e.slug}`" class="group flex items-center gap-4 py-4">
                                <div class="grid h-16 w-16 shrink-0 place-items-center rounded-xl bg-brand-50 text-center leading-none text-brand-800">
                                    <div><div class="font-serif text-2xl font-semibold">{{ day(e.starts_on) }}</div><div class="mt-1 text-[11px] uppercase tracking-widest">{{ mon(e.starts_on) }}</div></div>
                                </div>
                                <div>
                                    <div class="font-semibold group-hover:text-brand-700">{{ e.title }}</div>
                                    <div v-if="e.venue" class="text-sm text-ink/60">{{ e.venue }}</div>
                                </div>
                            </Link>
                        </li>
                        <li v-if="!events.length" class="py-4 text-ink/60">No upcoming events.</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- MEMBERSHIP -->
        <section id="membership" class="relative bg-ivory-100/60 py-20">
            <div class="mx-auto max-w-6xl px-4">
                <p class="text-xs font-semibold uppercase tracking-[0.25em] text-brand-700">Membership</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight md:text-4xl">Join our community</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <article v-for="t in tiers" :key="t.name" class="flex flex-col rounded-2xl p-6" :class="t.featured ? 'bg-brand-800 text-white shadow-xl' : 'border border-ink/10 bg-white'">
                        <h3 class="font-serif text-xl font-semibold">{{ t.name }}</h3>
                        <div class="mt-3"><span class="font-serif text-4xl font-semibold">{{ t.price }}</span> <span class="text-sm" :class="t.featured ? 'text-white/70' : 'text-ink/60'">{{ t.per }}</span></div>
                        <p class="mt-3 flex-1 text-sm leading-relaxed" :class="t.featured ? 'text-white/80' : 'text-ink/70'">{{ t.note }}</p>
                    </article>
                </div>
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <Link href="/register" class="rounded-full bg-leaf-700 px-7 py-3 font-semibold text-white transition hover:bg-leaf-800">Sign up</Link>
                    <Link href="/membership" class="font-semibold text-brand-700 hover:underline">Eligibility and obligations &rarr;</Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>

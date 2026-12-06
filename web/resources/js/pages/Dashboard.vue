<script setup lang="ts">
import BarChart from '@/components/BarChart.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    member: {
        name: string; email: string; status: string; member_type: string | null; mdc_no: string | null;
        nric_masked: string | null; mobile_masked: string | null; joined_on: string | null; renewal_due_on: string | null;
    };
    membership: { status: string; period_start: string | null; period_end: string | null } | null;
    registrations: { id: number; conference: string | null; status: string; amount: string | null }[];
    payments: { id: number; status: string; amount: string | null; date: string | null }[];
    news: { title: string; slug: string; published_at: string }[];
    events: { title: string; slug: string; starts_on: string }[];
    isStaff: boolean;
    stats: {
        content: { published_posts: number; upcoming_events: number; open_conferences: number };
        members?: { total: number; active: number; pending: number; suspended: number; lapsed: number; new_this_month: number; expiring_30d: number; expired: number };
        byCategory?: Record<string, number>;
        signups?: { labels: string[]; values: number[] };
        recentMembers?: { id: number; name: string; member_type: string | null; status: string; joined_on: string }[];
        payments?: { paid_year: string; paid_month: string; paid_count_year: number; pending: number; failed: number };
        revenue?: { labels: string[]; values: number[] };
        registrations?: { total: number; paid: number; pending: number };
        byConference?: { labels: string[]; paid: number[]; pending: number[] };
    } | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

const fmt = (v: string | null) => (v ? new Date(v).toLocaleDateString('en-MY', { dateStyle: 'medium' }) : '-');
const rm = (v: string | null) => (v === null ? '-' : `RM ${v}`);

const daysLeft = computed(() => {
    const end = props.membership?.period_end;
    return end ? Math.ceil((new Date(end).getTime() - Date.now()) / 86_400_000) : null;
});

const statusTone = (s: string) =>
    ({ active: 'bg-green-100 text-green-800', paid: 'bg-green-100 text-green-800', pending: 'bg-amber-100 text-amber-800',
       failed: 'bg-red-100 text-red-800', suspended: 'bg-red-100 text-red-800', lapsed: 'bg-slate-200 text-slate-700', expired: 'bg-slate-200 text-slate-700' } as Record<string, string>)[s] ?? 'bg-slate-100 text-slate-700';

const card = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md';
const initials = computed(() => props.member.name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]?.toUpperCase()).join('') || 'M');
// Coloured top edge per section so the page reads at a glance.
const edge = { teal: 'border-t-4 border-t-brand-400', green: 'border-t-4 border-t-leaf-500', amber: 'border-t-4 border-t-amber-400', ink: 'border-t-4 border-t-brand-800' };
const n = (v: number) => v.toLocaleString('en-MY');
const categories = computed(() => Object.entries(props.stats?.byCategory ?? {}));
const catMax = computed(() => Math.max(1, ...categories.value.map(([, v]) => v)));
// Stat tiles sit in a 12-column grid on wide screens: full rows of 4, and a short last row stretches to fill the width
// (7 tiles = 4 + 3 wide ones instead of 4 + 3 and an empty slot). Literal class names so Tailwind keeps them.
const SPAN_FULL_ROW = 'lg:col-span-3';
const SPAN_LAST_ROW: Record<number, string> = { 1: 'lg:col-span-12', 2: 'lg:col-span-6', 3: 'lg:col-span-4' };
function tileSpan(i: number, total: number): string {
    const rest = total % 4;
    const inLastRow = rest > 0 && i >= total - rest;
    // on the 2-column mobile grid an odd final tile spans both columns
    return [inLastRow ? SPAN_LAST_ROW[rest] : SPAN_FULL_ROW, i === total - 1 && total % 2 === 1 ? 'col-span-2' : ''].join(' ');
}

const tiles = computed(() => {
    const st = props.stats;
    if (!st) return [];
    const t: { label: string; value: string; note: string; tone: string }[] = [];
    if (st.members) {
        t.push({ label: 'Members', value: n(st.members.total), note: `${n(st.members.active)} active · ${n(st.members.pending)} pending`, tone: 'text-brand-700' });
        t.push({ label: 'New this month', value: n(st.members.new_this_month), note: 'sign-ups since the 1st', tone: 'text-leaf-600' });
        t.push({ label: 'Expiring in 30 days', value: n(st.members.expiring_30d), note: `${n(st.members.expired)} already expired`, tone: st.members.expiring_30d ? 'text-amber-600' : 'text-slate-700' });
    }
    if (st.payments) {
        t.push({ label: 'Paid this year', value: `RM ${st.payments.paid_year}`, note: `RM ${st.payments.paid_month} this month · ${n(st.payments.paid_count_year)} payments`, tone: 'text-leaf-600' });
        t.push({ label: 'To follow up', value: n(st.payments.pending + st.payments.failed), note: `${n(st.payments.pending)} pending · ${n(st.payments.failed)} failed`, tone: st.payments.pending + st.payments.failed ? 'text-amber-600' : 'text-slate-700' });
    }
    if (st.registrations) {
        t.push({ label: 'Conference registrations', value: n(st.registrations.total), note: `${n(st.registrations.paid)} paid · ${n(st.registrations.pending)} pending`, tone: 'text-brand-700' });
    }
    t.push({ label: 'Open conferences', value: n(st.content.open_conferences), note: `${n(st.content.upcoming_events)} upcoming events · ${n(st.content.published_posts)} posts`, tone: 'text-slate-700' });
    return t;
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <!-- Welcome banner -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#05272b] via-brand-800 to-brand-600 p-6 text-white shadow-lg">
                <div class="pointer-events-none absolute -right-10 -top-12 h-52 w-52 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-16 right-24 h-40 w-40 rounded-full bg-leaf-500/30" aria-hidden="true"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-white/15 font-serif text-xl font-semibold ring-2 ring-white/40">{{ initials }}</div>
                        <div>
                            <p class="text-sm text-white/70">Welcome back</p>
                            <h1 class="font-serif text-2xl font-semibold leading-tight">{{ member.name }}</h1>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-full bg-white/15 px-2.5 py-0.5 capitalize">{{ member.member_type ?? 'Member' }}</span>
                                <span class="rounded-full px-2.5 py-0.5 capitalize" :class="member.status === 'active' ? 'bg-leaf-700 text-white' : 'bg-amber-400 text-amber-950'">{{ member.status }}</span>
                                <span class="text-white/85">{{ member.email }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link href="/" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-brand-800 shadow transition hover:bg-ivory-100">Main website</Link>
                        <Link href="/settings/profile" class="rounded-full border border-white/40 px-4 py-2 text-sm font-semibold transition hover:bg-white/10">My profile</Link>
                        <a v-if="isStaff" href="/admin" class="rounded-full bg-leaf-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-leaf-800">Admin panel</a>
                    </div>
                </div>
            </div>

            <p v-if="member.status === 'pending'" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="status">
                Your account is waiting for approval by a MAP officer. Some features unlock once it is approved.
            </p>

            <!-- Association statistics (staff only; live from the database) -->
            <section v-if="stats" aria-labelledby="h-stats" class="space-y-4">
                <h2 id="h-stats" class="font-serif text-xl font-semibold text-brand-800">Association overview</h2>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-12">
                    <div v-for="(t, i) in tiles" :key="t.label" :class="[card, [edge.teal, edge.green, edge.amber, edge.ink][i % 4], tileSpan(i, tiles.length)]">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ t.label }}</p>
                        <p class="mt-1 text-2xl font-semibold" :class="t.tone">{{ t.value }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ t.note }}</p>
                    </div>
                </div>
                <div class="grid gap-4 lg:grid-cols-2">
                    <div v-if="stats.recentMembers" :class="[card, 'lg:col-span-2']">
                        <h3 class="mb-3 font-serif text-base font-semibold text-brand-800">5 most recent members</h3>
                        <ul v-if="stats.recentMembers.length" class="divide-y text-sm">
                            <li v-for="m in stats.recentMembers" :key="m.id" class="flex items-center justify-between gap-3 py-2">
                                <span class="font-medium">{{ m.name }}</span>
                                <span class="flex items-center gap-3 text-slate-500">
                                    <span class="capitalize">{{ m.member_type ?? 'Unspecified' }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-xs capitalize" :class="statusTone(m.status)">{{ m.status }}</span>
                                    <span class="w-24 text-right">{{ fmt(m.joined_on) }}</span>
                                </span>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-slate-500">No members yet.</p>
                    </div>
                    <div v-if="stats.signups" :class="card">
                        <h3 class="mb-2 font-serif text-base font-semibold text-brand-800">New sign-ups, last 12 months</h3>
                        <BarChart :labels="stats.signups.labels" :series="[{ name: 'Sign-ups', values: stats.signups.values, color: '#1cb3bb' }]" />
                    </div>
                    <div v-if="stats.revenue" :class="card">
                        <h3 class="mb-2 font-serif text-base font-semibold text-brand-800">Paid revenue, last 12 months</h3>
                        <BarChart money :labels="stats.revenue.labels" :series="[{ name: 'Revenue', values: stats.revenue.values, color: '#3fb248' }]" />
                    </div>
                    <div v-if="stats.byConference" :class="card">
                        <h3 class="mb-2 font-serif text-base font-semibold text-brand-800">Registrations per conference</h3>
                        <BarChart stacked :labels="stats.byConference.labels" :series="[{ name: 'Paid', values: stats.byConference.paid, color: '#3fb248' }, { name: 'Pending', values: stats.byConference.pending, color: '#f59e0b' }]" />
                    </div>
                    <div v-if="categories.length" :class="card">
                        <h3 class="mb-3 font-serif text-base font-semibold text-brand-800">Members by category</h3>
                        <ul class="space-y-2 text-sm">
                            <li v-for="[name, count] in categories" :key="name">
                                <div class="flex justify-between"><span class="capitalize">{{ name }}</span><span class="font-medium">{{ n(count) }}</span></div>
                                <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-500" :style="{ width: `${(count / catMax) * 100}%` }"></div></div>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <h2 class="font-serif text-xl font-semibold text-brand-800">My membership</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <section :class="[card, edge.green]" aria-labelledby="h-membership">
                    <h2 id="h-membership" class="mb-2 font-serif text-base font-semibold text-brand-800">Membership</h2>
                    <template v-if="membership">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize" :class="statusTone(membership.status)">{{ membership.status }}</span>
                        <p class="mt-3 text-sm">Valid until <strong>{{ fmt(membership.period_end) }}</strong></p>
                        <p v-if="daysLeft !== null" class="text-xs text-slate-500">
                            {{ daysLeft >= 0 ? `${daysLeft} days remaining` : `Expired ${-daysLeft} days ago` }}
                        </p>
                    </template>
                    <p v-else class="text-sm text-slate-500">No membership period on record yet.</p>
                    <Link href="/membership" class="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline">Fees and categories &rarr;</Link>
                </section>

                <section :class="[card, edge.teal]" aria-labelledby="h-profile">
                    <h2 id="h-profile" class="mb-2 font-serif text-base font-semibold text-brand-800">My details</h2>
                    <dl class="space-y-1 text-sm">
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Category</dt><dd class="capitalize">{{ member.member_type ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">MDC no.</dt><dd>{{ member.mdc_no ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">NRIC</dt><dd class="font-mono">{{ member.nric_masked ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Mobile</dt><dd class="font-mono">{{ member.mobile_masked ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Joined</dt><dd>{{ fmt(member.joined_on) }}</dd></div>
                    </dl>
                    <Link href="/settings/profile" class="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline">Edit account &rarr;</Link>
                </section>

                <section :class="[card, edge.amber]" aria-labelledby="h-quick">
                    <h2 id="h-quick" class="mb-2 font-serif text-base font-semibold text-brand-800">Quick links</h2>
                    <ul class="space-y-2 text-sm">
                        <li><Link href="/conferences" class="font-medium text-brand-700 hover:underline">Conference registration</Link></li>
                        <li><Link href="/events" class="font-medium text-brand-700 hover:underline">Upcoming events</Link></li>
                        <li><Link href="/news" class="font-medium text-brand-700 hover:underline">News</Link></li>
                        <li><Link href="/settings/password" class="font-medium text-brand-700 hover:underline">Change password</Link></li>
                        <li><Link href="/contact" class="font-medium text-brand-700 hover:underline">Contact the secretariat</Link></li>
                    </ul>
                </section>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <section :class="[card, edge.ink]" aria-labelledby="h-reg">
                    <h2 id="h-reg" class="mb-3 font-serif text-base font-semibold text-brand-800">My conference registrations</h2>
                    <ul v-if="registrations.length" class="divide-y text-sm">
                        <li v-for="r in registrations" :key="r.id" class="flex items-center justify-between gap-2 py-2">
                            <span>{{ r.conference }}</span>
                            <span class="flex items-center gap-2">{{ rm(r.amount) }}<span class="rounded-full px-2 py-0.5 text-xs capitalize" :class="statusTone(r.status)">{{ r.status }}</span></span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-slate-500">No registrations yet. <Link href="/conferences" class="text-brand-700 underline">Browse conferences</Link>.</p>
                </section>

                <section :class="[card, edge.green]" aria-labelledby="h-pay">
                    <h2 id="h-pay" class="mb-3 font-serif text-base font-semibold text-brand-800">Payment history</h2>
                    <ul v-if="payments.length" class="divide-y text-sm">
                        <li v-for="p in payments" :key="p.id" class="flex items-center justify-between gap-2 py-2">
                            <span>{{ fmt(p.date) }}</span>
                            <span class="flex items-center gap-2">{{ rm(p.amount) }}<span class="rounded-full px-2 py-0.5 text-xs capitalize" :class="statusTone(p.status)">{{ p.status }}</span></span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-slate-500">No payments recorded.</p>
                </section>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <section :class="[card, edge.teal]" aria-labelledby="h-news">
                    <h2 id="h-news" class="mb-3 font-serif text-base font-semibold text-brand-800">Latest news</h2>
                    <ul class="space-y-2 text-sm">
                        <li v-for="n in news" :key="n.slug"><Link :href="`/news/${n.slug}`" class="font-medium text-brand-700 hover:underline">{{ n.title }}</Link> <span class="text-xs text-slate-500">{{ fmt(n.published_at) }}</span></li>
                        <li v-if="!news.length" class="text-slate-500">Nothing yet.</li>
                    </ul>
                </section>
                <section :class="[card, edge.amber]" aria-labelledby="h-ev">
                    <h2 id="h-ev" class="mb-3 font-serif text-base font-semibold text-brand-800">Upcoming events</h2>
                    <ul class="space-y-2 text-sm">
                        <li v-for="e in events" :key="e.slug"><Link :href="`/events/${e.slug}`" class="font-medium text-brand-700 hover:underline">{{ e.title }}</Link> <span class="text-xs text-slate-500">{{ fmt(e.starts_on) }}</span></li>
                        <li v-if="!events.length" class="text-slate-500">Nothing scheduled.</li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

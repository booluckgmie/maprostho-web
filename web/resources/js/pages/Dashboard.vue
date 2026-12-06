<script setup lang="ts">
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

const card = 'rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border';
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-2xl font-bold">Welcome, {{ member.name }}</h1>
                    <p class="text-sm text-muted-foreground">{{ member.email }}</p>
                </div>
                <a v-if="isStaff" href="/admin" class="rounded bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Open admin panel</a>
            </div>

            <p v-if="member.status === 'pending'" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="status">
                Your account is waiting for approval by a MAP officer. Some features unlock once it is approved.
            </p>

            <div class="grid gap-4 md:grid-cols-3">
                <section :class="card" aria-labelledby="h-membership">
                    <h2 id="h-membership" class="mb-2 text-sm font-semibold text-muted-foreground">Membership</h2>
                    <template v-if="membership">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize" :class="statusTone(membership.status)">{{ membership.status }}</span>
                        <p class="mt-3 text-sm">Valid until <strong>{{ fmt(membership.period_end) }}</strong></p>
                        <p v-if="daysLeft !== null" class="text-xs text-muted-foreground">
                            {{ daysLeft >= 0 ? `${daysLeft} days remaining` : `Expired ${-daysLeft} days ago` }}
                        </p>
                    </template>
                    <p v-else class="text-sm text-muted-foreground">No membership period on record yet.</p>
                    <Link href="/membership" class="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline">Fees and categories &rarr;</Link>
                </section>

                <section :class="card" aria-labelledby="h-profile">
                    <h2 id="h-profile" class="mb-2 text-sm font-semibold text-muted-foreground">My details</h2>
                    <dl class="space-y-1 text-sm">
                        <div class="flex justify-between gap-2"><dt class="text-muted-foreground">Category</dt><dd class="capitalize">{{ member.member_type ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-muted-foreground">MDC no.</dt><dd>{{ member.mdc_no ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-muted-foreground">NRIC</dt><dd class="font-mono">{{ member.nric_masked ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-muted-foreground">Mobile</dt><dd class="font-mono">{{ member.mobile_masked ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-muted-foreground">Joined</dt><dd>{{ fmt(member.joined_on) }}</dd></div>
                    </dl>
                    <Link href="/settings/profile" class="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline">Edit account &rarr;</Link>
                </section>

                <section :class="card" aria-labelledby="h-quick">
                    <h2 id="h-quick" class="mb-2 text-sm font-semibold text-muted-foreground">Quick links</h2>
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
                <section :class="card" aria-labelledby="h-reg">
                    <h2 id="h-reg" class="mb-3 text-sm font-semibold text-muted-foreground">My conference registrations</h2>
                    <ul v-if="registrations.length" class="divide-y text-sm">
                        <li v-for="r in registrations" :key="r.id" class="flex items-center justify-between gap-2 py-2">
                            <span>{{ r.conference }}</span>
                            <span class="flex items-center gap-2">{{ rm(r.amount) }}<span class="rounded-full px-2 py-0.5 text-xs capitalize" :class="statusTone(r.status)">{{ r.status }}</span></span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">No registrations yet. <Link href="/conferences" class="text-brand-700 underline">Browse conferences</Link>.</p>
                </section>

                <section :class="card" aria-labelledby="h-pay">
                    <h2 id="h-pay" class="mb-3 text-sm font-semibold text-muted-foreground">Payment history</h2>
                    <ul v-if="payments.length" class="divide-y text-sm">
                        <li v-for="p in payments" :key="p.id" class="flex items-center justify-between gap-2 py-2">
                            <span>{{ fmt(p.date) }}</span>
                            <span class="flex items-center gap-2">{{ rm(p.amount) }}<span class="rounded-full px-2 py-0.5 text-xs capitalize" :class="statusTone(p.status)">{{ p.status }}</span></span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">No payments recorded.</p>
                </section>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <section :class="card" aria-labelledby="h-news">
                    <h2 id="h-news" class="mb-3 text-sm font-semibold text-muted-foreground">Latest news</h2>
                    <ul class="space-y-2 text-sm">
                        <li v-for="n in news" :key="n.slug"><Link :href="`/news/${n.slug}`" class="font-medium text-brand-700 hover:underline">{{ n.title }}</Link> <span class="text-xs text-muted-foreground">{{ fmt(n.published_at) }}</span></li>
                        <li v-if="!news.length" class="text-muted-foreground">Nothing yet.</li>
                    </ul>
                </section>
                <section :class="card" aria-labelledby="h-ev">
                    <h2 id="h-ev" class="mb-3 text-sm font-semibold text-muted-foreground">Upcoming events</h2>
                    <ul class="space-y-2 text-sm">
                        <li v-for="e in events" :key="e.slug"><Link :href="`/events/${e.slug}`" class="font-medium text-brand-700 hover:underline">{{ e.title }}</Link> <span class="text-xs text-muted-foreground">{{ fmt(e.starts_on) }}</span></li>
                        <li v-if="!events.length" class="text-muted-foreground">Nothing scheduled.</li>
                    </ul>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

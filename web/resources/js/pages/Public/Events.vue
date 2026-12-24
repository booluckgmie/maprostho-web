<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ events: { data: { title: string; slug: string; starts_on: string | null; ends_on: string | null; venue: string | null; cover: string | null }[]; prev_page_url: string | null; next_page_url: string | null } }>();

// Dates arrive as plain Y-m-d (or ISO) strings. An event is "ended" once its last day is before today.
// The server lists upcoming events first, then past ones, newest first.
const ended = (e: { starts_on: string | null; ends_on: string | null }) => {
    const last = (e.ends_on ?? e.starts_on)?.slice(0, 10);
    return !!last && last < new Date().toLocaleDateString('en-CA');
};
</script>

<template>
    <PublicLayout title="Events">
        <h1 class="mb-6 text-3xl font-bold">Events</h1>
        <ul class="divide-y">
            <li v-for="e in events.data" :key="e.slug" class="flex gap-4 py-3">
                <img v-if="e.cover" :src="e.cover" :alt="e.title" loading="lazy" class="h-20 w-28 shrink-0 rounded-lg border object-cover" />
                <div>
                <Link :href="`/events/${e.slug}`" class="font-medium text-brand-700 hover:underline">{{ e.title }}</Link>
                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
                    <span v-if="ended(e)" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">Ended</span>
                    <span>{{ e.starts_on }}</span><span v-if="e.venue">{{ e.venue }}</span>
                </div>
                </div>
            </li>
            <li v-if="!events.data.length" class="py-3 text-slate-500">No events yet.</li>
        </ul>
        <nav v-if="events.prev_page_url || events.next_page_url" class="mt-6 flex gap-4 text-sm">
            <Link v-if="events.prev_page_url" :href="events.prev_page_url" class="text-brand-700 underline">Newer events</Link>
            <Link v-if="events.next_page_url" :href="events.next_page_url" class="text-brand-700 underline">Older events</Link>
        </nav>
    </PublicLayout>
</template>
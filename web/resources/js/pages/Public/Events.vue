<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ events: { data: { title: string; slug: string; starts_on: string | null; ends_on: string | null; venue: string | null }[] } }>();

// Dates arrive as plain Y-m-d (or ISO) strings. An event is "ended" once its last day is before today; it then stays
// listed for one more week and is moved to the News page automatically.
const ended = (e: { starts_on: string | null; ends_on: string | null }) => {
    const last = (e.ends_on ?? e.starts_on)?.slice(0, 10);
    return !!last && last < new Date().toLocaleDateString('en-CA');
};
</script>

<template>
    <PublicLayout title="Events">
        <h1 class="mb-6 text-3xl font-bold">Events</h1>
        <ul class="divide-y">
            <li v-for="e in events.data" :key="e.slug" class="py-3">
                <Link :href="`/events/${e.slug}`" class="font-medium text-brand-700 hover:underline">{{ e.title }}</Link>
                <div class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
                    <span v-if="ended(e)" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900" title="Moves to News one week after it ends">Ended</span>
                    <span>{{ e.starts_on }}</span><span v-if="e.venue">{{ e.venue }}</span>
                </div>
            </li>
            <li v-if="!events.data.length" class="py-3 text-slate-500">No upcoming events.</li>
        </ul>
    </PublicLayout>
</template>
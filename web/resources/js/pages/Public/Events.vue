<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ events: { data: { title: string; slug: string; starts_on: string; venue: string | null }[] } }>();
</script>

<template>
    <PublicLayout title="Events">
        <h1 class="mb-6 text-3xl font-bold">Events</h1>
        <ul class="divide-y">
            <li v-for="e in events.data" :key="e.slug" class="py-3">
                <Link :href="`/events/${e.slug}`" class="font-medium text-indigo-700 hover:underline">{{ e.title }}</Link>
                <div class="text-sm text-slate-500">{{ e.starts_on }} {{ e.venue }}</div>
            </li>
            <li v-if="!events.data.length" class="py-3 text-slate-500">No upcoming events.</li>
        </ul>
    </PublicLayout>
</template>
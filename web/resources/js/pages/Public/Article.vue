<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    title: string;
    body: string;
    date: string | null;
    cover?: string | null;
    event?: { starts_on: string | null; ends_on: string | null; venue: string | null; link: string | null };
}>();

const fmt = (d: string) => new Date(d).toLocaleDateString('en-MY', { dateStyle: 'long' });
const safeLink = (u: string | null) => (u && /^https?:\/\//i.test(u) ? u : null);
</script>

<template>
    <PublicLayout :title="title">
        <article class="prose max-w-3xl dark:prose-invert">
            <h1 class="mb-2 text-3xl font-bold">{{ title }}</h1>
            <template v-if="event">
                <p v-if="event.starts_on" class="text-sm text-slate-600">
                    {{ fmt(event.starts_on) }}<template v-if="event.ends_on && event.ends_on !== event.starts_on"> to {{ fmt(event.ends_on) }}</template>
                </p>
                <p v-if="event.venue" class="text-sm text-slate-600">{{ event.venue }}</p>
                <p v-if="safeLink(event.link)" class="mt-1 text-sm"><a :href="safeLink(event.link)!" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">More information</a></p>
            </template>
            <p v-else-if="date" class="mb-6 text-sm text-slate-500">{{ fmt(date) }}</p>
            <img v-if="cover" :src="cover" :alt="title" class="my-6 h-auto w-full rounded-xl border" />
            <!-- body is plain text; never render stored HTML unsanitised -->
            <div class="mt-4 whitespace-pre-line leading-relaxed">{{ body }}</div>
        </article>
    </PublicLayout>
</template>

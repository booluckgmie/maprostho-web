<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{ title: string; body: string; date: string | null }>();
</script>

<template>
    <PublicLayout :title="title">
        <article class="prose max-w-3xl dark:prose-invert">
            <h1 class="mb-2 text-3xl font-bold">{{ title }}</h1>
            <p v-if="date" class="mb-6 text-sm text-slate-500">{{ new Date(date).toLocaleDateString('en-MY', { dateStyle: 'long' }) }}</p>
            <!-- body is plain text; never render stored HTML unsanitised -->
            <div class="whitespace-pre-line leading-relaxed">{{ body }}</div>
        </article>
    </PublicLayout>
</template>
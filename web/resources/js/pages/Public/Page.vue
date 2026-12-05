<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{ title: string; sections: { heading: string; body?: string; list?: string[] }[] }>();
</script>

<template>
    <PublicLayout :title="title">
        <h1 class="mb-6 text-3xl font-bold">{{ title }}</h1>
        <section v-for="s in sections" :key="s.heading" class="mb-8">
            <h2 class="mb-2 text-xl font-semibold">{{ s.heading }}</h2>
            <p v-if="s.body" class="whitespace-pre-line leading-relaxed">{{ s.body }}</p>
            <ul v-if="s.list" class="list-disc space-y-1 pl-6"><li v-for="i in s.list" :key="i">{{ i }}</li></ul>
        </section>
    </PublicLayout>
</template>
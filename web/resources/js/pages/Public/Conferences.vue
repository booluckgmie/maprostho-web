<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{ conferences: { name: string; slug: string; year: number; status: string }[] }>();
</script>

<template>
    <PublicLayout title="Conferences">
        <h1 class="mb-6 text-3xl font-bold">Annual General Meeting &amp; Conferences</h1>
        <ul class="space-y-3">
            <li v-for="c in conferences" :key="c.slug" class="rounded border p-4">
                <div class="font-semibold">{{ c.name }}</div>
                <div class="text-sm text-slate-500">{{ c.year }} &middot; {{ c.status === 'open' ? 'Registration open' : 'Closed' }}</div>
                <Link v-if="c.status === 'open'" :href="`/conferences/${c.slug}/register`" class="mt-2 inline-block rounded bg-leaf-700 hover:bg-leaf-800 px-3 py-1.5 text-sm text-white">Register</Link>
            </li>
        </ul>
        <figure class="mt-8">
            <h2 class="mb-3 text-xl font-semibold">Past conference</h2>
            <img src="/img/ref/promo_ugAGM2023.jpeg" alt="Promotional poster for the MAP Annual General Meeting 2023" loading="lazy" class="h-auto w-full max-w-md rounded-xl border" />
        </figure>
    </PublicLayout>
</template>
<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps<{ title?: string }>();
const open = ref(false);
const user = computed(() => (usePage().props as any).auth?.user);
const nav = [
    ['About', '/about'], ['Membership', '/membership'], ['News', '/news'],
    ['Events', '/events'], ['Conferences', '/conferences'], ['MAP CARE', '/map-care'], ['Contact', '/contact'],
];
</script>

<template>
    <Head :title="title ? `${title} | MAP` : 'Malaysian Association for Prosthodontics'" />
    <div class="flex min-h-screen flex-col bg-white text-slate-800 dark:bg-slate-950 dark:text-slate-100">
        <header class="sticky top-0 z-20 border-b bg-white/90 backdrop-blur dark:bg-slate-950/90">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
                <Link href="/" class="text-lg font-bold tracking-tight text-indigo-700 dark:text-indigo-300">MAP Prostho</Link>
                <button class="rounded border px-3 py-1 md:hidden" :aria-expanded="open" aria-label="Menu" @click="open = !open">Menu</button>
                <nav class="hidden items-center gap-5 text-sm md:flex">
                    <Link v-for="[label, href] in nav" :key="href" :href="href" class="hover:text-indigo-600">{{ label }}</Link>
                    <Link v-if="user" href="/dashboard" class="rounded bg-indigo-600 px-3 py-1.5 text-white">Dashboard</Link>
                    <Link v-else href="/login" class="rounded bg-indigo-600 px-3 py-1.5 text-white">Member login</Link>
                </nav>
            </div>
            <nav v-if="open" class="flex flex-col gap-2 border-t px-4 py-3 text-sm md:hidden">
                <Link v-for="[label, href] in nav" :key="href" :href="href">{{ label }}</Link>
                <Link :href="user ? '/dashboard' : '/login'" class="font-semibold text-indigo-600">{{ user ? 'Dashboard' : 'Member login' }}</Link>
            </nav>
        </header>
        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8"><slot /></main>
        <footer class="border-t py-6 text-center text-xs text-slate-500">
            Malaysian Association for Prosthodontics &middot; c/o Malaysian Dental Association, Petaling Jaya
        </footer>
    </div>
</template>
<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref } from 'vue';

// The 3D crowns are a fixed full-page background; three.js loads after first paint.
const HeroScene = defineAsyncComponent(() => import('@/components/HeroScene.vue'));

// panel=false lets a page (the home hero) sit directly on the background; other pages get a translucent reading panel.
withDefaults(defineProps<{ title?: string; panel?: boolean }>(), { panel: true });
const open = ref(false);
const user = computed(() => (usePage().props as any).auth?.user);
const nav = [
    ['About', '/about'], ['President', '/president'], ['Committee', '/executive-council'], ['Membership', '/membership'], ['News', '/news'],
    ['Events', '/events'], ['Conferences', '/conferences'], ['MAP CARE', '/map-care'], ['Contact', '/contact'],
];
const ext = [
    ['Gallery', 'https://www.reabr.com/b/8187418638032194'],
    ['JSC 2026', 'https://maad.com.my/jsc2026.html'],
];
</script>

<template>
    <Head :title="title ? `${title} | MAP` : 'Malaysian Association for Prosthodontics'" />
    <div class="relative flex min-h-screen flex-col bg-gradient-to-b from-[#05272b] via-brand-800 to-[#05272b] text-slate-800">
        <HeroScene />
        <header class="sticky top-0 z-20 border-b border-white/20 bg-white/85 backdrop-blur-md">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
                <Link href="/" class="mr-3 flex shrink-0 items-center gap-2 whitespace-nowrap text-lg font-bold tracking-tight text-brand-700 dark:text-brand-300"><img src="/img/logo.png" alt="" class="h-9 w-auto" />MAP</Link>
                <button class="rounded border px-3 py-1 xl:hidden" :aria-expanded="open" aria-label="Menu" @click="open = !open">Menu</button>
                <nav class="hidden items-center gap-4 whitespace-nowrap text-sm xl:flex">
                    <Link v-for="[label, href] in nav" :key="href" :href="href" class="hover:text-brand-600">{{ label }}</Link>
                    <a v-for="[label, href] in ext" :key="href" :href="href" target="_blank" rel="noopener noreferrer" class="hover:text-brand-600">{{ label }}</a>
                    <Link v-if="user" href="/dashboard" class="rounded bg-brand-600 px-3 py-1.5 text-white">Dashboard</Link>
                    <Link v-else href="/login" class="rounded bg-brand-600 px-3 py-1.5 text-white">Member login</Link>
                </nav>
            </div>
            <nav v-if="open" class="flex flex-col gap-2 border-t px-4 py-3 text-sm xl:hidden">
                <Link v-for="[label, href] in nav" :key="href" :href="href">{{ label }}</Link>
                <a v-for="[label, href] in ext" :key="href" :href="href" target="_blank" rel="noopener noreferrer">{{ label }}</a>
                <Link :href="user ? '/dashboard' : '/login'" class="font-semibold text-brand-600">{{ user ? 'Dashboard' : 'Member login' }}</Link>
            </nav>
        </header>
        <main class="relative z-10 mx-auto w-full max-w-6xl flex-1 px-4 py-8">
            <div v-if="panel" class="rounded-2xl bg-white/90 p-6 shadow-xl backdrop-blur-md md:p-8"><slot /></div>
            <slot v-else />
        </main>
        <footer class="relative z-10 border-t border-white/20 bg-white/85 py-8 text-sm text-slate-600 backdrop-blur-md">
            <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-3">
                    <img src="/img/logo.png" alt="" class="h-12 w-auto" />
                    <div class="font-semibold">Malaysian Association<br />for Prosthodontics</div>
                </div>
                <ul class="space-y-1">
                    <li><a href="mailto:maprostho@gmail.com" class="hover:underline">maprostho@gmail.com</a></li>
                    <li><a href="https://www.facebook.com/MalaysianAssociationForProsthodontics/" target="_blank" rel="noopener noreferrer" class="hover:underline">Facebook: MalaysianAssociationForProsthodontics</a></li>
                    <li><a href="https://www.instagram.com/maprostho/" target="_blank" rel="noopener noreferrer" class="hover:underline">Instagram: @maprostho</a></li>
                </ul>
                <div class="text-xs">c/o Malaysian Dental Association, Petaling Jaya<br />&copy; {{ new Date().getFullYear() }} Malaysian Association for Prosthodontics. <Link href="/privacy" class="underline">Privacy</Link></div>
            </div>
        </footer>
    </div>
</template>
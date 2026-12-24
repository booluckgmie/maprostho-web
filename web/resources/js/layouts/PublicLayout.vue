<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref } from 'vue';

// Fixed 3D scene, used by the home hero only; three.js loads after first paint.
const HeroScene = defineAsyncComponent(() => import('@/components/HeroScene.vue'));

const props = withDefaults(defineProps<{ title?: string; hero?: boolean }>(), { hero: false });

const open = ref(false);
const scrolled = ref(false);
const user = computed(() => (usePage().props as any).auth?.user);

type Item = { label: string; href: string; external?: boolean };
const nav: { label: string; href?: string; children?: Item[] }[] = [
    { label: 'About', href: '/about', children: [
        { label: 'About MAP', href: '/about' },
        { label: 'Message from the President', href: '/president' },
        { label: 'Executive Committee', href: '/executive-council' },
        { label: 'MAP CARE', href: '/map-care' },
        { label: 'ICAARD', href: '/icaard' },
    ] },
    { label: 'Membership', href: '/membership', children: [
        { label: 'Categories and fees', href: '/membership' },
        { label: 'Join MAP', href: '/register' },
        { label: 'Member login', href: '/login' },
    ] },
    { label: 'Events', href: '/events' },
    { label: 'Conferences', href: '/conferences', children: [
        { label: 'AGM and conferences', href: '/conferences' },
        { label: 'JSC 2026', href: 'https://maad.com.my/jsc2026.html', external: true },
        { label: 'Photo gallery', href: 'https://www.reabr.com/b/8187418638032194', external: true },
    ] },
    { label: 'News', href: '/news' },
    { label: 'Contact', href: '/contact' },
];

// Transparent over the dark hero, solid everywhere else (and once the hero is scrolled).
const solid = computed(() => !props.hero || scrolled.value);
const onScroll = () => { scrolled.value = scrollY > 40; };
onMounted(() => { onScroll(); addEventListener('scroll', onScroll, { passive: true }); });
onBeforeUnmount(() => removeEventListener('scroll', onScroll));
</script>

<template>
    <Head :title="title ? `${title} | MAP` : 'Malaysian Association for Prosthodontics'" />
    <div class="flex min-h-screen flex-col bg-ivory-50 font-sans text-ink antialiased">
        <!-- Dark hero backdrop + fixed 3D scene (home only). Home sections below are semi-transparent so the crowns stay visible behind them. -->
        <template v-if="hero">
            <div class="fixed inset-0 -z-0 bg-gradient-to-b from-[#05272b] via-[#0a4a50] to-[#0b5a60]" aria-hidden="true" />
            <HeroScene />
        </template>

        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded focus:bg-white focus:px-3 focus:py-2">Skip to content</a>

        <header
            class="fixed inset-x-0 top-0 z-40 transition-colors duration-300"
            :class="solid ? 'border-b border-ink/10 bg-ivory-50/95 text-ink backdrop-blur' : 'bg-transparent text-white'"
        >
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
                <Link href="/" class="flex items-center gap-2.5" aria-label="MAP home">
                    <img src="/img/logo.png" alt="" class="h-9 w-auto" />
                    <span class="hidden font-serif text-lg font-semibold leading-none sm:block">Malaysian Association<br /><span class="text-[13px] font-medium opacity-80">for Prosthodontics</span></span>
                </Link>

                <nav class="hidden items-center gap-1 text-[15px] lg:flex" aria-label="Primary">
                    <div v-for="item in nav" :key="item.label" class="group relative">
                        <Link :href="item.href!" class="flex items-center gap-1 rounded-md px-3 py-2 transition-colors" :class="solid ? 'hover:bg-ink/5' : 'hover:bg-white/10'">
                            {{ item.label }}
                            <svg v-if="item.children" class="h-3.5 w-3.5 opacity-60" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5.5 7.5 10 12l4.5-4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </Link>
                        <div v-if="item.children" class="invisible absolute left-0 top-full min-w-56 pt-2 opacity-0 transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                            <ul class="overflow-hidden rounded-xl border border-ink/10 bg-white py-1.5 text-ink shadow-xl">
                                <li v-for="c in item.children" :key="c.href">
                                    <a v-if="c.external" :href="c.href" target="_blank" rel="noopener noreferrer" class="block px-4 py-2 text-sm hover:bg-ivory-100">{{ c.label }} <span aria-hidden="true">&nearr;</span></a>
                                    <Link v-else :href="c.href" class="block px-4 py-2 text-sm hover:bg-ivory-100">{{ c.label }}</Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>

                <div class="flex items-center gap-2">
                    <Link
                        :href="user ? '/dashboard' : '/login'"
                        class="hidden rounded-full px-5 py-2 text-sm font-semibold transition sm:block"
                        :class="solid ? 'bg-brand-700 text-white hover:bg-brand-800' : 'bg-white text-brand-800 hover:bg-ivory-100'"
                    >{{ user ? 'Dashboard' : 'Member login' }}</Link>
                    <button class="rounded-md border px-3 py-1.5 text-sm lg:hidden" :class="solid ? 'border-ink/20' : 'border-white/40'" :aria-expanded="open" aria-controls="mobile-nav" @click="open = !open">
                        {{ open ? 'Close' : 'Menu' }}
                    </button>
                </div>
            </div>

            <nav v-if="open" id="mobile-nav" class="max-h-[80vh] overflow-y-auto border-t border-ink/10 bg-ivory-50 px-4 py-3 text-ink lg:hidden" aria-label="Mobile">
                <div v-for="item in nav" :key="item.label" class="border-b border-ink/5 py-2">
                    <Link :href="item.href!" class="block py-1.5 font-semibold" @click="open = false">{{ item.label }}</Link>
                    <ul v-if="item.children" class="mb-1 ml-3 border-l border-ink/10 pl-3 text-sm">
                        <li v-for="c in item.children" :key="c.href">
                            <a v-if="c.external" :href="c.href" target="_blank" rel="noopener noreferrer" class="block py-1.5">{{ c.label }} &nearr;</a>
                            <Link v-else :href="c.href" class="block py-1.5" @click="open = false">{{ c.label }}</Link>
                        </li>
                    </ul>
                </div>
                <Link :href="user ? '/dashboard' : '/login'" class="mt-3 block rounded-full bg-brand-700 py-2.5 text-center font-semibold text-white" @click="open = false">{{ user ? 'Dashboard' : 'Member login' }}</Link>
            </nav>
        </header>

        <main id="main" class="relative z-10 flex-1">
            <slot v-if="hero" />
            <!-- Inner pages: content sits on clean ivory with serif headings. -->
            <div v-else class="mx-auto w-full max-w-5xl px-4 pb-20 pt-28 [&_h1]:font-serif [&_h1]:text-4xl [&_h1]:font-semibold [&_h1]:tracking-tight [&_h1]:text-brand-800 [&_h2]:font-serif [&_h2]:font-semibold [&_h2]:text-ink">
                <slot />
            </div>
        </main>

        <footer class="relative z-10 bg-[#05272b] text-ivory-100">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-4">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-3">
                        <img src="/img/logo.png" alt="" class="h-12 w-auto" />
                        <div class="font-serif text-xl font-semibold leading-tight">Malaysian Association<br />for Prosthodontics</div>
                    </div>
                    <p class="mt-4 max-w-sm text-sm text-ivory-100/70">Also known as Persatuan Prostodontik Malaysia. Advancing the art and science of prosthodontics through education, research and patient care.</p>
                </div>
                <div>
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-widest text-brand-300">Explore</h2>
                    <ul class="space-y-2 text-sm">
                        <li><Link href="/about" class="hover:underline">About</Link></li>
                        <li><Link href="/membership" class="hover:underline">Membership</Link></li>
                        <li><Link href="/conferences" class="hover:underline">Conferences</Link></li>
                        <li><Link href="/news" class="hover:underline">News</Link></li>
                        <li><Link href="/privacy" class="hover:underline">Privacy</Link></li>
                    </ul>
                </div>
                <div>
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-widest text-brand-300">Contact</h2>
                    <ul class="space-y-2 text-sm">
                        <li><a href="mailto:maprostho@gmail.com" class="hover:underline">maprostho@gmail.com</a></li>
                        <li><a href="https://www.facebook.com/MalaysianAssociationForProsthodontics/" target="_blank" rel="noopener noreferrer" class="hover:underline">Facebook</a></li>
                        <li><a href="https://www.instagram.com/maprostho/" target="_blank" rel="noopener noreferrer" class="hover:underline">Instagram</a></li>
                        <li class="pt-1 text-ivory-100/70">c/o Malaysian Dental Association,<br />Petaling Jaya, Selangor</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-xs text-ivory-100/50">&copy; {{ new Date().getFullYear() }} Malaysian Association for Prosthodontics. All rights reserved.</div>
        </footer>
    </div>
</template>

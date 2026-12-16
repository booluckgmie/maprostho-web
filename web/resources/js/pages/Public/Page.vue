<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{ title: string; sections: { heading: string; body?: string; list?: string[]; links?: { label: string; href: string }[]; images?: { src: string; alt: string }[]; map?: { lat: number; lon: number; label: string }; people?: { name: string; role?: string; photo?: string }[] }[] }>();
</script>

<template>
    <PublicLayout :title="title">
        <h1 class="mb-6 text-3xl font-bold">{{ title }}</h1>
        <section v-for="s in sections" :key="s.heading" class="mb-8">
            <h2 class="mb-2 text-xl font-semibold">{{ s.heading }}</h2>
            <p v-if="s.body" class="whitespace-pre-line leading-relaxed">{{ s.body }}</p>
            <ul v-if="s.list" class="list-disc space-y-1 pl-6"><li v-for="i in s.list" :key="i">{{ i }}</li></ul>
            <div v-if="s.map" class="mt-3">
                <iframe
                    :title="'Map: ' + s.map.label"
                    class="h-72 w-full rounded-xl border md:h-96"
                    loading="lazy"
                    referrerpolicy="no-referrer"
                    :src="`https://www.openstreetmap.org/export/embed.html?bbox=${s.map.lon - 0.004},${s.map.lat - 0.0025},${s.map.lon + 0.004},${s.map.lat + 0.0025}&layer=mapnik&marker=${s.map.lat},${s.map.lon}`"
                ></iframe>
                <p class="mt-2 text-sm text-neutral-600">Map data &copy; OpenStreetMap contributors.</p>
                <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <a :href="`https://www.openstreetmap.org/?mlat=${s.map.lat}&mlon=${s.map.lon}#map=18/${s.map.lat}/${s.map.lon}`" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">Open in OpenStreetMap</a>
                    <a :href="`https://www.google.com/maps/search/?api=1&query=${s.map.lat},${s.map.lon}`" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">Google Maps</a>
                    <a :href="`https://maps.apple.com/?ll=${s.map.lat},${s.map.lon}&q=${encodeURIComponent(s.map.label)}`" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">Apple Maps</a>
                    <a :href="`https://waze.com/ul?ll=${s.map.lat},${s.map.lon}&navigate=yes`" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">Waze</a>
                    <a :href="`geo:${s.map.lat},${s.map.lon}?q=${s.map.lat},${s.map.lon}(${encodeURIComponent(s.map.label)})`" class="text-brand-700 underline">Open in your map app</a>
                </p>
            </div>
            <ul v-if="s.people" class="grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                <li v-for="p in s.people" :key="p.name" class="text-center">
                    <img v-if="p.photo" :src="p.photo" :alt="p.name" loading="lazy" class="mx-auto aspect-[3/4] w-full max-w-56 rounded-xl border object-cover object-top" />
                    <div v-else class="mx-auto flex aspect-[3/4] w-full max-w-56 items-center justify-center rounded-xl border bg-neutral-100 text-sm text-neutral-500">Photo to come</div>
                    <p class="mt-2 font-medium">{{ p.name }}</p>
                    <p v-if="p.role" class="text-sm text-neutral-600">{{ p.role }}</p>
                </li>
            </ul>
            <div v-if="s.images" class="mt-3 grid gap-4" :class="s.images.length > 1 ? 'md:grid-cols-2' : ''">
                <img v-for="img in s.images" :key="img.src" :src="img.src" :alt="img.alt" loading="lazy" class="h-auto max-w-full rounded-xl border" :class="img.src.endsWith('.svg') ? 'max-h-48 w-auto border-0' : 'w-full'" />
            </div>
            <ul v-if="s.links" class="list-disc space-y-1 pl-6"><li v-for="l in s.links" :key="l.href"><a :href="l.href" class="text-brand-700 underline" target="_blank" rel="noopener noreferrer">{{ l.label }}</a></li></ul>
        </section>
    </PublicLayout>
</template>
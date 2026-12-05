<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{ status: string; conference: string; reference: string }>();
</script>

<template>
    <PublicLayout title="Registration">
        <h1 class="mb-4 text-3xl font-bold">{{ conference }}</h1>
        <p v-if="status === 'paid'" class="rounded border border-green-300 bg-green-50 p-4 text-green-900">Payment received. Thank you, your registration is confirmed.</p>
        <p v-else-if="status === 'failed'" class="rounded border border-red-300 bg-red-50 p-4 text-red-900">The payment was not completed. Please contact the secretariat quoting the reference below.</p>
        <p v-else class="rounded border border-amber-300 bg-amber-50 p-4 text-amber-900">
            We are waiting for confirmation from the payment provider. This page does not update by itself: refresh in a minute, or contact the secretariat if it stays pending.
        </p>
        <p class="mt-4 text-sm text-slate-500">Reference: {{ reference }}</p>
    </PublicLayout>
</template>

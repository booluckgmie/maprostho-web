<script setup lang="ts">
interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <img src="/img/logo.png" alt="" class="h-8 w-auto shrink-0 rounded bg-white/95 p-0.5" />
    <div class="ml-1 grid flex-1 text-left leading-tight">
        <span class="truncate font-serif text-[15px] font-semibold">Malaysian Association</span>
        <span class="truncate text-[11px] opacity-70">for Prosthodontics</span>
    </div>
</template>

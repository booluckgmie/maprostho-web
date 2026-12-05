<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    conference: { name: string; slug: string; year: number; starts_on: string | null; venue: string | null };
    fees: { id: number; name: string; amount_cents: number }[];
}>();

const form = useForm({
    fee_category_id: '' as number | '',
    title: '', full_name: '', nric_passport: '', email: '', phone: '',
    institution: '', practice_address: '', mdc_registration: '', participant_type: '',
    meal_preference: '', dietary_requirements: '',
    attendees: [{ name: '', email: '' }, { name: '', email: '' }],
    consent: false,
});

const rm = (cents: number) => `RM ${(cents / 100).toFixed(2)}`;
const submit = () => form.post(`/conferences/${props.conference.slug}/register`);
const input = 'w-full rounded border px-3 py-2 dark:bg-slate-900';
</script>

<template>
    <PublicLayout :title="`Register: ${conference.name}`">
        <h1 class="mb-1 text-3xl font-bold">{{ conference.name }}</h1>
        <p v-if="conference.venue" class="mb-6 text-slate-500">{{ conference.venue }}</p>

        <form class="max-w-2xl space-y-5" @submit.prevent="submit">
            <p v-if="form.errors.payment" class="rounded border border-red-300 bg-red-50 p-3 text-red-900" role="alert">{{ form.errors.payment }}</p>

            <fieldset>
                <legend class="mb-1 font-semibold">Registration category</legend>
                <label v-for="f in fees" :key="f.id" class="flex items-center gap-2 py-1">
                    <input v-model="form.fee_category_id" type="radio" :value="f.id" required /> {{ f.name }} <span class="text-slate-500">({{ rm(f.amount_cents) }})</span>
                </label>
                <p v-if="form.errors.fee_category_id" class="text-sm text-red-600">{{ form.errors.fee_category_id }}</p>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <label>Title<input v-model="form.title" :class="input" autocomplete="honorific-prefix" /></label>
                <label>Full name<input v-model="form.full_name" :class="input" required autocomplete="name" /><span class="text-sm text-red-600">{{ form.errors.full_name }}</span></label>
                <label>NRIC / passport<input v-model="form.nric_passport" :class="input" required autocomplete="off" /><span class="text-sm text-red-600">{{ form.errors.nric_passport }}</span></label>
                <label>MDC registration no.<input v-model="form.mdc_registration" :class="input" /></label>
                <label>Email<input v-model="form.email" type="email" :class="input" required autocomplete="email" /><span class="text-sm text-red-600">{{ form.errors.email }}</span></label>
                <label>Mobile phone<input v-model="form.phone" type="tel" :class="input" required autocomplete="tel" /><span class="text-sm text-red-600">{{ form.errors.phone }}</span></label>
                <label>Institution<input v-model="form.institution" :class="input" /></label>
                <label>Participant type<input v-model="form.participant_type" :class="input" /></label>
            </div>
            <label class="block">Practice address<textarea v-model="form.practice_address" :class="input" rows="2" /></label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label>Meal preference<input v-model="form.meal_preference" :class="input" /></label>
                <label>Dietary requirements<input v-model="form.dietary_requirements" :class="input" /></label>
            </div>

            <fieldset>
                <legend class="mb-1 font-semibold">Additional participants (optional)</legend>
                <div v-for="(a, i) in form.attendees" :key="i" class="mb-2 grid gap-2 sm:grid-cols-2">
                    <input v-model="a.name" :class="input" placeholder="Name" :aria-label="`Participant ${i + 2} name`" />
                    <input v-model="a.email" type="email" :class="input" placeholder="Email" :aria-label="`Participant ${i + 2} email`" />
                </div>
            </fieldset>

            <label class="flex items-start gap-2 text-sm">
                <input v-model="form.consent" type="checkbox" class="mt-1" required />
                <span>
                    I consent to MAP collecting and processing my personal data for this conference registration, as described in the
                    <a href="/privacy" class="underline" target="_blank">privacy notice</a> (PDPA 2010).
                </span>
            </label>
            <p v-if="form.errors.consent" class="text-sm text-red-600">{{ form.errors.consent }}</p>

            <button type="submit" class="rounded bg-indigo-600 px-5 py-2 text-white disabled:opacity-50" :disabled="form.processing">Proceed to payment</button>
        </form>
    </PublicLayout>
</template>

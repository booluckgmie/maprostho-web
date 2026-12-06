<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData, type User } from '@/types';

interface Props {
    member: { status: string; member_type: string | null; mdc_no: string | null; organization: string | null; nric_masked: string | null; mobile_masked: string | null; joined_on: string | null; renewal_due_on: string | null };
    mustVerifyEmail: boolean;
    status?: string;
    className?: string;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profile settings',
        href: '/settings/profile',
    },
];

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

const initials = (user.name ?? '').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]?.toUpperCase()).join('') || 'M';
const fmt = (v: string | null) => (v ? new Date(v).toLocaleDateString('en-MY', { dateStyle: 'medium' }) : '-');
const details = [
    ['Category', props.member.member_type ?? '-'],
    ['MDC no.', props.member.mdc_no ?? '-'],
    ['Organisation', props.member.organization ?? '-'],
    ['NRIC / passport', props.member.nric_masked ?? '-'],
    ['Mobile', props.member.mobile_masked ?? '-'],
    ['Member since', fmt(props.member.joined_on)],
    ['Renewal due', fmt(props.member.renewal_due_on)],
];

const form = useForm({
    name: user.name,
    email: user.email,
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Profile settings" />

        <SettingsLayout>
            <!-- Profile card -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="relative h-24 bg-gradient-to-r from-[#05272b] via-brand-800 to-brand-500">
                    <div class="absolute -right-6 -top-10 h-36 w-36 rounded-full bg-white/10"></div>
                    <div class="absolute bottom-0 right-24 h-20 w-20 rounded-full bg-leaf-500/30"></div>
                </div>
                <div class="px-5 pb-5">
                    <div class="relative -mt-8 flex items-start gap-4">
                        <div class="grid h-16 w-16 shrink-0 place-items-center rounded-full border-4 border-white bg-brand-700 font-serif text-xl font-semibold text-white shadow">{{ initials }}</div>
                        <!-- pt-10 starts the name below the banner (the avatar overlaps it by 2rem) so dark text never sits on the dark gradient -->
                        <div class="pt-10">
                            <h2 class="font-serif text-xl font-semibold leading-tight text-brand-800">{{ user.name }}</h2>
                            <p class="text-sm text-slate-500">{{ user.email }}</p>
                        </div>
                        <span class="ml-auto mt-10 rounded-full px-3 py-0.5 text-xs font-medium capitalize" :class="member.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'">{{ member.status }}</span>
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div v-for="[label, value] in details" :key="label">
                            <dt class="text-xs uppercase tracking-wide text-slate-500">{{ label }}</dt>
                            <dd class="font-medium capitalize text-slate-800" :class="label.startsWith('NRIC') || label === 'Mobile' ? 'font-mono normal-case' : ''">{{ value }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 text-xs text-slate-500">To change your category, MDC number or other membership details, contact the secretariat.</p>
                </div>
            </div>

            <div class="flex flex-col space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <HeadingSmall title="Profile information" description="Update your name and email address" />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" placeholder="Full name" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                            autocomplete="username"
                            placeholder="Email address"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at">
                        <p class="mt-2 text-sm text-neutral-800">
                            Your email address is unverified.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="focus:outline-hidden rounded-md text-sm text-neutral-600 underline hover:text-neutral-900 focus:ring-2 focus:ring-offset-2"
                            >
                                Click here to re-send the verification email.
                            </Link>
                        </p>

                        <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            A new verification link has been sent to your email address.
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="form.processing">Save</Button>

                        <TransitionRoot
                            :show="form.recentlySuccessful"
                            enter="transition ease-in-out"
                            enter-from="opacity-0"
                            leave="transition ease-in-out"
                            leave-to="opacity-0"
                        >
                            <p class="text-sm text-neutral-600">Saved.</p>
                        </TransitionRoot>
                    </div>
                </form>
            </div>

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>

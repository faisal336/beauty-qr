<x-dashboard-layout title="Account" eyebrow="Dashboard / Account" nav="settings">
    <div class="max-w-3xl mx-auto p-8 space-y-6">

        <div class="mb-4">
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Dashboard</div>
            <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">Account</h1>
            <p class="text-stone-600 mt-1">Your login details and password.</p>
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6">
            @include('profile.partials.update-password-form')
        </div>

        <div class="bg-white rounded-2xl ring-1 ring-rose-200 shadow-card p-6">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-dashboard-layout>

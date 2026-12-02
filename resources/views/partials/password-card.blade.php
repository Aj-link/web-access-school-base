{{--
    ✅ "Password" card at the bottom of every profile page (Admin, Program Head, Faculty).
    @include('partials.password-card', ['settingsRoute' => route('admin.settings')])
--}}
<div class="mt-6 bg-white dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center gap-4">
    <div class="shrink-0 size-10 rounded-full bg-[#E8F3EC] dark:bg-[#1C6B45]/25 text-[#1C6B45] dark:text-[#9FD3AE] flex items-center justify-center">
        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
    </div>
    <div class="min-w-0 flex-1">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-white">Password</h3>
        <p class="text-xs text-gray-500 dark:text-neutral-400 mt-0.5">
            Change the password you use to sign in. Use a strong one that only you know.
        </p>
    </div>
    <a href="{{ $settingsRoute }}" wire:navigate
       class="shrink-0 inline-flex justify-center px-4 py-2 text-sm font-semibold rounded-lg bg-[#123524] text-white hover:bg-[#0B2418] transition">
        Change password
    </a>
</div>

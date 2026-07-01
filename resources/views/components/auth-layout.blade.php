@props(['title' => config('app.name')])

<x-app-layout :title="$title">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-8">
                <a href="/" class="text-sm font-semibold text-zinc-950">{{ config('app.name') }}</a>
                <h1 class="mt-6 text-2xl font-semibold tracking-normal text-zinc-950">{{ $title }}</h1>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white p-6 shadow-sm">
                {{ $slot }}
            </div>
        </div>
    </main>
</x-app-layout>

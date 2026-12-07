<x-app-layout :title="$work->title">
    <main class="mx-auto min-h-dvh w-full max-w-3xl px-4 py-5 pb-28 sm:px-8 sm:py-8">
        <a href="{{ route('evaluator.works.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-brand-700 hover:text-brand-900">
            Meus Trabalhos
        </a>
        <livewire:evaluator.evaluation-form :work="$work" />
    </main>
</x-app-layout>

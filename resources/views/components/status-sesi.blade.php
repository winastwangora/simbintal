@if (session('status'))
    <div role="status" class="mb-6 flex items-start gap-2 rounded-xl border-2 border-brand-600 bg-brand-50 p-4 text-brand-900">
        <x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-700" aria-hidden="true" />
        <p>{{ session('status') }}</p>
    </div>
@endif

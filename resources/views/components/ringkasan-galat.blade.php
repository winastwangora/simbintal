@if ($errors->any())
    <div role="alert" tabindex="-1" data-ringkasan-galat class="mb-6 rounded-xl border-2 border-red-700 bg-red-50 p-4 text-red-900">
        <p class="flex items-center gap-2 font-semibold"><x-heroicon-s-exclamation-triangle class="size-5 shrink-0" aria-hidden="true" />Periksa isian berikut:</p>
        <ul class="mt-2 list-disc space-y-1 pl-6 text-sm">
            @foreach ($errors->all() as $galat)
                <li>{{ $galat }}</li>
            @endforeach
        </ul>
    </div>
@endif

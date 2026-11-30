@if (session('status'))
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <x-icon name="check-circle" class="mt-0.5 size-5 text-emerald-600" />
        <p>{{ session('status') }}</p>
    </div>
@endif
@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
        <x-icon name="warning" class="mt-0.5 size-5 text-rose-600" />
        <ul class="space-y-0.5">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

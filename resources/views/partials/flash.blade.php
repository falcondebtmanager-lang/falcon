@if (session('status'))
    <div class="mb-4 rounded-sm border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        {{ session('status') }}
    </div>
@endif

@if (session('invitation_link'))
    <div class="mb-4 rounded-sm border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
        <p class="font-medium">Invitation link (email is logged in local development):</p>
        <input type="text" readonly value="{{ session('invitation_link') }}"
               class="mt-2 w-full rounded border border-brand-200 bg-white px-3 py-2 font-mono text-xs text-slate-700"
               onclick="this.select()">
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-sm border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

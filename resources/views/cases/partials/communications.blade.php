@can('manage-communications')
<section class="card">
    <div class="card-header">
        <h2 class="card-title">Communications</h2>
        <a href="{{ route('templates.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-800">Templates</a>
    </div>

    <div class="divide-y divide-line">
        @forelse ($case->communications as $communication)
            <div class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    <span class="badge bg-brand-100 text-brand-800">{{ ucfirst($communication->channel) }}</span>
                    <span>{{ ucfirst($communication->direction) }}</span>
                    <span>&middot;</span>
                    <span>{{ $communication->user?->name ?? 'System' }}</span>
                    <span>&middot;</span>
                    <span>{{ $communication->created_at->diffForHumans() }}</span>
                    <span class="badge {{ $communication->status === 'sent' ? 'bg-emerald-100 text-emerald-800' : ($communication->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700') }}">{{ ucfirst($communication->status) }}</span>
                </div>
                @if ($communication->subject)<p class="mt-1 text-sm font-semibold">{{ $communication->subject }}</p>@endif
                <p class="mt-1 whitespace-pre-line text-sm text-muted">{{ $communication->body }}</p>
            </div>
        @empty
            <p class="p-4 text-sm text-muted">No communications logged.</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('cases.communications.store', $case) }}" class="grid gap-3 border-t border-line p-4 sm:grid-cols-2">
        @csrf
        <div><label class="label" for="comm_channel">Channel</label><select class="input" id="comm_channel" name="channel"><option value="email">Email</option><option value="sms">SMS</option><option value="call">Call</option><option value="letter">Letter</option><option value="note">Note</option></select></div>
        <div><label class="label" for="comm_contact">Contact (email / phone)</label><input class="input" id="comm_contact" name="contact" maxlength="255"></div>
        <div class="sm:col-span-2"><label class="label" for="comm_subject">Subject</label><input class="input" id="comm_subject" name="subject" maxlength="255"></div>
        <div class="sm:col-span-2">
            <label class="label" for="comm_body">Message</label>
            <textarea class="input" id="comm_body" name="body" rows="3" required maxlength="5000"></textarea>
            @if ($templates->isNotEmpty())
                <p class="mt-1 text-xs text-muted">Templates: {{ $templates->pluck('name')->join(', ') }}</p>
            @endif
        </div>
        <div class="sm:col-span-2"><button class="btn-gold">Log communication</button></div>
    </form>
</section>
@endcan

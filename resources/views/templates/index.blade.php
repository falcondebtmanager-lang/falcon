@extends('layouts.app')

@section('title', 'Communication templates')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight">Communication templates</h1>
        <p class="text-sm text-muted">Reusable email, SMS and letter templates.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="divide-y divide-line">
                @forelse ($templates as $template)
                    <div class="p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold">{{ $template->name }}</h2>
                            <span class="badge bg-brand-100 text-brand-800">{{ ucfirst($template->channel) }}</span>
                            @unless ($template->is_active)<span class="badge bg-slate-100 text-slate-700">Inactive</span>@endunless
                            <span class="text-xs text-muted">{{ $template->client?->name ?? 'Shared' }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted">{{ $template->subject }}</p>
                        <details class="mt-2">
                            <summary class="cursor-pointer text-xs font-semibold text-brand-700">View / edit</summary>
                            <form method="POST" action="{{ route('templates.update', $template) }}" class="mt-3 grid gap-2">
                                @csrf
                                @method('PATCH')
                                <input name="name" value="{{ $template->name }}" class="input" required maxlength="255">
                                <select name="channel" class="input">@foreach (['email' => 'Email', 'sms' => 'SMS', 'letter' => 'Letter', 'note' => 'Note'] as $value => $label)<option value="{{ $value }}" @selected($template->channel === $value)>{{ $label }}</option>@endforeach</select>
                                <input name="subject" value="{{ $template->subject }}" class="input" placeholder="Subject" maxlength="255">
                                <textarea name="body" rows="3" class="input" required maxlength="5000">{{ $template->body }}</textarea>
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($template->is_active) class="rounded border-line"> Active</label>
                                <div class="flex gap-2"><button class="btn-gold btn-sm">Save</button></div>
                            </form>
                            <form method="POST" action="{{ route('templates.destroy', $template) }}" onsubmit="return confirm('Delete this template?')" class="mt-2">@csrf @method('DELETE')<button class="btn-outline btn-sm text-rose-700">Delete</button></form>
                        </details>
                    </div>
                @empty
                    <p class="p-4 text-sm text-muted">No templates yet.</p>
                @endforelse
            </div>
            <div class="mt-2 px-4 pb-4">{{ $templates->links() }}</div>
        </div>

        <form method="POST" action="{{ route('templates.store') }}" class="card space-y-3 p-4">
            @csrf
            <h2 class="card-title">New template</h2>
            <div><label class="label" for="tpl_name">Name</label><input class="input" id="tpl_name" name="name" required maxlength="255"></div>
            <div><label class="label" for="tpl_channel">Channel</label><select class="input" id="tpl_channel" name="channel"><option value="email">Email</option><option value="sms">SMS</option><option value="letter">Letter</option><option value="note">Note</option></select></div>
            @if ($clients->isNotEmpty())
                <div><label class="label" for="tpl_client">Client</label><select class="input" id="tpl_client" name="client_id"><option value="">Shared</option>@foreach ($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></div>
            @endif
            <div><label class="label" for="tpl_subject">Subject</label><input class="input" id="tpl_subject" name="subject" maxlength="255"></div>
            <div><label class="label" for="tpl_body">Body</label><textarea class="input" id="tpl_body" name="body" rows="4" required maxlength="5000"></textarea></div>
            <button class="btn-gold w-full">Create template</button>
        </form>
    </div>
@endsection

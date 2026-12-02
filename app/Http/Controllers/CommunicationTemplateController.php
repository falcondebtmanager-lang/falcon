<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CommunicationTemplate;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class CommunicationTemplateController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $templates = CommunicationTemplate::query()
            ->with(['client', 'creator'])
            ->when(! $user->isFalcon(), fn ($query) => $query->where(fn ($query) => $query->whereNull('client_id')->orWhere('client_id', $user->client_id)))
            ->when($request->filled('channel'), fn ($query) => $query->where('channel', $request->string('channel')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('templates.index', [
            'templates' => $templates,
            'clients' => $user->isFalcon() ? Client::query()->orderBy('name')->get() : collect(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'in:email,sms,letter,note'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'client_id' => ['nullable', 'uuid', 'exists:clients,id'],
        ]);

        $template = CommunicationTemplate::create($data + ['created_by' => $request->user()->id]);
        $audit->log('communication_template.created', $template, ['channel' => $template->channel]);

        return back()->with('status', 'Template created.');
    }

    public function update(Request $request, CommunicationTemplate $template, AuditLogger $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'in:email,sms,letter,note'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template->update($data + ['is_active' => $request->boolean('is_active')]);
        $audit->log('communication_template.updated', $template, ['fields' => array_keys($data)]);

        return back()->with('status', 'Template updated.');
    }

    public function destroy(CommunicationTemplate $template, AuditLogger $audit)
    {
        $audit->log('communication_template.deleted', $template, ['name' => $template->name]);
        $template->delete();

        return back()->with('status', 'Template deleted.');
    }
}

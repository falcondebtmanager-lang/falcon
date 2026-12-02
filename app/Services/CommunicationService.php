<?php

namespace App\Services;

use App\Models\Communication;
use App\Models\DebtCase;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CommunicationService
{
    public function send(DebtCase $case, User $user, array $data): Communication
    {
        $communication = Communication::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'user_id' => $user->id,
            'channel' => $data['channel'],
            'direction' => 'outbound',
            'contact' => $data['contact'] ?? null,
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'],
            'status' => 'logged',
        ]);

        if ($communication->channel === 'email' && $communication->contact) {
            try {
                Mail::raw($communication->body, fn ($message) => $message
                    ->to($communication->contact)
                    ->subject($communication->subject ?: 'Falcon Debt Managers'));

                $communication->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
            } catch (\Throwable $e) {
                report($e);
                $communication->forceFill(['status' => 'failed'])->save();
            }
        }

        if ($communication->channel === 'sms') {
            $endpoint = config('services.sms.endpoint');

            if ($endpoint && $communication->contact) {
                try {
                    Http::timeout(5)->post($endpoint, [
                        'to' => $communication->contact,
                        'message' => $communication->body,
                    ]);
                    $communication->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
                } catch (\Throwable $e) {
                    Log::warning('SMS delivery failed', ['communication_id' => $communication->id, 'error' => $e->getMessage()]);
                    $communication->forceFill(['status' => 'failed'])->save();
                }
            }
        }

        if ($communication->sent_at) {
            $case->forceFill(['last_contacted_at' => now()])->save();
        }

        $case->events()->create([
            'type' => 'communication',
            'description' => ucfirst($communication->channel).' '.$communication->direction.($communication->subject ? ': '.$communication->subject : ''),
            'is_internal' => false,
            'created_by' => $user->id,
        ]);

        return $communication->refresh();
    }
}

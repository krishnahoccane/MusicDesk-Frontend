<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\Support\SupportDesk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public support-site ticketing. A visitor can raise a ticket; if their email matches a MusicDesk
 * account the ticket is linked to it (so it also shows in their dashboard). Guests track their ticket
 * through a signed link emailed to them.
 */
class TicketController extends Controller
{
    public function __construct(private SupportDesk $desk) {}

    public function create(Request $request): View
    {
        return view('support.tickets.create', [
            'user' => $request->user(),   // present when the session carries over from musicdesk.tech
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(SupportTicket::PRIORITIES))],
            'domain' => ['nullable', 'string', 'max:253'],
            'body' => ['required', 'string', 'max:20000'],
            ...SupportDesk::fileRules(),
        ]);

        $ticket = $this->desk->openFromSupportSite($data, $request->file('files', []));

        return redirect()->to($ticket->isGuest() ? $ticket->guestUrl() : route('dashboard.support', ['t' => $ticket->number]))
            ->with('toast', "Ticket {$ticket->number} created. We've emailed a copy to {$data['email']}.");
    }

    /** A guest viewing their ticket through the signed link. */
    public function guest(Request $request, SupportTicket $ticket): View
    {
        abort_unless($this->validGuest($request, $ticket), 403, 'This support link is not valid or has expired.');

        return view('support.tickets.show', ['ticket' => $ticket->load('publicMessages'), 'token' => $request->query('token')]);
    }

    public function guestReply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless($this->validGuest($request, $ticket), 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:20000'], ...SupportDesk::fileRules()]);
        $this->desk->guestReply($ticket, $data['body'], $request->file('files', []));

        return redirect()->to($ticket->guestUrl())->with('toast', 'Reply sent.');
    }

    private function validGuest(Request $request, SupportTicket $ticket): bool
    {
        return $request->hasValidSignature()
            && $ticket->access_token
            && hash_equals($ticket->access_token, (string) $request->query('token'));
    }
}

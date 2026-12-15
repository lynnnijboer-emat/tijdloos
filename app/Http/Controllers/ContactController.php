<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMessageRequest;
use App\Mail\ContactMessageMail;
use App\Services\SeoMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * The confirmation shown to the visitor after sending the form.
     */
    public const string SuccessMessage = 'Bedankt voor je bericht! Ik neem zo snel mogelijk contact met je op.';

    public function show(): Response
    {
        return Inertia::render('Contact')
            ->withViewData('seo', new SeoMeta(title: 'Contact', canonical: route('contact')));
    }

    public function store(ContactMessageRequest $request): RedirectResponse
    {
        if (! $request->isSpam()) {
            $this->sendMessage($request);
        }

        Inertia::flash('contactSuccess', self::SuccessMessage);

        return back();
    }

    private function sendMessage(ContactMessageRequest $request): void
    {
        $recipient = config('mail.contact.to');

        if (! is_string($recipient) || $recipient === '') {
            Log::warning('Contact form submission not mailed: CONTACT_MAIL_TO is not configured.');

            return;
        }

        Mail::to($recipient)->queue(new ContactMessageMail(
            firstName: $request->string('first_name')->toString(),
            lastName: $request->string('last_name')->toString(),
            email: $request->string('email')->toString(),
            body: $request->string('message')->toString(),
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMessageRequest;
use App\Mail\ContactMessageMail;
use App\Models\ContactSubmission;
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
            $submission = ContactSubmission::create($request->validated());

            $this->sendMessage($submission);
        }

        Inertia::flash('contactSuccess', self::SuccessMessage);

        return back();
    }

    private function sendMessage(ContactSubmission $submission): void
    {
        $recipient = config('mail.contact.to');

        if (! is_string($recipient) || $recipient === '') {
            Log::warning('Contact form submission not mailed: CONTACT_MAIL_TO is not configured.');

            return;
        }

        Mail::to($recipient)->queue(new ContactMessageMail(
            firstName: $submission->first_name,
            lastName: $submission->last_name,
            email: $submission->email,
            body: $submission->message,
        ));
    }
}

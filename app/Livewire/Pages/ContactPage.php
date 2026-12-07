<?php

namespace App\Livewire\Pages;

use App\Constants\AppConstant;
use App\Constants\ContactConstant;
use App\Constants\MailtoConstant;
use App\Enums\ContactTopic;
use App\Exceptions\ContactSubmissionException;
use App\Services\ContactService;
use App\Services\MailtoService;
use App\Types\ContactSubmission;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class ContactPage extends Component
{
    public string $name = '';

    public string $email = '';

    public string $topic = '';

    public string $message = '';

    public string $companyWebsite = '';

    public bool $sent = false;

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->topic = ContactTopic::General->value;
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function submit(ContactService $contactService): void
    {
        $this->sent = false;
        $this->validate($this->rules());

        $topic = ContactTopic::tryFrom($this->topic);

        if ($topic === null) {
            $this->addError('topic', ContactConstant::ERROR_INVALID_TOPIC);

            return;
        }

        $user = auth()->user();
        $ipAddress = request()->ip();
        $ip = is_string($ipAddress) ? $ipAddress : '0.0.0.0';

        try {
            $contactService->submit(new ContactSubmission(
                name: $this->name,
                email: $this->email,
                topic: $topic,
                message: $this->message,
                honeypot: $this->companyWebsite,
                userId: $user?->id,
            ), $ip);
        } catch (ContactSubmissionException $exception) {
            $this->addError('message', $exception->getMessage());

            return;
        }

        $this->message = '';
        $this->companyWebsite = '';
        $this->sent = true;
        $this->flashMessage = ContactConstant::FLASH_SUCCESS;
    }

    public function render(MailtoService $mailtoService): View
    {
        $channels = $this->contactChannels($mailtoService);

        return view('livewire.pages.contact-page', [
            'topicOptions' => ContactConstant::topicLabels(),
            'officeLabel' => ContactConstant::OFFICE_LABEL,
            'officeHours' => ContactConstant::OFFICE_HOURS,
            'responseSla' => ContactConstant::RESPONSE_SLA,
            'pageEyebrow' => ContactConstant::PAGE_EYEBROW,
            'pageTitle' => ContactConstant::PAGE_TITLE,
            'pageIntro' => ContactConstant::PAGE_INTRO,
            'submitLabel' => ContactConstant::SUBMIT_LABEL,
            'submittingLabel' => ContactConstant::SUBMITTING_LABEL,
            'contactEmail' => $channels['email'],
            'gmailUrl' => $channels['gmailUrl'],
            'mailtoUrl' => $channels['mailtoUrl'],
            'gmailLabel' => MailtoConstant::LABEL_OPEN_GMAIL,
            'emailAppLabel' => MailtoConstant::LABEL_EMAIL_APP,
        ]);
    }

    /**
     * @return array{email: string, gmailUrl: string|null, mailtoUrl: string|null}
     */
    private function contactChannels(MailtoService $mailtoService): array
    {
        $inbox = config('mail.from.address');
        $contactEmail = is_string($inbox) ? $inbox : '';
        $subject = AppConstant::APP_NAME.' — '.$this->topicLabel();

        if ($contactEmail === '') {
            return [
                'email' => '',
                'gmailUrl' => null,
                'mailtoUrl' => null,
            ];
        }

        return [
            'email' => $contactEmail,
            'gmailUrl' => $mailtoService->gmailUrl($contactEmail, $subject, ''),
            'mailtoUrl' => $mailtoService->mailtoUrl($contactEmail, $subject, ''),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.ContactConstant::MAX_NAME],
            'email' => ['required', 'email', 'max:'.ContactConstant::MAX_EMAIL],
            'topic' => ['required', 'string'],
            'message' => ['required', 'string', 'max:'.ContactConstant::MAX_MESSAGE],
            'companyWebsite' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function topicLabel(): string
    {
        $labels = ContactConstant::topicLabels();

        return $labels[$this->topic] ?? AppConstant::APP_NAME;
    }
}

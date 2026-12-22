<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;
final class AccountMessage extends Mailable
{
    public function __construct(public string $kind, public string $language, public ?string $link = null, public array $context = []) {}
    public function build(): static
    {
        return $this->subject(trans('identity.mail.'.$this->kind, [], $this->language))->view('mail.account');
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactMessage extends Mailable
{
    use Queueable, SerializesModels;

    public $contactData;

    /**
     * Create a new message instance.
     *
     * @param array $contactData
     */
    public function __construct($contactData)
    {
        $this->contactData = $contactData;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('emails.contact_message')
                    ->subject('Nuevo mensaje de contacto - ' . $this->contactData['subject'])
                    ->replyTo($this->contactData['email'], $this->contactData['first_name'] . ' ' . $this->contactData['last_name'])
                    ->with([
                        'firstName' => $this->contactData['first_name'],
                        'lastName' => $this->contactData['last_name'],
                        'email' => $this->contactData['email'],
                        'subject' => $this->contactData['subject'],
                        'messageContent' => $this->contactData['message'],
                    ]);
    }
}

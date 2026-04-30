<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $orderProducts;
    public $userEmail;

    /**
     * Create a new message instance.
     *
     * @param object $order
     * @param array $orderProducts
     * @param string $userEmail
     */
    public function __construct($order, $orderProducts, $userEmail)
    {
        $this->order = $order;
        $this->orderProducts = $orderProducts;
        $this->userEmail = $userEmail;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Confirmación de tu pedido #' . $this->order->id . ' - Nallely Boutique')
                    ->view('emails.order_confirmation')
                    ->with([
                        'order' => $this->order,
                        'orderProducts' => $this->orderProducts,
                        'userEmail' => $this->userEmail,
                    ]);
    }
}

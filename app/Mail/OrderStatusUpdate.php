<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdate extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $userEmail;
    public $status;
    public $statusInSpanish;
    public $trackingName;
    public $trackingNumber;

    /**
     * Create a new message instance.
     *
     * @param object $order
     * @param string $userEmail
     * @param string $status
     * @param string|null $trackingName
     * @param string|null $trackingNumber
     */
    public function __construct($order, $userEmail, $status, $trackingName = null, $trackingNumber = null)
    {
        $this->order = $order;
        $this->userEmail = $userEmail;
        $this->status = $status;
        $this->statusInSpanish = $this->translateStatus($status);
        $this->trackingName = $trackingName;
        $this->trackingNumber = $trackingNumber;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $subject = $this->getSubjectByStatus($this->status);
        
        return $this->subject($subject)
                    ->view('emails.order_status_update')
                    ->with([
                        'order' => $this->order,
                        'userEmail' => $this->userEmail,
                        'status' => $this->status,
                        'statusInSpanish' => $this->statusInSpanish,
                        'trackingName' => $this->trackingName,
                        'trackingNumber' => $this->trackingNumber,
                    ]);
    }

    /**
     * Translate status from English to Spanish
     *
     * @param string $status
     * @return string
     */
    private function translateStatus($status)
    {
        $translations = [
            'Pendiente' => 'Pendiente',
            'Preparando' => 'Preparando',
            'En tránsito' => 'En tránsito',
            'Entregado' => 'Entregado',
            'Cancelado' => 'Cancelado',
            // English fallbacks
            'Pending' => 'Pendiente',
            'Processing' => 'Preparando',
            'Shipped' => 'En tránsito',
            'Delivered' => 'Entregado',
            'Cancelled' => 'Cancelado',
        ];

        return $translations[$status] ?? $status;
    }

    /**
     * Get email subject based on status
     *
     * @param string $status
     * @return string
     */
    private function getSubjectByStatus($status)
    {
        $statusInSpanish = $this->translateStatus($status);
        
        switch ($statusInSpanish) {
            case 'Preparando':
                return 'Tu pedido #' . $this->order->id . ' está siendo preparado - Nallely Boutique';
            case 'En tránsito':
                return 'Tu pedido #' . $this->order->id . ' ya está en camino - Nallely Boutique';
            case 'Entregado':
                return 'Tu pedido #' . $this->order->id . ' ha sido entregado - Nallely Boutique';
            case 'Cancelado':
                return 'Tu pedido #' . $this->order->id . ' ha sido cancelado - Nallely Boutique';
            default:
                return 'Actualización de tu pedido #' . $this->order->id . ' - Nallely Boutique';
        }
    }
}

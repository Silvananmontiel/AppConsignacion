<?php

namespace App\Mail;

use App\Models\Reporte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportePublicado extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * La instancia del reporte.
     *
     * @var \App\Models\Reporte
     */
    public $reporte;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(Reporte $reporte)
    {
        $this->reporte = $reporte;
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    public function envelope()
    {
        return new Envelope(
            subject: 'Nuevo Reporte de Ventas Publicado: #' . $this->reporte->id,
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    public function content()
    {
        return new Content(
            view: 'emails.reporte-publicado',
        );
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FacturaDevueltaMail extends Mailable
{
    use Queueable, SerializesModels;

    public $proveedorNombre;
    public $reporteId;
    public $fechaDesde;
    public $fechaHasta;
    public $tiendaNombre;
    public $observacion;

    /**
     * Create a new message instance.
     */
    public function __construct($proveedorNombre, $reporteId, $fechaDesde, $fechaHasta, $tiendaNombre, $observacion)
    {
        $this->proveedorNombre = $proveedorNombre;
        $this->reporteId = $reporteId;
        $this->fechaDesde = $fechaDesde;
        $this->fechaHasta = $fechaHasta;
        $this->tiendaNombre = $tiendaNombre;
        $this->observacion = $observacion;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Factura Devuelta - Reporte N°' . $this->reporteId,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.factura-devuelta',
            with: [
                'proveedorNombre' => $this->proveedorNombre,
                'reporteId' => $this->reporteId,
                'fechaDesde' => $this->fechaDesde,
                'fechaHasta' => $this->fechaHasta,
                'tiendaNombre' => $this->tiendaNombre,
                'observacion' => $this->observacion,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

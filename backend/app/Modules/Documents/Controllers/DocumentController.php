<?php

namespace App\Modules\Documents\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Documents\Services\DocumentService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Quotations\Services\QuoteResponseService;
use App\Modules\Quotations\Services\QuoteService;
use App\OpenApi\PdfReply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class DocumentController extends ApiController
{
    #[OA\Get(path: '/me/quotes/{id}/pdf', operationId: 'myQuotePdf', summary: 'Mon devis en PDF', tags: ['Documents'])]
    #[PdfReply]
    public function myQuote(string $id): ResponseInterface
    {
        $quote = QuoteResponseService::create()->details((int) $id, $this->user()->id);

        return $this->pdf(DocumentService::create()->quote($quote, $this->user()->id), "devis-{$quote['quote_number']}");
    }

    #[OA\Get(path: '/me/orders/{id}/pdf', operationId: 'myInvoicePdf', summary: 'La facture de ma commande en PDF', tags: ['Documents'])]
    #[PdfReply]
    public function myInvoice(string $id): ResponseInterface
    {
        $order = OrderService::create()->detailsForCustomer((int) $id, $this->user()->id);

        return $this->pdf(DocumentService::create()->invoice($order, $this->user()->id), "facture-{$order['order_number']}");
    }

    #[OA\Get(path: '/me/payments/{id}/pdf', operationId: 'myReceiptPdf', summary: 'Le reçu de mon paiement confirmé en PDF', tags: ['Documents'])]
    #[PdfReply]
    public function myReceipt(string $id): ResponseInterface
    {
        $payment = PaymentService::create()->detailsForCustomer((int) $id, $this->user()->id);

        return $this->pdf(DocumentService::create()->receipt($payment, $this->user()->id), "recu-{$payment['payment_number']}");
    }

    #[OA\Get(path: '/admin/quotes/{id}/pdf', operationId: 'quotePdf', summary: "Devis envoyé, en PDF, tel que le client l'a", tags: ['Documents'])]
    #[PdfReply]
    public function quote(string $id): ResponseInterface
    {
        $quote = QuoteService::create()->details((int) $id);

        return $this->pdf(DocumentService::create()->quote($quote, $quote['customer_id']), "devis-{$quote['quote_number']}");
    }

    #[OA\Get(path: '/admin/orders/{id}/pdf', operationId: 'invoicePdf', summary: "Facture d'une commande en PDF", tags: ['Documents'])]
    #[PdfReply]
    public function invoice(string $id): ResponseInterface
    {
        $order = OrderService::create()->detailsForStaff((int) $id);

        return $this->pdf(DocumentService::create()->invoice($order, $order['customer_id']), "facture-{$order['order_number']}");
    }

    #[OA\Get(path: '/admin/payments/{id}/pdf', operationId: 'receiptPdf', summary: "Reçu d'un paiement confirmé en PDF", tags: ['Documents'])]
    #[PdfReply]
    public function receipt(string $id): ResponseInterface
    {
        $payment = PaymentService::create()->detailsForStaff((int) $id);

        return $this->pdf(DocumentService::create()->receipt($payment, $payment['customer_id']), "recu-{$payment['payment_number']}");
    }

    private function pdf(string $content, string $name): ResponseInterface
    {
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$name}.pdf\"")
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($content);
    }
}

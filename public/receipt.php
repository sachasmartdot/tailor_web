<?php
declare(strict_types=1);

// Facture PDF d'une commande payée, accessible uniquement à son client.

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Data\OrderRepository;
use App\Support\ReceiptPdf;

$user = requireLogin();

$orderId = trim((string) ($_GET['id'] ?? ''));
$order = $orderId !== '' ? OrderRepository::findById($orderId) : null;

if (
    $order === null
    || !OrderRepository::estPayee($order)
    || ($order['client_uid'] ?? '') !== ($user['uid'] ?? '')
) {
    header('Location: client_orders.php');
    exit;
}

$tailorSnapshot = $firebaseDb
    ->collection('users')
    ->document((string) ($order['tailor_uid'] ?? ''))
    ->snapshot();

$tailor = $tailorSnapshot->exists()
    ? (string) ($tailorSnapshot->data()['pseudo'] ?? 'Tailleur')
    : 'Tailleur';

$invoice = [
    'number' => (string) ($order['id'] ?? $orderId),
    'date' => OrderRepository::date($order),
    'payment_reference' => (string) ($order['paiement_ref'] ?? ''),
    'client' => (string) ($order['client_pseudo'] ?? $user['pseudo'] ?? 'Client'),
    'tailor' => $tailor,
    'items' => is_array($order['items'] ?? null) ? $order['items'] : [],
    'total' => (float) ($order['total'] ?? 0),
];

$pdf = ReceiptPdf::build($invoice);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="facture-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $invoice['number']) . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store, max-age=0');
echo $pdf;

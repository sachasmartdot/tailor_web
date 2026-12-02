<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/aangaraa.php';

use App\Data\OrderRepository;
use App\Data\PaymentRepository;
use App\Support\CartService;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function checkoutStatusResponse(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_SESSION['user'])) {
    checkoutStatusResponse(401, ['ok' => false, 'message' => 'Connectez-vous pour suivre ce paiement.']);
}

$reference = trim((string) ($_GET['transaction_id'] ?? ''));
$payment = $reference !== '' ? PaymentRepository::find($reference) : null;

if ($payment === null || (string) ($payment['client_uid'] ?? '') !== (string) ($_SESSION['user']['uid'] ?? '')) {
    checkoutStatusResponse(404, ['ok' => false, 'message' => 'Transaction introuvable.']);
}

$status = strtoupper((string) ($payment['status'] ?? 'PENDING'));
$message = '';

if ($status === 'PENDING') {
    $payToken = (string) ($payment['pay_token'] ?? '');

    if ($payToken !== '') {
        try {
            $response = appelAangaraa('/aangaraa_check_status', [
                'payToken' => $payToken,
                'app_key' => AANGARAA_KEY,
            ]);

            $gatewayStatus = PaymentRepository::lireStatut(is_array($response) ? $response : null);
            if ($gatewayStatus !== '') {
                $reason = (string) ($response['details']['reason']
                    ?? $response['data']['details']['reason']
                    ?? $response['message']
                    ?? '');
                $updated = PaymentRepository::applyGatewayStatus($reference, $gatewayStatus, '', $reason);
                if ($updated !== null) {
                    $payment = $updated;
                    $status = strtoupper((string) ($payment['status'] ?? $gatewayStatus));
                }
            }
        } catch (\Throwable $error) {
            // A temporary gateway/network issue must not be interpreted as a failed payment.
            $message = 'La vérification est momentanément indisponible. Nous réessaierons automatiquement.';
        }
    } else {
        $message = 'Référence de suivi en attente de réception. Ne relancez pas le paiement.';
    }
}

if ($status === 'SUCCESSFUL') {
    $orderIds = array_values($payment['order_ids'] ?? []);
    $articleCount = 0;

    foreach ($orderIds as $orderId) {
        $order = OrderRepository::findById((string) $orderId);
        $articleCount += is_array($order['items'] ?? null) ? count($order['items']) : 0;
    }

    if (($_SESSION['paiement']['reference'] ?? '') === $reference) {
        CartService::clear();
        $_SESSION['dernieres_commandes'] = $orderIds;
        unset($_SESSION['paiement']);
    }

    checkoutStatusResponse(200, [
        'ok' => true,
        'status' => 'SUCCESSFUL',
        'total' => (int) ($payment['amount'] ?? 0),
        'count' => $articleCount,
        'message' => 'Paiement confirmé. Votre commande est enregistrée.',
        'receipt_urls' => array_map(
            static fn ($orderId) => 'receipt.php?id=' . rawurlencode((string) $orderId),
            $orderIds
        ),
    ]);
}

$terminal = in_array($status, ['FAILED', 'CANCELLED', 'EXPIRED'], true);
if ($terminal && (($_SESSION['paiement']['reference'] ?? '') === $reference)) {
    unset($_SESSION['paiement']);
}

checkoutStatusResponse(200, [
    'ok' => true,
    'status' => $status,
    'terminal' => $terminal,
    'message' => $message !== '' ? $message : (string) ($payment['reason'] ?? ''),
]);

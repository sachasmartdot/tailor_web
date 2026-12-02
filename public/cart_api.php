<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Data\CatalogueRepository;
use App\Support\CartService;
use App\Support\SizeGuide;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function cartApiResponse(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValid()) {
    cartApiResponse(403, ['ok' => false, 'message' => 'Session expirée. Rechargez la page et réessayez.']);
}

$action = (string) ($_POST['action'] ?? '');
if ($action === 'add') {
    $model = CatalogueRepository::findById((string) ($_POST['model_id'] ?? ''));
    if ($model === null) {
        cartApiResponse(404, ['ok' => false, 'message' => 'Cet article n’est plus disponible.']);
    }

    $colours = ['Black', 'White', 'Beige', 'Brown', 'Blue', 'Red', 'Green'];
    $colour = trim((string) ($_POST['couleur'] ?? ''));
    $size = trim((string) ($_POST['taille'] ?? ''));
    $reference = strtoupper(trim((string) ($_POST['size_reference'] ?? '')));
    $sizes = SizeGuide::sizesFor((string) ($model['category'] ?? ''));
    if (!in_array($colour, $colours, true) || !in_array($size, $sizes, true)) {
        cartApiResponse(422, ['ok' => false, 'message' => 'Choisissez une couleur et une taille valides.']);
    }
    $selection = SizeGuide::selection((string) ($model['category'] ?? ''), (string) ($model['garment_type'] ?? ''), $size, $reference);
    if ($selection === null) {
        cartApiResponse(422, ['ok' => false, 'message' => 'Choisissez un système de taille valide.']);
    }
    $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
    $quantity = $quantity === false ? 0 : (int) $quantity;
    if ($quantity < 1 || $quantity > 20) {
        cartApiResponse(422, ['ok' => false, 'message' => 'La quantité doit être comprise entre 1 et 20.']);
    }
    $measurements = trim((string) ($_POST['mesures'] ?? ''));
    if (mb_strlen($measurements) > 1000) {
        cartApiResponse(422, ['ok' => false, 'message' => 'Les mensurations ou consignes ne peuvent pas dépasser 1 000 caractères.']);
    }

    CartService::add($model, $colour, $size, $selection, $measurements, $quantity);
} elseif ($action === 'quantity') {
    $index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    if ($index === false || $quantity === false || !CartService::updateQuantity((int) $index, (int) $quantity)) {
        cartApiResponse(422, ['ok' => false, 'message' => 'Quantité invalide. Choisissez une valeur de 1 à 20.']);
    }
} elseif ($action === 'measurements') {
    $index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);
    if ($index === false || !CartService::updateMeasurements((int) $index, (string) ($_POST['mesures'] ?? ''))) {
        cartApiResponse(422, ['ok' => false, 'message' => 'Consignes invalides ou trop longues.']);
    }
} elseif ($action === 'remove') {
    $index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);
    if ($index === false || !CartService::remove((int) $index)) {
        cartApiResponse(404, ['ok' => false, 'message' => 'Article introuvable dans le panier.']);
    }
} else {
    cartApiResponse(400, ['ok' => false, 'message' => 'Action de panier inconnue.']);
}

cartApiResponse(200, [
    'ok' => true,
    'items' => array_values(CartService::getItems()),
    'count' => CartService::count(),
    'total' => CartService::total(),
]);

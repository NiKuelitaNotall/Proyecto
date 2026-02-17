<?php
header('Content-Type: application/json');

// 1. Cargar Stripe y Errores
require __DIR__ . '/vendor/autoload.php';
\Stripe\Stripe::setApiKey('');

try {
    // 2. Leer JSON del Frontend
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);

    if (!$input) throw new Exception('No se recibió información del carrito.');

    // 3. Guardar en Base de Datos
    $conn = new mysqli("localhost", "root", "", "tienda"); // Ajusta el nombre de tu BD aquí
    if ($conn->connect_error) throw new Exception("Error BD: " . $conn->connect_error);

    $nombre = $conn->real_escape_string($input['nombre']);
$calle  = $conn->real_escape_string($input['calle']);
$ciudad = $conn->real_escape_string($input['ciudad']);
$cp     = $conn->real_escape_string($input['cp']);

// Ajusta esta línea a los nombres EXACTOS de tus columnas en MySQL
$sql = "INSERT INTO direcciones_envio (nombre_receptor, calle_numero, ciudad, codigo_postal) 
        VALUES ('$nombre', '$calle', '$ciudad', '$cp')";

if (!$conn->query($sql)) {
    throw new Exception("Error en la base de datos: " . $conn->error);
}
  // 4. Preparar productos para Stripe
$line_items = [];
foreach ($input['productos'] as $producto) {
    // Intentamos obtener el precio de 'precio' o 'precioTotal'
    $precioOriginal = isset($producto['precio']) ? $producto['precio'] : $producto['precioTotal'];
    
    $line_items[] = [
        'price_data' => [
            'currency' => 'mxn',
            'product_data' => [
                'name' => $producto['nombre'],
            ],
            'unit_amount' => round($precioOriginal * 100), // Redondeamos para evitar decimales infinitos
        ],
        'quantity' => isset($producto['cantidad']) ? $producto['cantidad'] : 1,
    ];
}

    // 5. Crear Sesión de Stripe
    $session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => $line_items,
        'mode' => 'payment',
        'success_url' => 'http://localhost/proyecto5/success.html',
        'cancel_url'  => 'http://localhost/proyecto5/cancel.html',
    ]);

    echo json_encode(['id' => $session->id]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
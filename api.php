<?php
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    $pdo = db();

    if ($action === 'products' && $method === 'GET') {
        // First-run safety: populate a small demo catalog only when there are no active products.
        $count = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
        if ($count === 0) {
            $seed = [
                ['Nike Air кроссовка','Аяқ киім',24990,'👟','Күнделікті киюге ыңғайлы сәнді кроссовка.'],
                ['Classic әйелдер сөмкесі','Сөмкелер',18990,'👜','Минималистік дизайн және сапалы материал.'],
                ['Minimal сағат','Аксессуарлар',15990,'⌚','Кез келген образға жарасатын сағат.'],
                ['Fashion көзілдірік','Аксессуарлар',8990,'🕶️','Стильді образға арналған аксессуар.'],
                ['Basic футболка','Киім',7990,'👕','Жұмсақ матадан жасалған базалық футболка.'],
                ['Oversize худи','Киім',14990,'🧥','Күнделікті стильге арналған жұмсақ худи.'],
                ['Classic блуза','Киім',12990,'👚','Әдемі пішімді классикалық блуза.'],
                ['Minimal жакет','Киім',19990,'🧥','Кеңсе және күнделікті образға арналған жакет.'],
                ['Wide leg шалбар','Киім',15990,'👖','Ыңғайлы кең пішімді шалбар.'],
                ['Midi белдемше','Киім',11990,'👗','Классикалық midi белдемше.'],
                ['Basic шорты','Киім',8990,'🩳','Жеңіл жаздық шорты.'],
                ['Elegant әмиян','Сөмкелер',11990,'👛','Ықшам әрі күнделікті қолдануға ыңғайлы.']
            ];
            $insert = $pdo->prepare('INSERT INTO products (name, category, price, emoji, description, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            foreach ($seed as $row) $insert->execute($row);
        }
        $stmt = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY id DESC');
        out($stmt->fetchAll());
    }

    if ($action === 'claim_admin' && $method === 'POST') {
        $current = login_required();
        $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($adminCount > 0) out(['error' => 'Әкімші аккаунты бұрыннан бар.'], 403);
        $promote = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $promote->execute([$current['id']]);
        $_SESSION['user']['role'] = 'admin';
        out(['success' => true, 'message' => 'Әкімші рөлі қосылды.']);
    }

    if ($action === 'me' && $method === 'GET') {
        out(['user' => user()]);
    }

    if ($action === 'register' && $method === 'POST') {
        $name = strv($body['name'] ?? '', 100);
        $email = strtolower(strv($body['email'] ?? '', 190));
        $password = $body['password'] ?? '';
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) < 8) {
            out(['error' => 'Атыңызды, дұрыс email және кемінде 8 таңбалы пароль енгізіңіз.'], 422);
        }
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) out(['error' => 'Бұл email бұрын тіркелген.'], 409);

        $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $role = $adminCount === 0 ? 'admin' : 'user';
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => $role];
        out(['success' => true, 'user' => user()], 201);
    }

    if ($action === 'login' && $method === 'POST') {
        $email = strtolower(strv($body['email'] ?? '', 190));
        $password = $body['password'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $record = $stmt->fetch();
        if (!$record || !is_string($password) || !password_verify($password, $record['password_hash'])) {
            out(['error' => 'Email немесе пароль қате.'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$record['id'], 'name' => $record['name'], 'email' => $record['email'], 'role' => $record['role']];
        out(['success' => true, 'user' => user()]);
    }

    if ($action === 'logout' && $method === 'POST') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        out(['success' => true, 'message' => 'Аккаунттан шықтыңыз.']);
    }

    if ($action === 'checkout' && $method === 'POST') {
        $current = login_required();
        $items = $body['items'] ?? [];
        $customer = strv($body['customerName'] ?? '', 120);
        $phone = strv($body['phone'] ?? '', 40);
        $address = strv($body['address'] ?? '', 500);
        $payment = $body['paymentMethod'] ?? '';
        $delivery = $body['deliveryMethod'] ?? '';
        $allowedDelivery = ['Курьер', 'Өзі алып кету', 'Экспресс', 'Әуе арқылы', 'Пошта', 'Постамат'];
        if (!is_array($items) || count($items) < 1 || count($items) > 30 || mb_strlen($customer) < 2 || mb_strlen($phone) < 5 || mb_strlen($address) < 3 || !in_array($payment, ['Kaspi', 'Карта'], true) || !in_array($delivery, $allowedDelivery, true)) {
            out(['error' => 'Тапсырыс мәліметтерін дұрыс толтырыңыз.'], 422);
        }

        $pdo->beginTransaction();
        $sum = 0.0;
        $validItems = [];
        $productQuery = $pdo->prepare('SELECT id, name, price FROM products WHERE id = ? AND is_active = 1');
        foreach ($items as $item) {
            $id = (int)($item['id'] ?? 0);
            $quantity = (int)($item['quantity'] ?? 0);
            if ($id < 1 || $quantity < 1 || $quantity > 20) {
                $pdo->rollBack();
                out(['error' => 'Тауар саны дұрыс емес.'], 422);
            }
            $productQuery->execute([$id]);
            $product = $productQuery->fetch();
            if (!$product) {
                $pdo->rollBack();
                out(['error' => 'Тауар табылмады.'], 404);
            }
            $sum += (float)$product['price'] * $quantity;
            $validItems[] = [$product, $quantity];
        }
        $promo = strtoupper(strv($body['promoCode'] ?? '', 30));
        $discount = $promo === 'MINI10' ? round($sum * 0.10, 2) : 0.0;
        $total = $sum - $discount;
        $orderStmt = $pdo->prepare('INSERT INTO orders (user_id, customer_name, phone, address, payment_method, delivery_method, total, discount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $orderStmt->execute([$current['id'], $customer, $phone, $address, $payment, $delivery, $total, $discount, 'paid_demo']);
        $orderId = (int)$pdo->lastInsertId();
        $lineStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)');
        foreach ($validItems as [$product, $quantity]) {
            $lineStmt->execute([$orderId, $product['id'], $product['name'], $product['price'], $quantity]);
        }
        $pdo->commit();
        out(['success' => true, 'orderId' => $orderId, 'total' => $total, 'discount' => $discount], 201);
    }

    if ($action === 'orders' && $method === 'GET') {
        $current = login_required();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
        $stmt->execute([$current['id']]);
        $orders = $stmt->fetchAll();
        $lines = $pdo->prepare('SELECT product_name AS name, price, quantity FROM order_items WHERE order_id = ?');
        foreach ($orders as &$order) {
            $lines->execute([$order['id']]);
            $order['items'] = $lines->fetchAll();
        }
        unset($order);
        out($orders);
    }

    if ($action === 'admin_save' && $method === 'POST') {
        admin_required();
        $id = (int)($body['id'] ?? 0);
        $name = strv($body['name'] ?? '', 150);
        $category = strv($body['category'] ?? '', 80);
        $price = (float)($body['price'] ?? 0);
        $emoji = strv($body['emoji'] ?? '🛍️', 20);
        $description = strv($body['description'] ?? '', 500);
        if (mb_strlen($name) < 2 || $category === '' || $price <= 0) out(['error' => 'Атау, категория және дұрыс баға енгізіңіз.'], 422);
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE products SET name = ?, category = ?, price = ?, emoji = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $category, $price, $emoji, $description, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (name, category, price, emoji, description) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $category, $price, $emoji, $description]);
        }
        out(['success' => true, 'message' => 'Тауар сақталды.']);
    }

    if ($action === 'admin_delete' && $method === 'POST') {
        admin_required();
        $id = (int)($body['id'] ?? 0);
        if ($id < 1) out(['error' => 'Тауар ID дұрыс емес.'], 422);
        $stmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $stmt->execute([$id]);
        out(['success' => true, 'message' => 'Тауар өшірілді.']);
    }

    out(['error' => 'Сұраныс табылмады.'], 404);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log((string)$error);
    // Local development diagnostics. Remove detailed message before public hosting.
    out(['error' => 'Қате: ' . $error->getMessage()], 500);
}

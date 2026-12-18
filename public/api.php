<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
security_headers();

try {
    Auth::start();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $route = $_GET['r'] ?? '';
    if (!is_string($route)) {
        throw new HttpError('Rota inválida.', 400);
    }
    $input = [];
    if ($method === 'POST') {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 262144) {
            throw new HttpError('O pedido é muito grande.', 413);
        }
        if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
            throw new HttpError('Envie os dados no formato JSON.', 415);
        }
        $input = json_decode(file_get_contents('php://input'), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($input)) {
            throw new HttpError('Dados inválidos.', 400);
        }
        Auth::verifyCsrf();
    } elseif ($method !== 'GET') {
        throw new HttpError('Método não permitido.', 405);
    }

    if ($method === 'GET' && $route === 'session') {
        json_response(['ok' => true, 'data' => ['user' => Auth::user(), 'csrf' => Auth::csrf()]]);
    }
    if ($method === 'POST' && $route === 'login') {
        $r = Auth::login(Domain::text($input, 'email', 190, true), Domain::text($input, 'password', 72, true));
        if (isset($r['error'])) {
            json_response(['ok' => false, 'message' => $r['error']], $r['status']);
        }
        json_response(['ok' => true, 'data' => ['user' => Auth::user(), 'csrf' => Auth::csrf()]]);
    }
    if ($method === 'POST' && $route === 'logout') {
        Auth::logout();
        json_response(['ok' => true, 'data' => ['csrf' => Auth::csrf()]]);
    }
    $user = Auth::requireUser(['admin', 'recepcao', 'limpeza'], in_array($route, ['password', 'bootstrap'], true));
    $actor = (int) $user['id'];
    $role = $user['role'];
    $frontDesk = function () use ($role): void {
        if (!in_array($role, ['admin', 'recepcao'], true)) {
            throw new HttpError('Esta ação é exclusiva da recepção ou administração.', 403);
        }
    };
    $admin = function () use ($role): void {
        if ($role !== 'admin') {
            throw new HttpError('Esta ação é exclusiva da administração.', 403);
        }
    };
    $param = function (string $key, string $default = ''): string {
        return Domain::text($_GET, $key, 200) ?: $default;
    };
    $id = function (): int {
        return Domain::integer($_GET['id'] ?? 0, 1, PHP_INT_MAX, 'identificador');
    };
    $from = $param('from', date('Y-m-01'));
    $to = $param('to', (new DateTimeImmutable(date('Y-m-01')))->modify('+1 month')->format('Y-m-d'));
    $data = null;
    if ($method === 'GET') {
        switch ($route) {
            case 'bootstrap':
                $data = ['user' => $user, 'csrf' => Auth::csrf(), 'settings' => Domain::settings(), 'today' => date('Y-m-d'), 'app_url' => app_url(), 'public_booking' => PublicBooking::panel($actor)];
                break;
            case 'public.requests': $admin(); $data = PublicBooking::requests($actor); break;
            case 'public.count': $admin(); $data = PublicBooking::panel($actor); break;
            case 'dashboard': $frontDesk(); $data = Domain::dashboard(); break;
            case 'units': $data = Domain::units(); break;
            case 'rooms': $admin(); $data = Domain::rooms(); break;
            case 'guests': $frontDesk(); $data = Domain::guests($param('q'), Domain::integer($_GET['page'] ?? 1, 1, 100000, 'página')); break;
            case 'guest':
                $frontDesk();
                $data = Database::one('SELECT * FROM b163_guests WHERE id=?', [$id()]);
                if (!$data) { throw new HttpError('Hóspede não encontrado.', 404); }
                break;
            case 'reservations': $frontDesk(); $data = Domain::reservations($from, $to, $param('q'), $param('status')); break;
            case 'reservation': $frontDesk(); $data = Domain::reservation($id()); break;
            case 'availability': $frontDesk(); $data = Domain::availability($param('checkin'), $param('checkout'), Domain::integer($_GET['exclude'] ?? 0, 0, PHP_INT_MAX, 'reserva')); break;
            case 'calendar': $frontDesk(); $data = Domain::calendar($param('start', date('Y-m-d')), Domain::integer($_GET['days'] ?? 14, 7, 31, 'dias')); break;
            case 'blocks': $frontDesk(); $data = Domain::blocks(); break;
            case 'finance': $frontDesk(); $data = Domain::finance($from, $to); break;
            case 'reports': $admin(); $data = Domain::reports($from, $to); break;
            case 'users': $admin(); $data = Domain::users(); break;
            case 'audit':
                $admin();
                $data = Database::all('SELECT a.id,a.action,a.entity,a.entity_id,a.detail,a.created_at,u.name AS actor_name FROM b163_audit a LEFT JOIN b163_users u ON u.id=a.actor_id ORDER BY a.id DESC LIMIT 100');
                break;
            default: throw new HttpError('Recurso não encontrado.', 404);
        }
    } else {
        switch ($route) {
            case 'guest.save': $frontDesk(); $data = Domain::saveGuest($input, $actor); break;
            case 'reservation.save': $frontDesk(); $data = Domain::saveReservation($input, $actor); break;
            case 'reservation.status': $frontDesk(); $data = Domain::transition($input, $actor); break;
            case 'charge.add': $frontDesk(); $data = Domain::addCharge($input, $actor); break;
            case 'payment.add': $frontDesk(); $data = Domain::addPayment($input, $actor); break;
            case 'expense.add': $admin(); $data = Domain::addExpense($input, $actor); break;
            case 'unit.cleaning': $data = Domain::cleanUnit($input, $actor); break;
            case 'unit.save': $admin(); $data = Domain::updateUnit($input, $actor); break;
            case 'room.update': $admin(); $data = Domain::updateRoom($input, $actor); break;
            case 'room.rename': $admin(); $data = Domain::renameRoom($input, $actor); break;
            case 'room.addBeds': $admin(); $data = Domain::addBeds($input, $actor); break;
            case 'room.create': $admin(); $data = Domain::createRoom($input, $actor); break;
            case 'block.create': $frontDesk(); $data = Domain::createBlock($input, $actor); break;
            case 'block.cancel': $frontDesk(); $data = Domain::cancelBlock($input, $actor); break;
            case 'settings.save': $admin(); $data = Domain::saveSettings($input, $actor); break;
            case 'user.save': $admin(); $data = Domain::saveUser($input, $actor); break;
            case 'password': $data = Domain::changePassword($input, $user); break;
            default: throw new HttpError('Recurso não encontrado.', 404);
        }
    }
    json_response(['ok' => true, 'data' => $data]);
} catch (HttpError $e) {
    json_response(['ok' => false, 'message' => $e->getMessage()], $e->status);
} catch (JsonException $e) {
    json_response(['ok' => false, 'message' => 'Os dados enviados não são válidos.'], 400);
} catch (Throwable $e) {
    $ref = log_error($e);
    json_response(['ok' => false, 'message' => 'Não foi possível concluir. Referência: ' . $ref . '.'], 500);
}

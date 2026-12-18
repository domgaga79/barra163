<?php
declare(strict_types=1);

final class HttpError extends RuntimeException
{
    public $status;
    public function __construct(string $message, int $status = 422)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

final class Domain
{
    private const ACTIVE = "('pending','confirmed','in_house')";

    public static function text(array $data, string $key, int $max, bool $required = false): string
    {
        $v = $data[$key] ?? '';
        if (!is_scalar($v)) {
            throw new HttpError('Campo inválido: ' . $key);
        }
        $v = trim((string) $v);
        if (($required && $v === '') || mb_strlen($v) > $max) {
            throw new HttpError('Preencha corretamente o campo ' . $key . ' (até ' . $max . ' caracteres).');
        }
        return $v;
    }

    public static function integer($v, int $min, int $max, string $label): int
    {
        if ((!is_string($v) && !is_int($v)) || !preg_match('/^\d+$/', (string) $v)) {
            throw new HttpError('Valor inválido para ' . $label . '.');
        }
        $n = (int) $v;
        if ($n < $min || $n > $max) {
            throw new HttpError('Valor fora do limite para ' . $label . '.');
        }
        return $n;
    }

    public static function money($v, bool $allowZero = true): int
    {
        // Monetary API input is an integer number of centavos, never a float.
        return self::integer($v, $allowZero ? 0 : 1, 1000000000, 'valor em centavos');
    }

    public static function date(string $value): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$d || $d->format('Y-m-d') !== $value || $value < '2000-01-01' || $value > '2100-12-31') {
            throw new HttpError('Informe uma data válida.');
        }
        return $value;
    }

    public static function range(string $start, string $end, int $max = 366): int
    {
        self::date($start);
        self::date($end);
        $n = (int) (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->format('%r%a');
        if ($n < 1 || $n > $max) {
            throw new HttpError('A saída deve ocorrer após a entrada, em um período de até ' . $max . ' dias.');
        }
        return $n;
    }

    private static function choice($value, array $allowed, string $label): string
    {
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new HttpError('Selecione uma opção válida para ' . $label . '.');
        }
        return $value;
    }

    public static function audit(int $actor, string $action, string $entity, int $id, array $detail): void
    {
        Database::execute('INSERT INTO b163_audit (actor_id,action,entity,entity_id,detail) VALUES (?,?,?,?,?)', [$actor ?: null, $action, $entity, $id, json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }

    public static function settings(): array
    {
        $r = [];
        foreach (Database::all('SELECT setting_key,setting_value FROM b163_settings') as $row) {
            $r[$row['setting_key']] = $row['setting_value'];
        }
        return $r;
    }

    public static function saveSettings(array $d, int $actor): array
    {
        $values = [
            'hostel_name' => self::text($d, 'hostel_name', 120, true),
            'address' => self::text($d, 'address', 255),
            'phone' => self::text($d, 'phone', 30),
            'checkin_time' => self::text($d, 'checkin_time', 5, true),
            'checkout_time' => self::text($d, 'checkout_time', 5, true),
        ];
        foreach (['checkin_time', 'checkout_time'] as $k) {
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $values[$k])) {
                throw new HttpError('Informe um horário válido.');
            }
        }
        return Database::transaction(function () use ($values, $actor) {
            foreach ($values as $k => $v) {
                Database::execute('UPDATE b163_settings SET setting_value=? WHERE setting_key=?', [$v, $k]);
            }
            self::audit($actor, 'settings.updated', 'settings', 0, array_keys($values));
            return self::settings();
        });
    }

    public static function guests(string $q = '', int $page = 1): array
    {
        $q = mb_substr($q, 0, 100);
        $params = [];
        $where = '';
        if ($q !== '') {
            $where = ' WHERE name LIKE ? OR document LIKE ? OR email LIKE ? OR phone LIKE ?';
            $params = array_fill(0, 4, '%' . $q . '%');
        }
        $total = (int) Database::one('SELECT COUNT(*) AS n FROM b163_guests' . $where, $params)['n'];
        $offset = (max(1, min(100000, $page)) - 1) * 50;
        return ['items' => Database::all('SELECT * FROM b163_guests' . $where . ' ORDER BY name,id LIMIT 50 OFFSET ' . $offset, $params), 'total' => $total, 'page' => $page];
    }

    public static function saveGuest(array $d, int $actor): array
    {
        $id = isset($d['id']) ? self::integer($d['id'], 1, PHP_INT_MAX, 'hóspede') : 0;
        $name = self::text($d, 'name', 150, true);
        $document = self::text($d, 'document', 60);
        $type = self::choice($d['document_type'] ?? 'cpf', ['cpf', 'rg', 'passaporte', 'outro'], 'documento');
        $email = self::text($d, 'email', 190);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpError('Informe um e-mail válido.');
        }
        $birth = self::text($d, 'birthdate', 10);
        if ($birth !== '') {
            // Birthdates can predate the reservation calendar lower bound.
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birth);
            if (!$date || $date->format('Y-m-d') !== $birth || $birth > date('Y-m-d') || $birth < '1900-01-01') {
                throw new HttpError('Informe uma data de nascimento válida.');
            }
        }
        $values = [$name, $type, $document, $birth ?: null,
            self::choice($d['gender'] ?? 'nao_informado', ['feminino', 'masculino', 'outro', 'nao_informado'], 'gênero'),
            self::text($d, 'nationality', 80) ?: 'Brasil', $email, self::text($d, 'phone', 30), self::text($d, 'address', 255), self::text($d, 'notes', 2000)];
        return Database::transaction(function () use ($values, $id, $actor) {
            if ($id) {
                if (!Database::one('SELECT id FROM b163_guests WHERE id=? FOR UPDATE', [$id])) {
                    throw new HttpError('Hóspede não encontrado.', 404);
                }
                Database::execute('UPDATE b163_guests SET name=?,document_type=?,document=?,birthdate=?,gender=?,nationality=?,email=?,phone=?,address=?,notes=?,updated_at=UTC_TIMESTAMP() WHERE id=?', array_merge($values, [$id]));
            } else {
                Database::execute('INSERT INTO b163_guests (name,document_type,document,birthdate,gender,nationality,email,phone,address,notes) VALUES (?,?,?,?,?,?,?,?,?,?)', $values);
                $id = (int) Database::connection()->lastInsertId();
            }
            self::audit($actor, 'guest.saved', 'guest', $id, []);
            return Database::one('SELECT * FROM b163_guests WHERE id=?', [$id]);
        });
    }

    public static function units(): array
    {
        $today = date('Y-m-d');
        return Database::all("SELECT u.*,r.name AS room_name,r.type AS room_type,r.floor,r.active AS room_active,
            EXISTS(SELECT 1 FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id
                WHERE ru.unit_id=u.id AND b.status='in_house') AS occupied_now,
            EXISTS(SELECT 1 FROM b163_blocks bl WHERE bl.unit_id=u.id AND bl.cancelled=0 AND bl.start_date<=? AND bl.end_date>?) AS blocked_today
            FROM b163_units u JOIN b163_rooms r ON r.id=u.room_id ORDER BY r.id,u.id", [$today, $today]);
    }

    public static function rooms(): array
    {
        return Database::all('SELECT r.*,COUNT(u.id) AS unit_count,COALESCE(SUM(u.capacity),0) AS capacity FROM b163_rooms r LEFT JOIN b163_units u ON u.room_id=r.id GROUP BY r.id ORDER BY r.id');
    }

    public static function createRoom(array $d, int $actor): array
    {
        $name = self::text($d, 'name', 100, true);
        $type = self::choice($d['type'] ?? '', ['dorm_mixed', 'dorm_female', 'dorm_male', 'private'], 'tipo de quarto');
        $qty = $type === 'private' ? 1 : self::integer($d['quantity'] ?? 1, 1, 40, 'quantidade de camas');
        $capacity = $type === 'private' ? self::integer($d['capacity'] ?? 2, 1, 20, 'capacidade') : 1;
        $rate = self::money($d['rate_cents'] ?? 0);
        $floor = self::text($d, 'floor', 60);
        $notes = self::text($d, 'notes', 255);
        return Database::transaction(function () use ($name, $type, $qty, $capacity, $rate, $floor, $notes, $actor) {
            if (Database::one('SELECT id FROM b163_rooms WHERE name=?', [$name])) {
                throw new HttpError('Já existe um quarto com este nome.', 409);
            }
            Database::execute('INSERT INTO b163_rooms (name,type,floor,notes) VALUES (?,?,?,?)', [$name, $type, $floor, $notes]);
            $id = (int) Database::connection()->lastInsertId();
            for ($i = 1; $i <= $qty; $i++) {
                Database::execute('INSERT INTO b163_units (room_id,code,capacity,rate_cents) VALUES (?,?,?,?)', [$id, $type === 'private' ? 'Quarto inteiro' : 'Cama ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), $capacity, $rate]);
            }
            self::audit($actor, 'room.created', 'room', $id, ['units' => $qty]);
            return Database::one('SELECT * FROM b163_rooms WHERE id=?', [$id]);
        });
    }

    public static function updateRoom(array $d, int $actor): array
    {
        $id=self::integer($d['id'] ?? 0,1,PHP_INT_MAX,'quarto');
        $name=self::text($d,'name',100,true);
        $type=self::choice($d['type'] ?? '',['dorm_mixed','dorm_female','dorm_male','private'],'tipo de acomodação');
        $floor=self::text($d,'floor',60);
        $notes=self::text($d,'notes',255);
        try {
            return Database::transaction(function () use ($id,$name,$type,$floor,$notes,$actor): array {
                $room=Database::one('SELECT * FROM b163_rooms WHERE id=? FOR UPDATE',[$id]);
                if (!$room) { throw new HttpError('Quarto não encontrado.',404); }
                if (Database::one('SELECT id FROM b163_rooms WHERE name=? AND id<>?',[$name,$id])) { throw new HttpError('Já existe um quarto com este nome.',409); }
                if (($room['type']==='private') !== ($type==='private')) {
                    $units=Database::all('SELECT id,capacity FROM b163_units WHERE room_id=? ORDER BY id FOR UPDATE',[$id]);
                    if (count($units)!==1 || (int)$units[0]['capacity']!==1) { throw new HttpError('Para mudar entre dormitório e quarto privativo, é preciso ter uma única unidade com capacidade 1. Um quarto com várias camas exige reorganizar o cadastro; nenhuma cama foi alterada.',409); }
                    $open=Database::one("SELECT b.id FROM b163_reservations b JOIN b163_reservation_units ru ON ru.reservation_id=b.id WHERE ru.unit_id=? AND b.status IN ('pending','confirmed','in_house') AND b.checkout>=? LIMIT 1",[$units[0]['id'],date('Y-m-d')]);
                    if ($open) { throw new HttpError('Este quarto tem reserva aberta. Encerre ou transfira a reserva antes de mudar entre dormitório e quarto privativo.',409); }
                }
                $before=array_intersect_key($room,array_flip(['name','type','floor','notes']));
                $after=['name'=>$name,'type'=>$type,'floor'=>$floor,'notes'=>$notes];
                if ($before!==$after) {
                    Database::execute('UPDATE b163_rooms SET name=?,type=?,floor=?,notes=? WHERE id=?',[$name,$type,$floor,$notes,$id]);
                    self::audit($actor,'room.updated','room',$id,['before'=>$before,'after'=>$after]);
                }
                return Database::one('SELECT * FROM b163_rooms WHERE id=?',[$id]);
            });
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0)===1062) { throw new HttpError('Já existe um quarto com este nome.',409); }
            throw $e;
        }
    }

    public static function renameRoom(array $d, int $actor): array
    {
        $id=self::integer($d['id'] ?? 0,1,PHP_INT_MAX,'quarto');
        $name=self::text($d,'name',100,true);
        try {
            return Database::transaction(function () use ($id,$name,$actor): array {
                $room=Database::one('SELECT * FROM b163_rooms WHERE id=? FOR UPDATE',[$id]);
                if (!$room) { throw new HttpError('Quarto não encontrado.',404); }
                if ($room['name']===$name) { return $room; }
                if (Database::one('SELECT id FROM b163_rooms WHERE name=? AND id<>?',[$name,$id])) { throw new HttpError('Já existe um quarto com este nome.',409); }
                Database::execute('UPDATE b163_rooms SET name=? WHERE id=?',[$name,$id]);
                self::audit($actor,'room.renamed','room',$id,['before'=>$room['name'],'after'=>$name]);
                return Database::one('SELECT * FROM b163_rooms WHERE id=?',[$id]);
            });
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0)===1062) { throw new HttpError('Já existe um quarto com este nome.',409); }
            throw $e;
        }
    }

    public static function addBeds(array $d, int $actor): array
    {
        $roomId = self::integer($d['room_id'] ?? 0, 1, PHP_INT_MAX, 'quarto');
        $quantity = self::integer($d['quantity'] ?? 0, 1, 40, 'quantidade de camas a adicionar');
        $rate = self::money($d['rate_cents'] ?? null);
        return Database::transaction(function () use ($roomId, $quantity, $rate, $actor): array {
            $room = Database::one('SELECT * FROM b163_rooms WHERE id=? FOR UPDATE', [$roomId]);
            if (!$room || !(int)$room['active']) { throw new HttpError('Escolha um dormitório ativo.'); }
            if (!in_array($room['type'], ['dorm_mixed','dorm_female','dorm_male'], true)) { throw new HttpError('Camas individuais só podem ser adicionadas a dormitórios.'); }
            $existing = Database::all('SELECT code FROM b163_units WHERE room_id=? ORDER BY id FOR UPDATE', [$roomId]);
            $codes = array_column($existing, 'code'); $last = 0;
            foreach ($codes as $code) { if (preg_match('/^Cama\s+(\d+)$/iD', $code, $m)) { $last = max($last, (int)$m[1]); } }
            $ids = [];
            for ($i=0; $i<$quantity; $i++) {
                do { $last++; $code='Cama '.str_pad((string)$last,2,'0',STR_PAD_LEFT); } while (in_array($code,$codes,true));
                Database::execute('INSERT INTO b163_units (room_id,code,capacity,rate_cents) VALUES (?,?,1,?)', [$roomId,$code,$rate]);
                $ids[] = (int)Database::connection()->lastInsertId(); $codes[]=$code;
            }
            self::audit($actor,'room.beds_added','room',$roomId,['unit_ids'=>$ids,'quantity'=>$quantity,'rate_cents'=>$rate]);
            return ['room_id'=>$roomId,'added'=>$quantity,'unit_ids'=>$ids];
        });
    }

    private static function lockUnits(array $ids, bool $requireActive = true): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);
        if (!$ids) {
            throw new HttpError('Selecione pelo menos uma acomodação.');
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        // All inventory mutations acquire unit locks in ascending order.
        $units = Database::all('SELECT * FROM b163_units WHERE id IN (' . $marks . ') ORDER BY id FOR UPDATE', $ids);
        if (count($units) !== count($ids)) {
            throw new HttpError('Acomodação não encontrada.', 404);
        }
        foreach ($units as &$u) {
            $r = Database::one('SELECT name,type,active FROM b163_rooms WHERE id=?', [$u['room_id']]);
            $u['room_name'] = $r['name'];
            $u['room_type'] = $r['type'];
            if ($requireActive && (!(int) $u['active'] || !(int) $r['active'])) {
                throw new HttpError('Uma das acomodações está desativada.', 409);
            }
        }
        unset($u);
        return $units;
    }

    private static function assertAvailable(int $unit, string $start, string $end, int $exclude = 0): void
    {
        $conflict = Database::one('SELECT b.code FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id
            WHERE ru.unit_id=? AND b.id<>? AND b.status IN ' . self::ACTIVE . '
            AND ((b.checkin<? AND b.checkout>?) OR (b.status=\'in_house\' AND b.checkout<=? AND b.checkin<?)) LIMIT 1', [$unit, $exclude, $end, $start, date('Y-m-d'), $end]);
        if ($conflict) {
            throw new HttpError('Esta acomodação já está reservada no período (' . $conflict['code'] . '). Escolha outra cama ou outras datas.', 409);
        }
        $block = Database::one('SELECT reason FROM b163_blocks WHERE unit_id=? AND cancelled=0 AND start_date<? AND end_date>? LIMIT 1', [$unit, $end, $start]);
        if ($block) {
            throw new HttpError('Esta acomodação está bloqueada no período: ' . $block['reason'] . '.', 409);
        }
    }

    public static function availability(string $start, string $end, int $exclude = 0): array
    {
        self::range($start, $end);
        $items = self::units();
        foreach ($items as &$u) {
            $u['available'] = (bool) ((int) $u['active'] && (int) $u['room_active']);
            $u['unavailable_reason'] = $u['available'] ? '' : 'Desativada';
            if ($u['available']) {
                try {
                    self::assertAvailable((int) $u['id'], $start, $end, $exclude);
                } catch (HttpError $e) {
                    $u['available'] = false;
                    $u['unavailable_reason'] = $e->getMessage();
                }
            }
        }
        unset($u);
        return $items;
    }

    private static function reservationSql(): string
    {
        return "SELECT b.*,g.name AS guest_name,g.phone AS guest_phone,g.email AS guest_email,
            COALESCE((SELECT SUM(ru.nightly_cents*ru.nights) FROM b163_reservation_units ru WHERE ru.reservation_id=b.id),0) AS lodging_cents,
            COALESCE((SELECT SUM(c.amount_cents) FROM b163_charges c WHERE c.reservation_id=b.id),0) AS extras_cents,
            COALESCE((SELECT SUM(IF(p.kind='receive',p.amount_cents,-p.amount_cents)) FROM b163_payments p WHERE p.reservation_id=b.id),0) AS paid_cents,
            (SELECT GROUP_CONCAT(CONCAT(r.name,' · ',u.code) ORDER BY ru.unit_id SEPARATOR ', ') FROM b163_reservation_units ru
                JOIN b163_units u ON u.id=ru.unit_id JOIN b163_rooms r ON r.id=u.room_id WHERE ru.reservation_id=b.id) AS unit_names
            FROM b163_reservations b JOIN b163_guests g ON g.id=b.guest_id";
    }

    private static function withTotals(array $r): array
    {
        $r['total_cents'] = (int) $r['lodging_cents'] + (int) $r['extras_cents'] - (int) $r['discount_cents'];
        $r['balance_cents'] = $r['total_cents'] - (int) $r['paid_cents'];
        return $r;
    }

    public static function reservation(int $id): array
    {
        $r = Database::one(self::reservationSql() . ' WHERE b.id=?', [$id]);
        if (!$r) {
            throw new HttpError('Reserva não encontrada.', 404);
        }
        $r = self::withTotals($r);
        $r['units'] = Database::all('SELECT ru.*,u.code,u.capacity,r.name AS room_name,r.type AS room_type FROM b163_reservation_units ru JOIN b163_units u ON u.id=ru.unit_id JOIN b163_rooms r ON r.id=u.room_id WHERE ru.reservation_id=? ORDER BY ru.unit_id', [$id]);
        $r['guests'] = Database::all('SELECT g.* FROM b163_guests g JOIN b163_reservation_guests rg ON rg.guest_id=g.id WHERE rg.reservation_id=? ORDER BY g.id', [$id]);
        $r['charges'] = Database::all('SELECT * FROM b163_charges WHERE reservation_id=? ORDER BY id', [$id]);
        $r['payments'] = Database::all('SELECT p.*,u.name AS operator FROM b163_payments p JOIN b163_users u ON u.id=p.created_by WHERE reservation_id=? ORDER BY p.id', [$id]);
        $r['public_owner_id'] = 0;
        if (PublicBooking::installed()) {
            $request = Database::one('SELECT owner_id FROM b163_public_requests WHERE reservation_id=?', [$id]);
            $r['public_owner_id'] = (int) ($request['owner_id'] ?? 0);
        }
        return $r;
    }

    public static function reservations(string $from, string $to, string $q = '', string $status = ''): array
    {
        self::range($from, $to, 732);
        $where = ' WHERE b.checkin<? AND b.checkout>?';
        $params = [$to, $from];
        if ($q !== '') {
            $where .= ' AND (b.code LIKE ? OR g.name LIKE ?)';
            $params[] = '%' . mb_substr($q, 0, 100) . '%';
            $params[] = '%' . mb_substr($q, 0, 100) . '%';
        }
        if ($status !== '') {
            $status = self::choice($status, ['pending', 'confirmed', 'in_house', 'checked_out', 'cancelled', 'no_show'], 'status');
            $where .= ' AND b.status=?';
            $params[] = $status;
        }
        return array_map([self::class, 'withTotals'], Database::all(self::reservationSql() . $where . ' ORDER BY b.checkin,b.id LIMIT 1001', $params));
    }

    public static function saveReservation(array $d, int $actor, bool $publicRequest = false): array
    {
        $id = isset($d['id']) ? self::integer($d['id'], 1, PHP_INT_MAX, 'reserva') : 0;
        $start = self::date(self::text($d, 'checkin', 10, true));
        $end = self::date(self::text($d, 'checkout', 10, true));
        $nights = self::range($start, $end);
        $guest = self::integer($d['guest_id'] ?? 0, 1, PHP_INT_MAX, 'hóspede responsável');
        $pax = self::integer($d['pax'] ?? 1, 1, 100, 'número de hóspedes');
        $source = self::choice($d['source'] ?? 'direto', ['direto', 'site', 'whatsapp', 'booking', 'hostelworld', 'airbnb', 'outro'], 'origem');
        $newStatus = self::choice($d['status'] ?? 'confirmed', ['pending', 'confirmed'], 'status');
        $discount = self::money($d['discount_cents'] ?? 0);
        $notes = self::text($d, 'notes', 3000);
        if (!isset($d['units']) || !is_array($d['units']) || count($d['units']) > 100) {
            throw new HttpError('Selecione as camas ou o quarto da reserva.');
        }
        $prices = [];
        foreach ($d['units'] as $u) {
            if (!is_array($u)) {
                throw new HttpError('Acomodação inválida.');
            }
            $uid = self::integer($u['unit_id'] ?? 0, 1, PHP_INT_MAX, 'acomodação');
            if (isset($prices[$uid])) {
                throw new HttpError('A mesma acomodação foi selecionada duas vezes.');
            }
            $prices[$uid] = self::money($u['nightly_cents'] ?? 0);
        }
        $companionIds = $d['guest_ids'] ?? [$guest];
        if (!is_array($companionIds) || count($companionIds) > 100) {
            throw new HttpError('Lista de hóspedes inválida.');
        }
        $party = [$guest];
        foreach ($companionIds as $gid) {
            $party[] = self::integer($gid, 1, PHP_INT_MAX, 'hóspede');
        }
        $party = array_values(array_unique($party));
        if (count($party) > $pax) {
            throw new HttpError('A lista de hóspedes excede o número de pessoas da reserva.');
        }
        $snapshot = $id ? self::reservation($id) : null;
        if ($publicRequest && ($id || $source !== 'site' || $newStatus !== 'pending')) {
            throw new HttpError('Solicitação pública inválida.');
        }
        return Database::transaction(function () use ($d, $id, $start, $end, $nights, $guest, $pax, $source, $newStatus, $discount, $notes, $prices, $party, $snapshot, $actor, $publicRequest) {
            $allIds = array_keys($prices);
            if ($snapshot) {
                $allIds = array_merge($allIds, array_column($snapshot['units'], 'unit_id'));
            }
            $allUnits = self::lockUnits($allIds, false);
            $old = $id ? Database::one('SELECT * FROM b163_reservations WHERE id=? FOR UPDATE', [$id]) : null;
            if ($id) {
                self::assertVersion($old, $d);
                if ($old && $old['status'] === 'pending') { PublicBooking::assertReviewer($id, $actor); }
                if (!in_array($old['status'], ['pending', 'confirmed', 'in_house'], true)) {
                    throw new HttpError('Esta reserva já foi encerrada e não pode ser editada.', 409);
                }
                if ($old['status'] === 'in_house' && $start !== $old['checkin']) {
                    throw new HttpError('A entrada de uma estadia em andamento não pode ser alterada.');
                }
                if ($old['status'] === 'in_house' && $end <= date('Y-m-d')) {
                    throw new HttpError('Para alterar uma estadia em andamento, informe uma saída futura.');
                }
            }
            foreach ($party as $gid) {
                if (!Database::one('SELECT id FROM b163_guests WHERE id=?', [$gid])) {
                    throw new HttpError('Um dos hóspedes não foi encontrado.', 404);
                }
            }
            $capacity = 0;
            $lodging = 0;
            foreach ($allUnits as $u) {
                if (!array_key_exists((int) $u['id'], $prices)) {
                    continue;
                }
                if (!(int) $u['active']) {
                    throw new HttpError('Uma acomodação está desativada.', 409);
                }
                self::assertAvailable((int) $u['id'], $start, $end, $id);
                if ($old && $old['status'] === 'in_house') {
                    $previousIds = array_map('intval', array_column($snapshot['units'], 'unit_id'));
                    if (!in_array((int) $u['id'], $previousIds, true) && $u['cleaning_status'] !== 'clean') {
                        throw new HttpError('A nova acomodação precisa estar limpa antes de transferir um hóspede.', 409);
                    }
                    $busy = Database::one("SELECT b.id FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id WHERE ru.unit_id=? AND b.status='in_house' AND b.id<>? LIMIT 1", [$u['id'], $id]);
                    if ($busy) {
                        throw new HttpError('A nova acomodação ainda está ocupada. Confira o checkout anterior.', 409);
                    }
                }
                $capacity += (int) $u['capacity'];
                $lodging += $prices[(int) $u['id']] * $nights;
            }
            if ($pax > $capacity || (!$prices)) {
                throw new HttpError('Selecione acomodações suficientes para todos os hóspedes.');
            }
            if ($discount > $lodging) {
                throw new HttpError('O desconto não pode superar o valor das diárias.');
            }
            $status = $old && $old['status'] === 'in_house' ? 'in_house' : $newStatus;
            if ($id) {
                Database::execute('UPDATE b163_reservations SET guest_id=?,checkin=?,checkout=?,pax=?,source=?,status=?,discount_cents=?,notes=?,version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?', [$guest, $start, $end, $pax, $source, $status, $discount, $notes, $id]);
                Database::execute('DELETE FROM b163_reservation_units WHERE reservation_id=?', [$id]);
                Database::execute('DELETE FROM b163_reservation_guests WHERE reservation_id=?', [$id]);
            } else {
                $code = 'B163-' . strtoupper(bin2hex(random_bytes(4)));
                Database::execute('INSERT INTO b163_reservations (code,guest_id,checkin,checkout,pax,source,status,discount_cents,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)', [$code, $guest, $start, $end, $pax, $source, $status, $discount, $notes, $actor]);
                $id = (int) Database::connection()->lastInsertId();
            }
            foreach ($prices as $uid => $price) {
                Database::execute('INSERT INTO b163_reservation_units (reservation_id,unit_id,nightly_cents,nights) VALUES (?,?,?,?)', [$id, $uid, $price, $nights]);
            }
            foreach ($party as $gid) {
                Database::execute('INSERT INTO b163_reservation_guests (reservation_id,guest_id) VALUES (?,?)', [$id, $gid]);
            }
            // Moving an in-house stay leaves the old beds awaiting cleaning.
            if ($old && $old['status'] === 'in_house') {
                $removed = array_diff(array_column($snapshot['units'], 'unit_id'), array_keys($prices));
                foreach ($removed as $uid) {
                    Database::execute("UPDATE b163_units SET cleaning_status='dirty' WHERE id=?", [$uid]);
                }
            }
            self::audit($publicRequest ? 0 : $actor, $old ? 'reservation.updated' : 'reservation.created', 'reservation', $id, ['units' => array_keys($prices), 'checkin' => $start, 'checkout' => $end, 'origin' => $publicRequest ? 'site' : 'painel']);
            return self::reservation($id);
        });
    }

    private static function assertVersion(?array $r, array $d): void
    {
        if (!$r) {
            throw new HttpError('Reserva não encontrada.', 404);
        }
        if (!isset($d['version']) || (int) $r['version'] !== self::integer($d['version'], 1, PHP_INT_MAX, 'versão')) {
            throw new HttpError('Outra pessoa alterou esta reserva. Abra-a novamente para ver os dados atualizados.', 409);
        }
    }

    public static function transition(array $d, int $actor): array
    {
        $id = self::integer($d['id'] ?? 0, 1, PHP_INT_MAX, 'reserva');
        $target = self::choice($d['target'] ?? '', ['confirmed', 'in_house', 'checked_out', 'cancelled', 'no_show'], 'ação');
        $snapshot = self::reservation($id);
        return Database::transaction(function () use ($id, $d, $target, $snapshot, $actor) {
            $units = self::lockUnits(array_column($snapshot['units'], 'unit_id'), false);
            $r = Database::one('SELECT * FROM b163_reservations WHERE id=? FOR UPDATE', [$id]);
            self::assertVersion($r, $d);
            if ($r['status'] === 'pending') { PublicBooking::assertReviewer($id, $actor); }
            $allowed = [
                'pending' => ['confirmed', 'cancelled', 'no_show'],
                'confirmed' => ['in_house', 'cancelled', 'no_show'],
                'in_house' => ['checked_out'],
            ];
            if (!in_array($target, $allowed[$r['status']] ?? [], true)) {
                throw new HttpError('Esta mudança de status não é permitida.', 409);
            }
            if ($target === 'in_house') {
                if ($r['checkin'] > date('Y-m-d') || $r['checkout'] <= date('Y-m-d')) {
                    throw new HttpError('O check-in deve ocorrer dentro do período da reserva. Ajuste as datas se necessário.');
                }
                $guest = Database::one('SELECT document FROM b163_guests WHERE id=?', [$r['guest_id']]);
                if (!$guest || trim($guest['document']) === '') {
                    throw new HttpError('Preencha o documento do hóspede responsável antes do check-in.');
                }
                $party = Database::one('SELECT COUNT(*) AS n FROM b163_reservation_guests WHERE reservation_id=?', [$id]);
                if ((int) $party['n'] !== (int) $r['pax']) {
                    throw new HttpError('Cadastre e vincule todos os hóspedes antes de fazer o check-in.');
                }
                foreach ($units as $u) {
                    self::assertAvailable((int) $u['id'], $r['checkin'], $r['checkout'], $id);
                    if ($u['cleaning_status'] !== 'clean') {
                        throw new HttpError($u['room_name'] . ' / ' . $u['code'] . ' precisa ser liberada pela limpeza.', 409);
                    }
                    $busy = Database::one("SELECT b.id FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id WHERE ru.unit_id=? AND b.status='in_house' AND b.id<>?", [$u['id'], $id]);
                    if ($busy) {
                        throw new HttpError('Esta acomodação ainda tem um hóspede. Faça o checkout da estadia anterior.', 409);
                    }
                }
            }
            if ($target === 'no_show' && $r['checkin'] > date('Y-m-d')) {
                throw new HttpError('Só registre não comparecimento a partir da data de entrada.');
            }
            if ($target === 'checked_out') {
                $account = self::reservation($id);
                if ($account['balance_cents'] !== 0) {
                    throw new HttpError('Quite o saldo ou registre a devolução antes de concluir o checkout.', 409);
                }
                foreach ($units as $u) {
                    Database::execute("UPDATE b163_units SET cleaning_status='dirty',cleaning_note='Saída de hóspede — preparar acomodação' WHERE id=?", [$u['id']]);
                }
            }
            $actual = $target === 'in_house' ? ',checked_in_at=UTC_TIMESTAMP()' : ($target === 'checked_out' ? ',checked_out_at=UTC_TIMESTAMP()' : '');
            Database::execute('UPDATE b163_reservations SET status=?,version=version+1,updated_at=UTC_TIMESTAMP()' . $actual . ' WHERE id=?', [$target, $id]);
            self::audit($actor, 'reservation.status', 'reservation', $id, ['from' => $r['status'], 'to' => $target]);
            return self::reservation($id);
        });
    }

    public static function addCharge(array $d, int $actor): array
    {
        $id = self::integer($d['reservation_id'] ?? 0, 1, PHP_INT_MAX, 'reserva');
        $description = self::text($d, 'description', 180, true);
        $amount = self::money($d['amount_cents'] ?? 0, false);
        return Database::transaction(function () use ($id, $description, $amount, $actor) {
            $r = Database::one('SELECT * FROM b163_reservations WHERE id=? FOR UPDATE', [$id]);
            if (!$r || !in_array($r['status'], ['pending', 'confirmed', 'in_house'], true)) {
                throw new HttpError('Só é possível lançar consumo em uma reserva aberta.', 409);
            }
            Database::execute('INSERT INTO b163_charges (reservation_id,description,amount_cents,created_by) VALUES (?,?,?,?)', [$id, $description, $amount, $actor]);
            Database::execute('UPDATE b163_reservations SET version=version+1 WHERE id=?', [$id]);
            self::audit($actor, 'charge.created', 'reservation', $id, ['amount_cents' => $amount]);
            return self::reservation($id);
        });
    }

    public static function addPayment(array $d, int $actor): array
    {
        $id = self::integer($d['reservation_id'] ?? 0, 1, PHP_INT_MAX, 'reserva');
        $kind = self::choice($d['kind'] ?? 'receive', ['receive', 'refund'], 'tipo de pagamento');
        $amount = self::money($d['amount_cents'] ?? 0, false);
        $method = self::choice($d['method'] ?? '', ['pix', 'dinheiro', 'cartao_credito', 'cartao_debito', 'transferencia', 'outro'], 'forma de pagamento');
        $note = self::text($d, 'note', 180);
        $key = self::text($d, 'idempotency_key', 80, true);
        if (!preg_match('/^[a-zA-Z0-9_-]{20,80}$/', $key)) {
            throw new HttpError('Identificador de pagamento inválido.');
        }
        return Database::transaction(function () use ($id, $kind, $amount, $method, $note, $key, $actor) {
            $r = Database::one('SELECT * FROM b163_reservations WHERE id=? FOR UPDATE', [$id]);
            if (!$r) {
                throw new HttpError('Reserva não encontrada.', 404);
            }
            $existing = Database::one('SELECT * FROM b163_payments WHERE idempotency_key=?', [$key]);
            if ($existing) {
                if ((int) $existing['reservation_id'] !== $id || (int) $existing['amount_cents'] !== $amount || $existing['kind'] !== $kind || $existing['method'] !== $method) {
                    throw new HttpError('Este identificador já foi usado em outro lançamento.', 409);
                }
                return self::reservation($id);
            }
            $account = self::reservation($id);
            if ($kind === 'refund' && $amount > (int) $account['paid_cents']) {
                throw new HttpError('A devolução não pode superar o valor recebido.');
            }
            if ($kind === 'receive' && (in_array($r['status'], ['cancelled', 'no_show', 'checked_out'], true) || $amount > max(0, (int) $account['balance_cents']))) {
                throw new HttpError('O valor excede o saldo ou a reserva já está encerrada.');
            }
            if ($kind === 'refund' && $r['status'] === 'checked_out') {
                throw new HttpError('A conta já foi encerrada. Ajustes posteriores precisam de um procedimento financeiro próprio.');
            }
            Database::execute('INSERT INTO b163_payments (reservation_id,kind,amount_cents,method,note,idempotency_key,created_by) VALUES (?,?,?,?,?,?,?)', [$id, $kind, $amount, $method, $note, $key, $actor]);
            Database::execute('UPDATE b163_reservations SET version=version+1 WHERE id=?', [$id]);
            self::audit($actor, 'payment.' . $kind, 'reservation', $id, ['amount_cents' => $amount, 'method' => $method]);
            return self::reservation($id);
        });
    }

    public static function cleanUnit(array $d, int $actor): array
    {
        $id = self::integer($d['id'] ?? 0, 1, PHP_INT_MAX, 'acomodação');
        $status = self::choice($d['status'] ?? '', ['clean', 'dirty', 'cleaning'], 'limpeza');
        $note = self::text($d, 'note', 255);
        return Database::transaction(function () use ($id, $status, $note, $actor) {
            self::lockUnits([$id], false);
            Database::execute('UPDATE b163_units SET cleaning_status=?,cleaning_note=? WHERE id=?', [$status, $note, $id]);
            self::audit($actor, 'unit.cleaning', 'unit', $id, ['status' => $status]);
            return ['id' => $id, 'status' => $status];
        });
    }

    public static function updateUnit(array $d, int $actor): array
    {
        $id = self::integer($d['id'] ?? 0, 1, PHP_INT_MAX, 'acomodação');
        $price = self::money($d['rate_cents'] ?? 0);
        $active = self::integer($d['active'] ?? 1, 0, 1, 'situação');
        return Database::transaction(function () use ($id, $price, $active, $actor) {
            self::lockUnits([$id], false);
            if (!$active && Database::one('SELECT b.id FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id WHERE ru.unit_id=? AND b.status IN ' . self::ACTIVE . ' LIMIT 1', [$id])) {
                throw new HttpError('Transfira ou encerre as reservas abertas antes de desativar esta acomodação.', 409);
            }
            Database::execute('UPDATE b163_units SET rate_cents=?,active=? WHERE id=?', [$price, $active, $id]);
            self::audit($actor, 'unit.updated', 'unit', $id, ['rate_cents' => $price, 'active' => $active]);
            return ['id' => $id];
        });
    }

    public static function createBlock(array $d, int $actor): array
    {
        $unit = self::integer($d['unit_id'] ?? 0, 1, PHP_INT_MAX, 'acomodação');
        $start = self::date(self::text($d, 'start_date', 10, true));
        $end = self::date(self::text($d, 'end_date', 10, true));
        self::range($start, $end);
        $reason = self::text($d, 'reason', 180, true);
        return Database::transaction(function () use ($unit, $start, $end, $reason, $actor) {
            self::lockUnits([$unit]);
            self::assertAvailable($unit, $start, $end);
            Database::execute('INSERT INTO b163_blocks (unit_id,start_date,end_date,reason,created_by) VALUES (?,?,?,?,?)', [$unit, $start, $end, $reason, $actor]);
            $id = (int) Database::connection()->lastInsertId();
            self::audit($actor, 'block.created', 'block', $id, ['unit_id' => $unit]);
            return ['id' => $id];
        });
    }

    public static function cancelBlock(array $d, int $actor): array
    {
        $id = self::integer($d['id'] ?? 0, 1, PHP_INT_MAX, 'bloqueio');
        $b = Database::one('SELECT * FROM b163_blocks WHERE id=?', [$id]);
        if (!$b) {
            throw new HttpError('Bloqueio não encontrado.', 404);
        }
        return Database::transaction(function () use ($id, $b, $actor) {
            self::lockUnits([(int) $b['unit_id']], false);
            Database::execute('UPDATE b163_blocks SET cancelled=1 WHERE id=?', [$id]);
            self::audit($actor, 'block.cancelled', 'block', $id, []);
            return ['id' => $id];
        });
    }

    public static function blocks(): array
    {
        return Database::all('SELECT b.*,u.code,r.name AS room_name FROM b163_blocks b JOIN b163_units u ON u.id=b.unit_id JOIN b163_rooms r ON r.id=u.room_id WHERE b.cancelled=0 AND b.end_date>=? ORDER BY b.start_date,b.id', [date('Y-m-d')]);
    }

    public static function calendar(string $start, int $days = 14): array
    {
        self::date($start);
        $days = max(7, min(31, $days));
        $end = (new DateTimeImmutable($start))->modify('+' . $days . ' days')->format('Y-m-d');
        $bookings = Database::all("SELECT ru.unit_id,b.id,b.code,b.checkin,b.checkout,b.status,g.name AS guest_name
            FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id JOIN b163_guests g ON g.id=b.guest_id
            WHERE b.status NOT IN ('cancelled','no_show') AND b.checkin<? AND (b.checkout>? OR b.status='in_house') ORDER BY b.checkin", [$end, $start]);
        $blocks = Database::all('SELECT * FROM b163_blocks WHERE cancelled=0 AND start_date<? AND end_date>?', [$end, $start]);
        return ['start' => $start, 'end' => $end, 'days' => $days, 'units' => array_values(array_filter(self::units(), function ($u) { return (int) $u['active']; })), 'reservations' => $bookings, 'blocks' => $blocks, 'today' => date('Y-m-d')];
    }

    public static function dashboard(): array
    {
        $today = date('Y-m-d');
        $units = array_values(array_filter(self::units(), function ($u) { return (int) $u['active'] && (int) $u['room_active']; }));
        $occupied = 0; $dirty = 0; $blocked = 0;
        foreach ($units as $u) {
            $occupied += (int) $u['occupied_now'];
            $dirty += $u['cleaning_status'] !== 'clean' ? 1 : 0;
            $blocked += (int) $u['blocked_today'];
        }
        $arrivals = array_map([self::class, 'withTotals'], Database::all(self::reservationSql() . " WHERE b.checkin=? AND b.status IN ('pending','confirmed','in_house') ORDER BY b.status,b.id", [$today]));
        $departures = array_map([self::class, 'withTotals'], Database::all(self::reservationSql() . " WHERE b.checkout<=? AND b.status='in_house' ORDER BY b.checkout,b.id", [$today]));
        $tomorrow = (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
        $upcoming = array_map([self::class, 'withTotals'], Database::all(self::reservationSql() . ' WHERE b.checkin>=? AND b.status IN ' . self::ACTIVE . ' ORDER BY b.checkin,b.id LIMIT 6', [$tomorrow]));
        $fromUtc = (new DateTimeImmutable($today))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $toUtc = (new DateTimeImmutable($tomorrow))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $cash = Database::one("SELECT COALESCE(SUM(IF(kind='receive',amount_cents,-amount_cents)),0) AS cents FROM b163_payments WHERE paid_at>=? AND paid_at<?", [$fromUtc, $toUtc]);
        $receivable = Database::all(self::reservationSql() . " WHERE b.status IN ('pending','confirmed','in_house')");
        $balance = 0;
        foreach ($receivable as $r) {
            $balance += max(0, self::withTotals($r)['balance_cents']);
        }
        $trend = [];
        for ($i = 0; $i < 7; $i++) {
            $date = (new DateTimeImmutable($today))->modify('+' . $i . ' days')->format('Y-m-d');
            $n = Database::one('SELECT COUNT(DISTINCT ru.unit_id) AS n FROM b163_reservation_units ru JOIN b163_reservations b ON b.id=ru.reservation_id WHERE b.status IN ' . self::ACTIVE . ' AND b.checkin<=? AND b.checkout>?', [$date, $date]);
            $trend[] = ['date' => $date, 'count' => (int) $n['n']];
        }
        return ['today' => $today, 'total_units' => count($units), 'occupied' => $occupied, 'dirty' => $dirty, 'blocked' => $blocked,
            'occupancy_percent' => count($units) ? (int) round($occupied * 100 / count($units)) : 0,
            'received_today_cents' => (int) $cash['cents'], 'receivable_cents' => $balance,
            'arrivals' => $arrivals, 'departures' => $departures, 'upcoming' => $upcoming, 'trend' => $trend,
            'total_guests' => (int) Database::one('SELECT COUNT(*) AS n FROM b163_guests')['n']];
    }

    public static function addExpense(array $d, int $actor): array
    {
        $description = self::text($d, 'description', 180, true);
        $category = self::choice($d['category'] ?? '', ['limpeza', 'manutencao', 'alimentacao', 'pessoal', 'contas', 'outros'], 'categoria');
        $amount = self::money($d['amount_cents'] ?? 0, false);
        $method = self::choice($d['method'] ?? '', ['pix', 'dinheiro', 'cartao_credito', 'cartao_debito', 'transferencia', 'outro'], 'forma de pagamento');
        $date = self::date(self::text($d, 'paid_on', 10, true));
        return Database::transaction(function () use ($description, $category, $amount, $method, $date, $actor) {
            Database::execute('INSERT INTO b163_expenses (description,category,amount_cents,method,paid_on,created_by) VALUES (?,?,?,?,?,?)', [$description, $category, $amount, $method, $date, $actor]);
            $id = (int) Database::connection()->lastInsertId();
            self::audit($actor, 'expense.created', 'expense', $id, ['amount_cents' => $amount]);
            return ['id' => $id];
        });
    }

    public static function finance(string $from, string $to): array
    {
        self::range($from, $to, 732);
        $fromUtc = (new DateTimeImmutable($from))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $toUtc = (new DateTimeImmutable($to))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $payments = Database::all('SELECT p.*,b.code,g.name AS guest_name,u.name AS operator FROM b163_payments p JOIN b163_reservations b ON b.id=p.reservation_id JOIN b163_guests g ON g.id=b.guest_id JOIN b163_users u ON u.id=p.created_by WHERE p.paid_at>=? AND p.paid_at<? ORDER BY p.paid_at DESC LIMIT 5001', [$fromUtc, $toUtc]);
        $expenses = Database::all('SELECT e.*,u.name AS operator FROM b163_expenses e JOIN b163_users u ON u.id=e.created_by WHERE paid_on>=? AND paid_on<? ORDER BY paid_on DESC,id DESC LIMIT 5001', [$from, $to]);
        $sums = Database::one("SELECT COALESCE(SUM(IF(kind='receive',amount_cents,0)),0) AS received,COALESCE(SUM(IF(kind='refund',amount_cents,0)),0) AS refunded FROM b163_payments WHERE paid_at>=? AND paid_at<?", [$fromUtc, $toUtc]);
        $spent = (int) Database::one('SELECT COALESCE(SUM(amount_cents),0) AS n FROM b163_expenses WHERE paid_on>=? AND paid_on<?', [$from, $to])['n'];
        return ['payments' => $payments, 'expenses' => $expenses, 'received_cents' => (int) $sums['received'], 'refunded_cents' => (int) $sums['refunded'], 'spent_cents' => $spent, 'net_cents' => (int) $sums['received'] - (int) $sums['refunded'] - $spent, 'from' => $from, 'to' => $to];
    }

    public static function reports(string $from, string $to): array
    {
        $days = self::range($from, $to, 366);
        $rows = self::reservations($from, $to);
        $sources = [];
        $nights = 0; $roomRevenue = 0;
        foreach ($rows as $r) {
            if (in_array($r['status'], ['cancelled', 'no_show'], true)) {
                continue;
            }
            $sources[$r['source']] = ($sources[$r['source']] ?? 0) + 1;
        }
        $stays = Database::all("SELECT b.checkin,b.checkout,b.status,ru.nightly_cents FROM b163_reservations b JOIN b163_reservation_units ru ON ru.reservation_id=b.id WHERE b.status IN ('pending','confirmed','in_house','checked_out') AND b.checkin<? AND b.checkout>?", [$to, $from]);
        foreach ($stays as $s) {
            $count = (int) (new DateTimeImmutable(max($from, $s['checkin'])))->diff(new DateTimeImmutable(min($to, $s['checkout'])))->format('%a');
            $nights += $count;
            $roomRevenue += $count * (int) $s['nightly_cents'];
        }
        $units = (int) Database::one('SELECT COUNT(*) AS n FROM b163_units WHERE active=1')['n'];
        $finance = self::finance($from, $to);
        return ['days' => $days, 'occupied_unit_nights' => $nights, 'capacity_unit_nights' => $days * $units,
            'occupancy_percent' => $units ? round($nights * 100 / ($days * $units), 1) : 0,
            'scheduled_lodging_cents' => $roomRevenue, 'average_nightly_cents' => $nights ? (int) round($roomRevenue / $nights) : 0,
            'sources' => $sources, 'finance' => $finance, 'reservations' => $rows];
    }

    public static function users(): array
    {
        return Database::all('SELECT id,name,email,role,active,must_change_password,created_at FROM b163_users ORDER BY id');
    }

    public static function saveUser(array $d, int $actor): array
    {
        $id = isset($d['id']) ? self::integer($d['id'], 1, PHP_INT_MAX, 'usuário') : 0;
        $name = self::text($d, 'name', 120, true);
        $email = strtolower(self::text($d, 'email', 190, true));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpError('Informe um e-mail válido.');
        }
        $role = self::choice($d['role'] ?? '', ['admin', 'recepcao', 'limpeza'], 'perfil');
        $active = self::integer($d['active'] ?? 1, 0, 1, 'situação');
        $password = self::text($d, 'password', 72);
        if ((!$id && $password === '') || ($password !== '' && (strlen($password) < 12 || strlen($password) > 72))) {
            throw new HttpError('A senha deve ter entre 12 e 72 bytes.');
        }
        return Database::transaction(function () use ($id, $name, $email, $role, $active, $password, $actor) {
            // Lock all admins so two concurrent changes cannot remove the last admin.
            Database::all("SELECT id FROM b163_users WHERE role='admin' ORDER BY id FOR UPDATE");
            if ($id === $actor && (!$active || $role !== 'admin')) {
                throw new HttpError('Você não pode desativar ou reduzir o perfil do seu próprio acesso.');
            }
            if (Database::one('SELECT id FROM b163_users WHERE email=? AND id<>?', [$email, $id])) {
                throw new HttpError('Já existe um usuário com este e-mail.', 409);
            }
            if ($id) {
                if (!Database::one('SELECT id FROM b163_users WHERE id=? FOR UPDATE', [$id])) {
                    throw new HttpError('Usuário não encontrado.', 404);
                }
                Database::execute('UPDATE b163_users SET name=?,email=?,role=?,active=?,session_version=session_version+1 WHERE id=?', [$name, $email, $role, $active, $id]);
                if ($password !== '') {
                    Database::execute('UPDATE b163_users SET password_hash=?,must_change_password=1 WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                if ($id === $actor) {
                    $_SESSION['session_version'] = (int) Database::one('SELECT session_version FROM b163_users WHERE id=?', [$id])['session_version'];
                }
            } else {
                Database::execute('INSERT INTO b163_users (name,email,password_hash,role,active,must_change_password) VALUES (?,?,?,?,?,1)', [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $active]);
                $id = (int) Database::connection()->lastInsertId();
            }
            self::audit($actor, 'user.saved', 'user', $id, ['role' => $role, 'active' => $active, 'password_reset' => $password !== '']);
            return ['id' => $id];
        });
    }

    public static function changePassword(array $d, array $user): array
    {
        $current = self::text($d, 'current_password', 72, true);
        $new = self::text($d, 'new_password', 72, true);
        if (strlen($new) < 12 || strlen($new) > 72 || $new === $current) {
            throw new HttpError('Use uma senha diferente, com pelo menos 12 bytes.');
        }
        return Database::transaction(function () use ($current, $new, $user) {
            $u = Database::one('SELECT * FROM b163_users WHERE id=? FOR UPDATE', [$user['id']]);
            if (!password_verify($current, $u['password_hash'])) {
                throw new HttpError('A senha atual não confere.');
            }
            Database::execute('UPDATE b163_users SET password_hash=?,must_change_password=0,session_version=session_version+1 WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $_SESSION['session_version'] = (int) $u['session_version'] + 1;
            if (session_status() === PHP_SESSION_ACTIVE) { session_regenerate_id(true); }
            self::audit((int) $user['id'], 'user.password_changed', 'user', (int) $user['id'], []);
            return ['ok' => true];
        });
    }
}

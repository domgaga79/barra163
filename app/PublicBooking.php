<?php
declare(strict_types=1);

final class PublicBooking
{
    public const TYPES = ['dorm_mixed'=>'Cama em dormitório misto', 'dorm_female'=>'Cama em dormitório feminino', 'dorm_male'=>'Cama em dormitório masculino', 'private'=>'Quarto privativo'];

    public static function migrate(): array
    {
        $key = 'barra163-site-' . substr(hash('sha256',(string)config()['db']['database']),0,40);
        $lock = Database::one('SELECT GET_LOCK(?,10) AS n',[$key]);
        if (!(int)$lock['n']) { throw new HttpError('Outra atualização de reservas está em andamento.',409); }
        try {
            $admin = Database::one("SELECT id FROM b163_users WHERE active=1 AND role='admin' ORDER BY (LOWER(name)='fernando bastista souza') DESC,id LIMIT 1");
            if (!$admin) { throw new HttpError('Cadastre um administrador ativo antes de habilitar as reservas do site.'); }
            $existing = Database::one("SELECT setting_value FROM b163_settings WHERE setting_key='public_booking_owner_id'");
            if ($existing) { self::owner(); }
            $sql = file_get_contents(BARRA_ROOT . '/database/public-booking.sql');
            if (!is_string($sql) || strpos($sql,'CREATE TABLE IF NOT EXISTS b163_public_requests') === false) { throw new RuntimeException('Migração de reservas ausente.'); }
            Database::connection()->exec($sql);
            return self::owner();
        } finally { Database::one('SELECT RELEASE_LOCK(?) AS n',[$key]); }
    }

    public static function installed(): bool
    {
        return (bool) Database::one("SELECT meta_value FROM b163_meta WHERE meta_key='public_booking_schema' AND meta_value='1'");
    }

    public static function owner(): array
    {
        $owner = Database::one("SELECT u.id,u.name FROM b163_users u JOIN b163_settings s ON s.setting_key='public_booking_owner_id' AND u.id=CAST(s.setting_value AS UNSIGNED) WHERE u.active=1 AND u.role='admin'");
        if (!$owner) { throw new HttpError('As solicitações de reserva estão temporariamente indisponíveis.', 503); }
        return $owner;
    }

    private static function ready(): void
    {
        if (!self::installed() || (Domain::settings()['public_booking_enabled'] ?? '0') !== '1') {
            throw new HttpError('As solicitações de reserva estão temporariamente indisponíveis.', 503);
        }
        self::owner();
    }

    public static function dates(array $data): array
    {
        $start = Domain::date(Domain::text($data, 'checkin', 10, true));
        $end = Domain::date(Domain::text($data, 'checkout', 10, true));
        $nights = Domain::range($start, $end, 30);
        if ($start < date('Y-m-d') || $end > (new DateTimeImmutable('today'))->modify('+366 days')->format('Y-m-d')) {
            throw new HttpError('Escolha datas a partir de hoje, dentro dos próximos 12 meses.');
        }
        return [$start, $end, $nights, Domain::integer($data['pax'] ?? 1, 1, 8, 'número de hóspedes')];
    }

    private static function selection(array $available, string $type, int $pax): array
    {
        $list = array_values(array_filter($available, function ($u) use ($type): bool {
            return $u['available'] && $u['room_type'] === $type && (int) $u['rate_cents'] > 0;
        }));
        usort($list, function ($a, $b): int { return [(int)$a['rate_cents'],(int)$a['id']] <=> [(int)$b['rate_cents'],(int)$b['id']]; });
        if ($type === 'private') {
            foreach ($list as $u) { if ((int) $u['capacity'] >= $pax) { return [$u]; } }
            return [];
        }
        return count($list) >= $pax ? array_slice($list, 0, $pax) : [];
    }

    public static function availability(array $data): array
    {
        self::ready();
        [$start,$end,$nights,$pax] = self::dates($data);
        $available = Domain::availability($start, $end);
        $options = [];
        foreach (self::TYPES as $type => $label) {
            $selected = self::selection($available, $type, $pax);
            if (!$selected) { continue; }
            $nightly = array_sum(array_map(function ($u): int { return (int)$u['rate_cents']; }, $selected));
            $options[] = ['type'=>$type,'label'=>$label,'nightly_cents'=>$nightly,'total_cents'=>$nightly*$nights,'units'=>count($selected)];
        }
        return ['options'=>$options,'nights'=>$nights,'pax'=>$pax];
    }

    public static function request(array $data, string $submissionKey, string $ip): array
    {
        self::ready();
        if (!preg_match('/^[a-f0-9]{64}$/D', $submissionKey)) { throw new HttpError('Atualize a página antes de enviar.', 419); }
        if (Domain::text($data, 'website', 100) !== '' || !in_array($data['consent'] ?? null, [true,'1',1], true)) {
            throw new HttpError('Autorize o uso dos seus dados para analisar esta solicitação.');
        }
        [$start,$end,$nights,$pax] = self::dates($data);
        $name = Domain::text($data,'name',150,true);
        if (mb_strlen($name) < 3) { throw new HttpError('Informe seu nome completo.'); }
        $email = strtolower(Domain::text($data,'email',190,true));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { throw new HttpError('Informe um e-mail válido.'); }
        $phone = preg_replace('/\D/','',Domain::text($data,'phone',30,true));
        if (strlen($phone) < 10 || strlen($phone) > 15) { throw new HttpError('Informe um telefone com DDD ou código do país.'); }
        $type = Domain::text($data,'type',25,true);
        if (!isset(self::TYPES[$type])) { throw new HttpError('Escolha uma acomodação disponível.'); }
        $notes = Domain::text($data,'notes',1000);
        $expected = Domain::money($data['total_cents'] ?? null, false);
        $submissionHash = hash('sha256',$submissionKey);
        $requestHash = hash('sha256',json_encode([$start,$end,$pax,$name,$email,$phone,$type,$notes,$expected],JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $ipHash = hash_hmac('sha256',$ip,(string)(config()['install_key'] ?? app_url()));
        return Database::transaction(function () use ($start,$end,$nights,$pax,$name,$email,$phone,$type,$notes,$expected,$submissionHash,$requestHash,$ipHash): array {
            Database::execute('INSERT INTO b163_public_limits (ip_hash) VALUES (?) ON DUPLICATE KEY UPDATE touched_at=UTC_TIMESTAMP()',[$ipHash]);
            Database::one('SELECT ip_hash FROM b163_public_limits WHERE ip_hash=? FOR UPDATE',[$ipHash]);
            $previous = Database::one('SELECT reservation_id,request_hash FROM b163_public_requests WHERE submission_hash=? FOR UPDATE',[$submissionHash]);
            if ($previous) {
                if (!hash_equals($previous['request_hash'],$requestHash)) { throw new HttpError('Esta solicitação já foi enviada. Abra uma nova solicitação para alterar os dados.',409); }
                return self::receipt((int)$previous['reservation_id']);
            }
            $limits = Database::one('SELECT COUNT(*) AS daily,COALESCE(SUM(created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)),0) AS hourly FROM b163_public_requests WHERE ip_hash=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY)',[$ipHash]);
            if ((int)$limits['daily'] >= 6 || (int)$limits['hourly'] >= 3) { throw new HttpError('Você já enviou algumas solicitações. Aguarde ou entre em contato com o hostel.',429); }
            $owner = self::owner();
            $selected = self::selection(Domain::availability($start,$end),$type,$pax);
            if (!$selected) { throw new HttpError('A disponibilidade mudou. Consulte as datas novamente para escolher outra opção.',409); }
            $ids = array_map('intval',array_column($selected,'id'));
            sort($ids);
            $locked = Database::all('SELECT id,rate_cents FROM b163_units WHERE id IN (' . implode(',',array_fill(0,count($ids),'?')) . ') ORDER BY id FOR UPDATE',$ids);
            $prices = [];
            foreach ($locked as $u) { $prices[] = ['unit_id'=>(int)$u['id'],'nightly_cents'=>(int)$u['rate_cents']]; }
            $total = array_sum(array_column($prices,'nightly_cents')) * $nights;
            if ($total <= 0 || $total !== $expected) { throw new HttpError('As diárias foram atualizadas. Consulte novamente antes de enviar.',409); }
            Database::execute("INSERT INTO b163_guests (name,email,phone,notes) VALUES (?,?,?,'Contato recebido pelo site; conferir documentos antes do check-in.')",[$name,$email,$phone]);
            $guest = (int)Database::connection()->lastInsertId();
            Domain::audit(0,'guest.public','guest',$guest,['origin'=>'site']);
            $reservation = Domain::saveReservation(['guest_id'=>$guest,'guest_ids'=>[$guest],'checkin'=>$start,'checkout'=>$end,'pax'=>$pax,'source'=>'site','status'=>'pending','discount_cents'=>0,'notes'=>$notes,'units'=>$prices],(int)$owner['id'],true);
            Database::execute('INSERT INTO b163_public_requests (reservation_id,owner_id,submission_hash,request_hash,ip_hash) VALUES (?,?,?,?,?)',[$reservation['id'],$owner['id'],$submissionHash,$requestHash,$ipHash]);
            Domain::audit(0,'reservation.public','reservation',(int)$reservation['id'],['owner_id'=>(int)$owner['id'],'origin'=>'site']);
            return self::receipt((int)$reservation['id']);
        });
    }

    public static function receipt(int $id): array
    {
        $r = Domain::reservation($id);
        return ['code'=>$r['code'],'status'=>$r['status'],'checkin'=>$r['checkin'],'checkout'=>$r['checkout'],'pax'=>(int)$r['pax'],'total_cents'=>$r['total_cents']];
    }

    public static function assertReviewer(int $reservation, int $actor): void
    {
        if (!self::installed()) { return; }
        $request = Database::one('SELECT owner_id FROM b163_public_requests WHERE reservation_id=?',[$reservation]);
        if ($request && (int)$request['owner_id'] !== $actor) { throw new HttpError('Esta solicitação aguarda a confirmação do responsável pelo hostel.',403); }
    }

    public static function panel(int $actor): array
    {
        if (!self::installed()) { return ['owner_id'=>0,'count'=>0]; }
        try { $owner = self::owner(); } catch (HttpError $e) { return ['owner_id'=>0,'count'=>0]; }
        $count = Database::one("SELECT COUNT(*) AS n FROM b163_public_requests p JOIN b163_reservations r ON r.id=p.reservation_id WHERE p.owner_id=? AND r.status='pending'",[$actor]);
        return ['owner_id'=>(int)$owner['id'],'count'=>(int)$count['n']];
    }

    public static function requests(int $actor): array
    {
        if (!self::installed() || (int)self::owner()['id'] !== $actor) { throw new HttpError('Esta fila é exclusiva do responsável pelas confirmações.',403); }
        $ids = Database::all("SELECT p.reservation_id FROM b163_public_requests p JOIN b163_reservations r ON r.id=p.reservation_id WHERE p.owner_id=? AND r.status='pending' ORDER BY p.id DESC LIMIT 100",[$actor]);
        return array_map(function ($row): array { return Domain::reservation((int)$row['reservation_id']); },$ids);
    }
}

<?php
const USER_ROLES = ['Studentas', 'Vadovas', 'Administratorius'];

function change_user_role($adminId, $accountId, $newRole) {
    global $conn;

    if (!in_array($newRole, USER_ROLES, true)) {
        throw new RuntimeException('Pasirinkite tinkamą naudotojo vaidmenį.');
    }

    $conn->beginTransaction();
    try {
        $sql = "SELECT id_Naudotojas FROM naudotojas
                WHERE role = 'Administratorius' ORDER BY id_Naudotojas FOR UPDATE"
                ;
        $adminIds = array_map('intval', query($sql)->fetchAll(PDO::FETCH_COLUMN));

        $account = query('SELECT role FROM naudotojas WHERE id_Naudotojas = ? FOR UPDATE', [$accountId])->fetch();
        if (!$account) {
            throw new RuntimeException('Naudotojas nerastas.');
        }

        if ($account['role'] === 'Administratorius' && $newRole !== 'Administratorius' && count($adminIds) === 1) {
            throw new RuntimeException('Paskutinio administratoriaus vaidmens keisti negalima.');
        }

        query('UPDATE naudotojas SET role = ? WHERE id_Naudotojas = ?', [$newRole, $accountId]);
        $conn->commit();
        return 'Naudotojo vaidmuo išsaugotas.';
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }
}

function write_topic($sql, $params) {
    try {
        query($sql, $params);
    } 
    catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            throw new RuntimeException('Tema tokiu pavadinimu jau yra temų sąraše arba archyve.');
        }
        throw $e;
    }
}

function read_topic_title() {
    $title = input('title');
    if ($title === '' || mb_strlen($title) > 255) {
        throw new RuntimeException('Įveskite temos pavadinimą (iki 255 simbolių).');
    }

    return $title;
}

function read_topic_fields($requireDescription = true) {
    $title = read_topic_title();
    $description = input('description');
    $capacity = filter_var(input('capacity'), FILTER_VALIDATE_INT);

    if (($requireDescription && $description === '') || mb_strlen($description) > 255 ||
        $capacity === false || $capacity < 1 || $capacity > 100) {
        throw new RuntimeException('Patikrinkite aprašymą (iki 255 simbolių) ir vietų skaičių (nuo 1 iki 100).');
    }

    return [$title, $description, $capacity];
}

function perform_action($user) {
    global $conn;
    $action = input('action');
    $role = $user['role'];
    $uid = $user['id_Naudotojas'];

    if ($action === 'create_topic') {
        if ($role === 'Studentas') {
            $title = read_topic_title();
            $sql = "INSERT INTO tema (pavadinimas, maksStudentu, statusas, fk_siulytojo_id)
                    VALUES (?, 1, 'Pasiulyta', ?)";
            write_topic($sql, [$title, $uid]);
            return 'Tema pasiūlyta.';
        }

        [$title, $description, $capacity] = read_topic_fields();
        $supervisor = $role === 'Vadovas' ? $uid : filter_var(input('supervisor'), FILTER_VALIDATE_INT);
        $sql = "SELECT id_Naudotojas FROM naudotojas WHERE id_Naudotojas = ? AND role = 'Vadovas'";
        if (!query($sql, [$supervisor ?: 0])->fetch()) {
            throw new RuntimeException('Pasirinkite temos vadovą.');
        }

        $status = $role === 'Administratorius' ? 'Patvirtinta' : 'Pasiulyta';
        $sql = 'INSERT INTO tema (pavadinimas, aprasymas, maksStudentu, statusas, fk_vadovo_id, fk_siulytojo_id)
                VALUES (?, ?, ?, ?, ?, ?)';
        write_topic($sql, [$title, $description, $capacity, $status, $supervisor, $uid]);

        return $role === 'Administratorius'
            ? 'Tema sukurta ir paskelbta.'
            : 'Tema pasiūlyta. Laukiama administratoriaus patvirtinimo.';
    }

    $id = filter_var(input('id'), FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        throw new RuntimeException('Nepasirinktas tinkamas įrašas.');
    }

    if ($action === 'change_user_role' && $role === 'Administratorius') {
        return change_user_role($uid, $id, input('role'));
    }

    if ($action === 'edit_topic' && $role === 'Vadovas') {
        [$title, $description, $capacity] = read_topic_fields(requireDescription: false);
        $conn->beginTransaction();
        try {
            $sql = 'SELECT id_Tema FROM tema
                    WHERE id_Tema = ? AND fk_vadovo_id = ? AND archived_at IS NULL FOR UPDATE';
            $topic = query($sql, [$id, $uid])->fetch();
            if (!$topic) {
                throw new RuntimeException('Tema nerasta arba neturite teisės jos redaguoti.');
            }
            $used = query("SELECT COUNT(*) FROM rezervacija WHERE fk_Temaid_Tema = ? AND statusas <> 'Atsaukta'", [$id])->fetchColumn();
            if ($capacity < $used) {
                throw new RuntimeException('Vietų skaičius negali būti mažesnis už aktyvių rezervacijų skaičių (' . $used . ').');
            }
            $sql = 'UPDATE tema SET pavadinimas = ?, aprasymas = ?, maksStudentu = ?
                    WHERE id_Tema = ? AND fk_vadovo_id = ?';
            write_topic($sql, [$title, $description, $capacity, $id, $uid]);
            $conn->commit();
            return 'Temos pakeitimai išsaugoti.';
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }
    $canManageArchive = in_array($role, ['Vadovas', 'Administratorius'], true);

    if ($action === 'archive_topic' && $canManageArchive) {
        $conn->beginTransaction();
        try {
            $sql = 'SELECT id_Tema FROM tema WHERE id_Tema = ? AND archived_at IS NULL';
            $params = [$id];
            if ($role === 'Vadovas') {
                $sql .= ' AND fk_vadovo_id = ?';
                $params[] = $uid;
            }
            $topic = query($sql . ' FOR UPDATE', $params)->fetch();
            if (!$topic) {
                throw new RuntimeException('Tema nerasta arba neturite teisės jos perkelti į archyvą.');
            }

            $sql = "SELECT id_Rezervacija FROM rezervacija
                    WHERE fk_Temaid_Tema = ? AND statusas <> 'Atsaukta' LIMIT 1";
            if (query($sql, [$id])->fetch()) {
                throw new RuntimeException('Temos perkelti į archyvą negalima, nes ji turi aktyvių rezervacijų.');
            }
            query('UPDATE tema SET archived_at = CURRENT_TIMESTAMP WHERE id_Tema = ?', [$id]);
            $conn->commit();
            return 'Tema perkelta į archyvą.';
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }
    if ($action === 'restore_topic' && $canManageArchive) {
        $sql = 'UPDATE tema SET archived_at = NULL WHERE id_Tema = ? AND archived_at IS NOT NULL';
        $params = [$id];
        if ($role === 'Vadovas') {
            $sql .= ' AND fk_vadovo_id = ?';
            $params[] = $uid;
        }
        $changed = query($sql, $params)->rowCount();
        if (!$changed) {
            throw new RuntimeException('Tema archyve nerasta arba neturite teisės jos atkurti.');
        }
        return 'Tema atkurta.';
    }
    if ($action === 'approve_topic' && $role === 'Administratorius') {
        $supervisor = filter_var(input('supervisor'), FILTER_VALIDATE_INT);
        $sql = "UPDATE tema t
                LEFT JOIN naudotojas n ON n.id_Naudotojas = ? AND n.role = 'Vadovas'
                SET t.statusas = 'Patvirtinta', t.fk_vadovo_id = COALESCE(t.fk_vadovo_id, n.id_Naudotojas)
                WHERE t.id_Tema = ? AND t.statusas = 'Pasiulyta' AND t.archived_at IS NULL
                  AND (t.fk_vadovo_id IS NOT NULL OR n.id_Naudotojas IS NOT NULL)";
        $changed = query($sql, [$supervisor ?: null, $id])->rowCount();
        if (!$changed) {
            throw new RuntimeException('Temos patvirtinti nepavyko. Patikrinkite, ar tema laukia patvirtinimo ir turi vadovą.');
        }
        return 'Tema patvirtinta. Studentai gali ją rezervuoti.';
    }
    if ($action === 'reserve' && $role === 'Studentas') {
        $conn->beginTransaction();
        query('SELECT id_Naudotojas FROM naudotojas WHERE id_Naudotojas = ? FOR UPDATE', [$uid]);
        $topic = query('SELECT * FROM tema WHERE id_Tema = ? FOR UPDATE', [$id])->fetch();

        if (!$topic || $topic['statusas'] !== 'Patvirtinta' || $topic['archived_at'] !== null || $topic['fk_vadovo_id'] === null) {
            throw new RuntimeException('Šios temos rezervuoti negalima.');
        }

        $sql = "SELECT id_Rezervacija FROM rezervacija
                WHERE fk_Naudotojasid_Naudotojas = ? AND statusas <> 'Atsaukta' LIMIT 1";
        if (query($sql, [$uid])->fetch()) {
            throw new RuntimeException('Jau turite aktyvią rezervaciją. Pirmiausia ją atšaukite.');
        }
        $used = query("SELECT COUNT(*) FROM rezervacija WHERE fk_Temaid_Tema = ? AND statusas <> 'Atsaukta'", [$id])->fetchColumn();

        if ($used >= $topic['maksStudentu']) {
            throw new RuntimeException('Šioje temoje nebėra laisvų vietų.');
        }

        $sql = "INSERT INTO rezervacija (rezervacijos_data, statusas, fk_Temaid_Tema, fk_Naudotojasid_Naudotojas)
                VALUES (CURDATE(), 'Uzrezervuota', ?, ?)
                ON DUPLICATE KEY UPDATE statusas = 'Uzrezervuota', rezervacijos_data = CURDATE()";
        query($sql, [$id, $uid]);
        $conn->commit();
        return 'Tema rezervuota. Laukiama vadovo patvirtinimo.';
    }
    if ($action === 'cancel' && $role === 'Studentas') {
        $sql = "UPDATE rezervacija SET statusas = 'Atsaukta'
                WHERE id_Rezervacija = ? AND fk_Naudotojasid_Naudotojas = ? AND statusas <> 'Atsaukta'";
        $changed = query($sql, [$id, $uid])->rowCount();
        if (!$changed) {
            throw new RuntimeException('Aktyvi rezervacija nerasta.');
        }
        return 'Rezervacija atšaukta. Galite pasirinkti kitą temą.';
    }
    if (in_array($action, ['confirm', 'reject'], true) && in_array($role, ['Vadovas', 'Administratorius'], true)) {
        $sql = "UPDATE rezervacija r JOIN tema t ON t.id_Tema = r.fk_Temaid_Tema
                SET r.statusas = ? WHERE r.id_Rezervacija = ? AND r.statusas = 'Uzrezervuota'";
        $params = [$action === 'confirm' ? 'Patvirtinta' : 'Atsaukta', $id];
        if ($role === 'Vadovas') {
            $sql .= ' AND t.fk_vadovo_id = ?';
            $params[] = $uid;
        }
        if (!query($sql, $params)->rowCount()) {
            throw new RuntimeException('Rezervacija jau apdorota arba neturite teisės jos tvarkyti.');
        }
        return $action === 'confirm' ? 'Studento rezervacija patvirtinta.' : 'Studento rezervacija atmesta. Vieta vėl laisva.';
    }
    throw new RuntimeException('Neturite teisės atlikti šios operacijos.');
}

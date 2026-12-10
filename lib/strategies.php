<?php

function quantlab_strategies_path(): string
{
    $dir = quantlab_data_dir() . DIRECTORY_SEPARATOR . 'strategies';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir . DIRECTORY_SEPARATOR . 'list.json';
}

function quantlab_strategy_venues(): array
{
    return [
        'comon' => 'Comon',
        'bybit' => 'Bybit',
        'forex' => 'Forex',
    ];
}

function quantlab_strategy_uses_yield_api(string $venue): bool
{
    return $venue === 'forex';
}

function quantlab_strategy_new_yield_token(): string
{
    do {
        $token = bin2hex(random_bytes(16));
    } while (quantlab_strategy_by_yield_token($token));
    return $token;
}

function quantlab_strategy_by_yield_token(string $token): ?array
{
    $token = trim($token);
    if ($token === '' || strlen($token) < 16) {
        return null;
    }
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        try {
            $st = $pdo->prepare('SELECT * FROM strategies WHERE yield_token = ? LIMIT 1');
            $st->execute([$token]);
            $row = $st->fetch();
            if ($row && hash_equals((string) ($row['yield_token'] ?? ''), $token)) {
                return quantlab_strategy_normalize($row);
            }
        } catch (Throwable $e) {
            // колонки ещё нет — смотрим файл
        }
    }
    foreach (quantlab_strategies_read_file() as $row) {
        $saved = (string) ($row['yield_token'] ?? '');
        if ($saved !== '' && hash_equals($saved, $token)) {
            return $row;
        }
    }
    return null;
}

function quantlab_strategy_defaults(): array
{
    $now = date('c');
    return [
        [
            'slug' => 'comon-131208',
            'venue' => 'comon',
            'status' => 'visible',
            'sort_order' => 10,
            'dot' => 'Юань · Comon',
            'eyebrow' => 'Кейс · автообновление с Comon',
            'title' => 'Юань Тренд 2-5-15',
            'lead' => 'Автоматическая стратегия по фьючерсу на юань. Работает в сторону устойчивого движения, характер умеренно-агрессивный.',
            'notes' => "Если сделка старше 5 дней и прибыль 7–10%, фиксация может быть досрочной.\nПри прибыли выше ~10% позиция обычно держится до цели 15%.\nС 01.06.2026 усилена логика тренда: меньше ложных входов в боковике.",
            'entry' => '2%',
            'stop' => '−5%',
            'target' => '+15%',
            'comon_id' => '131208',
            'instrument' => 'CNYRUB',
            'source_url' => 'https://www.comon.ru/strategies/131208/',
            'is_test' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'slug' => 'bybit-btc',
            'venue' => 'bybit',
            'status' => 'visible',
            'sort_order' => 20,
            'dot' => 'BTC · тест',
            'eyebrow' => 'Тестовый кейс · пока считаем доходность',
            'title' => 'BTC Trend · Bybit · тест',
            'lead' => 'Трендовый робот по бессрочному фьючерсу BTCUSDT на Bybit. Входит по направлению движения, режет риск и забирает профит по правилам системы.',
            'notes' => "Доходность считается по изменению баланса за каждый день, не по витрине.\nВ кривую входят закрытый результат и актуальная оценка счёта.\nСервер каждый день пишет снимок эквити и подтягивает историю сделок BTC.",
            'entry' => '',
            'stop' => '',
            'target' => '',
            'comon_id' => '',
            'instrument' => 'BTCUSDT',
            'bybit_market' => 'linear',
            'since_date' => '2026-08-31',
            'start_balance' => '',
            'source_url' => 'https://www.bybit.com/',
            'is_test' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ];
}

function quantlab_strategy_normalize(array $row): array
{
    $venue = (string) ($row['venue'] ?? 'comon');
    if (!isset(quantlab_strategy_venues()[$venue])) {
        $venue = 'comon';
    }
    $status = (($row['status'] ?? '') === 'hidden') ? 'hidden' : 'visible';
    $notes = (string) ($row['notes'] ?? '');
    return [
        'slug' => (string) ($row['slug'] ?? ''),
        'venue' => $venue,
        'status' => $status,
        'sort_order' => (int) ($row['sort_order'] ?? 0),
        'dot' => (string) ($row['dot'] ?? ''),
        'eyebrow' => (string) ($row['eyebrow'] ?? ''),
        'title' => (string) ($row['title'] ?? ''),
        'lead' => (string) ($row['lead'] ?? ''),
        'notes' => $notes,
        'entry' => (string) ($row['entry'] ?? ''),
        'stop' => (string) ($row['stop'] ?? ''),
        'target' => (string) ($row['target'] ?? ''),
        'comon_id' => preg_replace('/\D+/', '', (string) ($row['comon_id'] ?? '')),
        'instrument' => (string) ($row['instrument'] ?? ''),
        'bybit_market' => quantlab_strategy_bybit_market($row['bybit_market'] ?? ''),
        'since_date' => quantlab_strategy_since_date($row),
        'start_balance' => trim((string) ($row['start_balance'] ?? '')),
        'source_url' => (string) ($row['source_url'] ?? ''),
        'is_test' => !empty($row['is_test']) ? 1 : 0,
        'yield_token' => preg_replace('/[^a-f0-9]/', '', strtolower(trim((string) ($row['yield_token'] ?? '')))) ?? '',
        'created_at' => $row['created_at'] ?? date('c'),
        'updated_at' => $row['updated_at'] ?? date('c'),
    ];
}

function quantlab_strategy_bybit_markets(): array
{
    return [
        'linear' => 'Фьючерс',
        'spot' => 'Спот',
    ];
}

function quantlab_strategy_bybit_market($value): string
{
    $market = strtolower(trim((string) $value));
    return $market === 'spot' ? 'spot' : 'linear';
}

function quantlab_strategy_since_date(array $row): string
{
    $day = substr(trim((string) ($row['since_date'] ?? '')), 0, 10);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
        return $day;
    }
    if (($row['slug'] ?? '') === 'bybit-btc') {
        return '2026-08-31';
    }
    $created = substr((string) ($row['created_at'] ?? ''), 0, 10);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $created)) {
        return $created;
    }
    return date('Y-m-d');
}

function quantlab_bybit_config_from_row(array $row): array
{
    $symbol = strtoupper(preg_replace('/\s+/', '', (string) ($row['instrument'] ?? '')) ?: 'BTCUSDT');
    return [
        'slug' => (string) ($row['slug'] ?? 'bybit-btc'),
        'title' => (string) ($row['title'] ?? 'Bybit'),
        'symbol' => $symbol !== '' ? $symbol : 'BTCUSDT',
        'category' => quantlab_strategy_bybit_market($row['bybit_market'] ?? 'linear'),
        'since' => quantlab_strategy_since_date($row),
        'start_balance' => (float) str_replace(',', '.', (string) ($row['start_balance'] ?? '0')),
        'is_test' => !empty($row['is_test']) ? 1 : 0,
    ];
}

function quantlab_strategy_note_lines(array $row): array
{
    $lines = preg_split("/\r\n|\n|\r/", (string) ($row['notes'] ?? '')) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static function ($line) {
        return $line !== '';
    }));
}

function quantlab_strategies_sort(array $items): array
{
    usort($items, static function ($a, $b) {
        $d = ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));
        if ($d !== 0) {
            return $d;
        }
        return strcmp((string) ($a['slug'] ?? ''), (string) ($b['slug'] ?? ''));
    });
    return $items;
}

function quantlab_strategies_read_file(): array
{
    $path = quantlab_strategies_path();
    if (!is_file($path)) {
        return [];
    }
    $raw = json_decode((string) file_get_contents($path), true);
    if (!is_array($raw)) {
        return [];
    }
    $items = [];
    foreach ($raw as $row) {
        if (is_array($row) && !empty($row['slug'])) {
            $items[] = quantlab_strategy_normalize($row);
        }
    }
    return quantlab_strategies_sort($items);
}

function quantlab_strategies_write_file(array $items): void
{
    quantlab_blog_write_json(quantlab_strategies_path(), array_values($items));
}

function quantlab_strategies_seed_rows(): array
{
    $fromFile = is_file(quantlab_strategies_path()) ? quantlab_strategies_read_file() : [];
    return $fromFile ?: quantlab_strategy_defaults();
}

function quantlab_strategies_seed_if_empty(): void
{
    $rows = quantlab_strategies_seed_rows();
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        $check = $pdo->prepare('SELECT 1 FROM strategies WHERE slug = ? LIMIT 1');
        foreach ($rows as $row) {
            $row = quantlab_strategy_normalize($row);
            if ($row['slug'] === '') {
                continue;
            }
            $check->execute([$row['slug']]);
            if ($check->fetchColumn()) {
                continue;
            }
            $row['created_at'] = $row['created_at'] ?? date('c');
            $row['updated_at'] = date('c');
            quantlab_strategy_insert_row($pdo, $row);
        }
        return;
    }
    if (!is_file(quantlab_strategies_path())) {
        quantlab_strategies_write_file($rows);
    }
}

function quantlab_strategy_insert_row(PDO $pdo, array $row): void
{
    $st = $pdo->prepare(
        'INSERT INTO strategies (slug, venue, status, sort_order, dot, eyebrow, title, lead, notes, entry, stop, target, comon_id, instrument, bybit_market, since_date, start_balance, source_url, is_test, yield_token, created_at, updated_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE
            venue=VALUES(venue), status=VALUES(status), sort_order=VALUES(sort_order), dot=VALUES(dot),
            eyebrow=VALUES(eyebrow), title=VALUES(title), lead=VALUES(lead), notes=VALUES(notes),
            entry=VALUES(entry), stop=VALUES(stop), target=VALUES(target), comon_id=VALUES(comon_id),
            instrument=VALUES(instrument), bybit_market=VALUES(bybit_market), since_date=VALUES(since_date),
            start_balance=VALUES(start_balance), source_url=VALUES(source_url), is_test=VALUES(is_test),
            yield_token=VALUES(yield_token),
            updated_at=VALUES(updated_at)'
    );
    $st->execute([
        $row['slug'],
        $row['venue'],
        $row['status'],
        $row['sort_order'],
        $row['dot'],
        $row['eyebrow'],
        $row['title'],
        $row['lead'],
        $row['notes'],
        $row['entry'],
        $row['stop'],
        $row['target'],
        $row['comon_id'],
        $row['instrument'],
        $row['bybit_market'],
        $row['since_date'] !== '' ? $row['since_date'] : null,
        $row['start_balance'],
        $row['source_url'],
        $row['is_test'],
        $row['yield_token'] !== '' ? $row['yield_token'] : null,
        quantlab_dt_sql($row['created_at']) ?: date('Y-m-d H:i:s'),
        quantlab_dt_sql($row['updated_at']) ?: date('Y-m-d H:i:s'),
    ]);
}

function quantlab_strategy_write_row(array $row): void
{
    $row = quantlab_strategy_normalize($row);
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        quantlab_strategy_insert_row($pdo, $row);
        return;
    }
    $items = [];
    $found = false;
    foreach (quantlab_strategies_read_file() as $item) {
        if ($item['slug'] === $row['slug']) {
            $items[] = $row;
            $found = true;
        } else {
            $items[] = $item;
        }
    }
    if (!$found) {
        $items[] = $row;
    }
    quantlab_strategies_write_file(quantlab_strategies_sort($items));
}

function quantlab_strategy_ensure_yield_token(array $row): array
{
    if (!quantlab_strategy_uses_yield_api((string) ($row['venue'] ?? ''))) {
        return $row;
    }
    if (trim((string) ($row['yield_token'] ?? '')) !== '') {
        return $row;
    }
    $row['yield_token'] = quantlab_strategy_new_yield_token();
    $row['updated_at'] = date('c');
    quantlab_strategy_write_row($row);
    return quantlab_strategy_normalize($row);
}

function quantlab_strategies_all(): array
{
    quantlab_strategies_seed_if_empty();
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        $rows = $pdo->query('SELECT * FROM strategies ORDER BY sort_order ASC, slug ASC')->fetchAll();
        return array_map('quantlab_strategy_normalize', $rows ?: []);
    }
    return quantlab_strategies_read_file();
}

function quantlab_strategies_visible(): array
{
    return array_values(array_filter(quantlab_strategies_all(), static function ($row) {
        return ($row['status'] ?? '') === 'visible';
    }));
}

function quantlab_mcp_families(): array
{
    return [
        [
            'id' => 'trend',
            'title' => 'Трендовая',
            'idea' => 'Сделка в сторону уже идущего движения. Робот входит, когда тренд подтверждён, и выходит, когда движение сломалось или достигнута цель.',
            'indicators' => 'yes',
            'indicator_list' => ['Скользящие средние SMA и EMA', 'ADX', 'Supertrend', 'Канал Дончиана', 'MACD как фильтр направления'],
            'fits' => 'Инструмент, который долго идёт в одну сторону.',
            'fails' => 'Боковик: трендовый вход часто оказывается ложным.',
            'robot' => 'Чем подтверждают тренд, где стоп и что считается сломом движения.',
            'edge' => 'Чаще всего первый выбор для робота: на длинном движении стоп записывается одним правилом.',
        ],
        [
            'id' => 'grid',
            'title' => 'Сеточная',
            'idea' => 'Ордера стоят лесенкой выше и ниже цены. В диапазоне сетка забирает разницу между соседними уровнями.',
            'indicators' => 'optional',
            'indicator_list' => ['Шаг часто задают ценой, без индикатора', 'ATR иногда задаёт ширину шага'],
            'fits' => 'Инструмент, который ходит в коридоре.',
            'fails' => 'Сильный тренд в одну сторону копит позицию и требует маржи.',
            'robot' => 'Шаг, число уровней, потолок объёма и правило, если цена вышла за край сетки.',
            'edge' => 'Эффективна только в коридоре и только с потолком объёма. В тренде слабее трендовой.',
        ],
        [
            'id' => 'mean-reversion',
            'title' => 'Возврат к среднему',
            'idea' => 'Цена ушла далеко от своей середины, стратегия ждёт возврата. Это не ставка на продолжение движения.',
            'indicators' => 'yes',
            'indicator_list' => ['Полосы Боллинджера', 'RSI', 'Отклонение от скользящей средней', 'Отклонение от VWAP'],
            'fits' => 'Инструмент, который после выброса часто возвращается к середине.',
            'fails' => 'Настоящий тренд: «далеко» может стать ещё дальше.',
            'robot' => 'Чем измеряют отклонение, куда ставят возврат и где стоп, если возврата нет.',
            'edge' => 'Сильнее тренда в боковике, если выброс измерен и возврат ограничен стопом.',
        ],
        [
            'id' => 'breakout',
            'title' => 'Пробой',
            'idea' => 'Вход, когда цена выходит за границу диапазона: максимум, минимум или заранее заданный уровень.',
            'indicators' => 'optional',
            'indicator_list' => ['Границу можно взять с графика, без индикатора', 'Канал Дончиана', 'Объём как подтверждение пробоя'],
            'fits' => 'Выход из долгого сжатия.',
            'fails' => 'Ложный пробой: цена возвращается внутрь диапазона.',
            'robot' => 'Где граница, нужно ли подтверждение и куда ставить стоп за уровень.',
            'edge' => 'Сильнее сетки на выходе из сжатия. Слабее, если ложный пробой не закрывается сразу.',
        ],
        [
            'id' => 'momentum',
            'title' => 'Импульсная',
            'idea' => 'Вход в сторону короткого ускорения. Это ближе к скорости цены, чем к длинному тренду.',
            'indicators' => 'yes',
            'indicator_list' => ['ROC', 'RSI', 'Сравнение силы нескольких инструментов'],
            'fits' => 'Короткое движение с явным ускорением.',
            'fails' => 'Импульс гаснет сразу после входа.',
            'robot' => 'Чем меряют ускорение и как быстро закрывать сделку.',
            'edge' => 'Уже трендовой: сделка короткая, комиссия чаще съедает край.',
        ],
        [
            'id' => 'levels',
            'title' => 'От уровней',
            'idea' => 'Покупка у поддержки и продажа у сопротивления. Уровень — это цена, а не формула индикатора.',
            'indicators' => 'optional',
            'indicator_list' => ['Уровни задают ценой', 'Индикатор может только подсказать зону, если так записано в правиле'],
            'fits' => 'Инструмент, который несколько раз останавливался на одной цене.',
            'fails' => 'Пробой уровня: поддержка становится местом, где позиция растёт против движения.',
            'robot' => 'Как находят уровень, что делать при отбое и что делать при пробое.',
            'edge' => 'Дополнение к тренду или возврату. Отдельный класс часто ломается на пробое уровня.',
        ],
        [
            'id' => 'arbitrage',
            'title' => 'Арбитраж и спред',
            'idea' => 'Две связанные позиции в разные стороны. Ставка на разницу между ними, а не на курс одного актива.',
            'indicators' => 'no',
            'indicator_list' => ['Считают разницу цен двух инструментов', 'Иногда смотрят, насколько спред отошёл от своей середины'],
            'fits' => 'Пара контрактов или площадок, у которых цены обычно ходят рядом.',
            'fails' => 'Разница может не сойтись. Маржа и комиссии остаются на обеих ногах.',
            'robot' => 'Какие две ноги, в каком соотношении, когда закрывать спред и какой потолок объёма.',
            'edge' => 'Сильнее направленной ставки, когда есть две связанные ноги: робот не ставит на курс.',
        ],
        [
            'id' => 'averaging',
            'title' => 'Усреднение',
            'idea' => 'После движения против позиции робот добавляет объём. Класс существует, но одна длинная серия против счёта может забрать депозит.',
            'indicators' => 'optional',
            'indicator_list' => ['Добавка часто идёт по шагу цены, без индикатора', 'Индикатор может запретить новую докупку'],
            'fits' => 'Только если заранее записан потолок объёма и правило остановки.',
            'fails' => 'Тренд против позиции без лимита объёма.',
            'robot' => 'Шаг докупки, максимальный объём и условие, после которого новые ордера запрещены.',
            'edge' => 'В список эффективных не входит. Без потолка объёма увеличивает убыток.',
        ],
    ];
}

function quantlab_mcp_effectiveness(): array
{
    return [
        'note' => 'Самой эффективной стратегии на все рынки нет. Класс сильнее там, где его режим совпал с инструментом и убыток заранее ограничен.',
        'picks' => [
            [
                'id' => 'trend',
                'place' => 'Первый выбор',
                'why' => 'На длинном движении тренд обычно устойчивее сетки и импульса: вход по направлению, выход по слому, убыток режет стоп.',
            ],
            [
                'id' => 'mean-reversion',
                'place' => 'Сильнее в боковике',
                'why' => 'Когда цена возвращается к середине, возврат эффективнее тренда. Без стопа «возврата не будет» класс слабый.',
            ],
            [
                'id' => 'arbitrage',
                'place' => 'Сильнее ставки на курс',
                'why' => 'Если есть две связанные ноги, арбитраж эффективнее направленной сделки: зарабатывают на разнице, а не на том, куда пойдёт один инструмент.',
            ],
        ],
        'narrow' => 'Сеточная стратегия эффективна в коридоре и только с потолком объёма. Пробой эффективен на выходе из сжатия, если ложный выход закрывается сразу. Импульс и торговля от уровней уже этих классов: комиссия и ложное касание съедают край.',
        'skip' => 'Усреднение в список эффективных не входит. Без жёсткого потолка объёма оно увеличивает убыток.',
    ];
}

function quantlab_mcp_document(): array
{
    $site = function_exists('quantlab_site_url') ? rtrim(quantlab_site_url(), '/') : 'https://amquantlab.ru';
    return [
        'name' => 'AM QuantLab MCP',
        'language' => 'ru',
        'site' => $site . '/',
        'page' => $site . '/mcp/',
        'machine' => $site . '/mcp.json',
        'purpose' => 'Контекст для ИИ: какие бывают торговые стратегии, где используют индикаторы и какой класс обычно эффективнее в своём режиме. Это справочник классов, не список счетов лаборатории и не обещание дохода.',
        'indicator' => 'Индикатор считает число из цены, объёма или времени. Сам по себе он не стратегия. Стратегия — это вход, выход, объём и правило, когда робот молчит.',
        'effectiveness' => quantlab_mcp_effectiveness(),
        'limits' => [
            'Не обещать доход и не подставлять проценты входа, стопа и цели, которых нет в задаче.',
            'Не выдавать класс стратегии за результат конкретного счёта.',
            'Не писать код робота, пока не заполнены поля шаблона.',
            'Усреднение описывать вместе с потолком объёма. Без потолка этот класс для робота не записывать.',
        ],
        'strategy_template' => [
            'family' => 'trend | grid | mean-reversion | breakout | momentum | levels | arbitrage | averaging',
            'title' => '',
            'venue' => '',
            'instrument' => '',
            'indicators' => '',
            'entry' => '',
            'stop' => '',
            'target' => '',
            'when_flat' => '',
            'size' => '',
            'does_not' => '',
        ],
        'families' => quantlab_mcp_families(),
    ];
}

function quantlab_strategy_load(string $slug): ?array
{
    foreach (quantlab_strategies_all() as $row) {
        if ($row['slug'] === $slug) {
            return $row;
        }
    }
    return null;
}

function quantlab_strategy_unique_slug(string $slug, ?string $ignore = null): string
{
    $base = quantlab_slugify($slug);
    if ($base === '') {
        $base = 'strategy';
    }
    $try = $base;
    $n = 2;
    while (true) {
        $taken = quantlab_strategy_load($try);
        if (!$taken || $try === $ignore) {
            return $try;
        }
        $try = $base . '-' . $n;
        $n++;
    }
}

function quantlab_strategy_save(array $input, ?string $currentSlug = null): array
{
    $title = trim((string) ($input['title'] ?? ''));
    if ($title === '') {
        throw new InvalidArgumentException('Укажите название');
    }
    $venue = (string) ($input['venue'] ?? 'comon');
    if (!isset(quantlab_strategy_venues()[$venue])) {
        throw new InvalidArgumentException('Площадка: Comon, Bybit или Forex');
    }
    $comonId = preg_replace('/\D+/', '', (string) ($input['comon_id'] ?? ''));
    if ($venue === 'comon' && $comonId === '') {
        throw new InvalidArgumentException('Для Comon нужен ID стратегии, например 131208');
    }
    $instrument = strtoupper(preg_replace('/\s+/', '', trim((string) ($input['instrument'] ?? ''))));
    if ($venue === 'bybit' && $instrument === '') {
        throw new InvalidArgumentException('Для Bybit укажите инструмент, например BTCUSDT');
    }
    if ($venue === 'forex' && $instrument === '') {
        throw new InvalidArgumentException('Для Forex укажите инструмент, например EURUSD');
    }

    $slugSource = trim((string) ($input['slug'] ?? ''));
    if ($slugSource === '') {
        if ($venue === 'comon') {
            $slugSource = 'comon-' . $comonId;
        } elseif ($venue === 'forex') {
            $slugSource = 'forex-' . $instrument;
        } else {
            $slugSource = $title;
        }
    }
    $slug = quantlab_strategy_unique_slug($slugSource, $currentSlug);
    if (!quantlab_is_slug($slug)) {
        throw new InvalidArgumentException('Слаг только латиница, цифры и дефис');
    }

    $existing = $currentSlug ? quantlab_strategy_load($currentSlug) : null;
    $now = date('c');
    $row = quantlab_strategy_normalize([
        'slug' => $slug,
        'venue' => $venue,
        'status' => !empty($input['visible']) ? 'visible' : 'hidden',
        'sort_order' => (int) ($input['sort_order'] ?? ($existing['sort_order'] ?? time())),
        'dot' => trim((string) ($input['dot'] ?? '')) ?: $title,
        'eyebrow' => trim((string) ($input['eyebrow'] ?? '')),
        'title' => $title,
        'lead' => trim((string) ($input['lead'] ?? '')),
        'notes' => (string) ($input['notes'] ?? ''),
        'entry' => trim((string) ($input['entry'] ?? '')),
        'stop' => trim((string) ($input['stop'] ?? '')),
        'target' => trim((string) ($input['target'] ?? '')),
        'comon_id' => $comonId,
        'instrument' => $instrument !== '' ? $instrument : trim((string) ($input['instrument'] ?? '')),
        'bybit_market' => $input['bybit_market'] ?? 'linear',
        'since_date' => trim((string) ($input['since_date'] ?? '')) ?: ($existing['since_date'] ?? ($venue === 'bybit' ? date('Y-m-d') : '')),
        'start_balance' => trim((string) ($input['start_balance'] ?? '')),
        'source_url' => trim((string) ($input['source_url'] ?? '')),
        'is_test' => !empty($input['is_test']) ? 1 : 0,
        'yield_token' => $existing['yield_token'] ?? '',
        'created_at' => $existing['created_at'] ?? $now,
        'updated_at' => $now,
    ]);
    if (quantlab_strategy_uses_yield_api($venue) && ($row['yield_token'] ?? '') === '') {
        $row['yield_token'] = quantlab_strategy_new_yield_token();
    }

    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        if ($currentSlug && $currentSlug !== $slug) {
            $pdo->prepare('DELETE FROM strategies WHERE slug = ?')->execute([$currentSlug]);
        }
        quantlab_strategy_insert_row($pdo, $row);
    } else {
        $items = quantlab_strategies_read_file();
        $items = array_values(array_filter($items, static function ($item) use ($currentSlug, $slug) {
            return $item['slug'] !== $currentSlug && $item['slug'] !== $slug;
        }));
        $items[] = $row;
        quantlab_strategies_write_file(quantlab_strategies_sort($items));
    }
    return $row;
}

function quantlab_strategy_delete(string $slug): void
{
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        $pdo->prepare('DELETE FROM strategies WHERE slug = ?')->execute([$slug]);
        return;
    }
    $items = array_values(array_filter(quantlab_strategies_read_file(), static function ($item) use ($slug) {
        return $item['slug'] !== $slug;
    }));
    quantlab_strategies_write_file($items);
}

function quantlab_strategy_set_status(string $slug, string $status): void
{
    $row = quantlab_strategy_load($slug);
    if (!$row) {
        return;
    }
    $row['status'] = $status === 'hidden' ? 'hidden' : 'visible';
    $row['updated_at'] = date('c');
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        $pdo->prepare('UPDATE strategies SET status = ?, updated_at = ? WHERE slug = ?')->execute([
            $row['status'],
            date('Y-m-d H:i:s'),
            $slug,
        ]);
        return;
    }
    $items = [];
    foreach (quantlab_strategies_read_file() as $item) {
        $items[] = $item['slug'] === $slug ? $row : $item;
    }
    quantlab_strategies_write_file($items);
}

function quantlab_strategy_move(string $slug, string $dir): void
{
    $items = quantlab_strategies_all();
    $index = null;
    foreach ($items as $i => $item) {
        if ($item['slug'] === $slug) {
            $index = $i;
            break;
        }
    }
    if ($index === null) {
        return;
    }
    $swap = $dir === 'up' ? $index - 1 : $index + 1;
    if (!isset($items[$swap])) {
        return;
    }
    $tmp = $items[$index]['sort_order'];
    $items[$index]['sort_order'] = $items[$swap]['sort_order'];
    $items[$swap]['sort_order'] = $tmp;
    if ($items[$index]['sort_order'] === $items[$swap]['sort_order']) {
        $items[$index]['sort_order'] = $index * 10;
        $items[$swap]['sort_order'] = $swap * 10;
    }
    $pdo = function_exists('quantlab_db') ? quantlab_db() : null;
    if ($pdo) {
        $st = $pdo->prepare('UPDATE strategies SET sort_order = ?, updated_at = ? WHERE slug = ?');
        $now = date('Y-m-d H:i:s');
        $st->execute([$items[$index]['sort_order'], $now, $items[$index]['slug']]);
        $st->execute([$items[$swap]['sort_order'], $now, $items[$swap]['slug']]);
        return;
    }
    quantlab_strategies_write_file($items);
}

function quantlab_first_visible_comon(): ?array
{
    foreach (quantlab_strategies_visible() as $row) {
        if ($row['venue'] === 'comon') {
            return $row;
        }
    }
    return null;
}

function quantlab_render_case_slide(array $row, bool $hero = false): void
{
    $slug = (string) $row['slug'];
    $venue = (string) $row['venue'];
    $notes = quantlab_strategy_note_lines($row);
    $url = (string) ($row['source_url'] ?? '');
    $host = $url !== '' ? (preg_replace('#^https?://(www\.)?#', '', $url) ?: $url) : '';
    $host = rtrim((string) $host, '/');
    if ($venue === 'bybit') {
        quantlab_render_bybit_slide($row, $notes, $url, $host);
        return;
    }
    if ($venue === 'forex') {
        quantlab_render_forex_slide($row, $notes, $url, $host, $hero);
        return;
    }
    quantlab_render_comon_slide($row, $notes, $url, $host, $hero);
}

function quantlab_render_comon_slide(array $row, array $notes, string $url, string $host, bool $hero): void
{
    $id = quantlab_h($row['slug']);
    ?>
              <article class="case-slide" id="slide-<?= $id ?>" data-venue="comon" data-slug="<?= $id ?>" data-comon-id="<?= quantlab_h($row['comon_id']) ?>"<?= $hero ? ' data-hero="1"' : '' ?>>
          <div class="section-head case-head">
            <div>
              <p class="eyebrow"><?= quantlab_h($row['eyebrow'] ?: 'Кейс · Comon') ?></p>
              <h2 class="js-title"><?= quantlab_h($row['title']) ?></h2>
              <p class="case-meta">
                Запуск
                <span class="js-start">—</span> · источник
                <?php if ($url !== ''): ?>
                  <a class="js-link" href="<?= quantlab_h($url) ?>" target="_blank" rel="noopener"><?= quantlab_h($host) ?></a>
                <?php else: ?>
                  <a class="js-link" href="https://www.comon.ru/strategies/<?= quantlab_h($row['comon_id']) ?>/" target="_blank" rel="noopener">comon.ru</a>
                <?php endif; ?>
              </p>
            </div>
            <button class="parsed-stamp js-stamp" type="button" title="Обновить с Comon">Обновить с Comon</button>
          </div>
          <div class="metrics js-metrics"></div>
          <div class="chart-wrap glass">
            <div class="chart-toolbar">
              <div>
                <h3>Кривая доходности</h3>
                <p>Накопленный результат публичной стратегии, %</p>
              </div>
              <div class="pills js-pills" role="tablist" aria-label="Период графика">
                <button type="button" class="pill is-active" data-range="all">Всё время</button>
                <button type="button" class="pill" data-range="90">90 дней</button>
                <button type="button" class="pill" data-range="30">30 дней</button>
              </div>
            </div>
            <div class="chart-stage">
              <canvas class="js-chart"></canvas>
              <div class="chart-tip js-tip" hidden></div>
            </div>
          </div>
          <div class="case-grid">
            <article class="glass pad">
              <h3>Логика робота</h3>
              <?php if ($row['lead'] !== ''): ?><p><?= quantlab_h($row['lead']) ?></p><?php endif; ?>
              <?php if ($row['entry'] !== '' || $row['stop'] !== '' || $row['target'] !== ''): ?>
              <div class="rule-row">
                <div><span>Вход</span><strong><?= quantlab_h($row['entry'] ?: '—') ?></strong><em>от депозита</em></div>
                <div><span>Стоп</span><strong class="neg"><?= quantlab_h($row['stop'] ?: '—') ?></strong><em>от депозита</em></div>
                <div><span>Цель</span><strong class="pos"><?= quantlab_h($row['target'] ?: '—') ?></strong><em>от депозита</em></div>
              </div>
              <?php endif; ?>
              <?php if ($notes): ?>
              <ul class="fine-list">
                <?php foreach ($notes as $line): ?><li><?= quantlab_h($line) ?></li><?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </article>
            <article class="glass pad">
              <h3>Состав и доступ</h3>
              <div class="bars js-bars"></div>
              <dl class="spec">
                <div><dt>Профиль риска</dt><dd class="js-risk">—</dd></div>
                <div><dt>Категория</dt><dd class="js-cat">—</dd></div>
                <div><dt>Тариф</dt><dd class="js-tariff">—</dd></div>
                <div><dt>Лимит стратегии</dt><dd class="js-limit">—</dd></div>
                <div><dt>ИТА</dt><dd class="js-ita">—</dd></div>
                <div><dt>Позиция сейчас</dt><dd class="js-position">—</dd></div>
              </dl>
            </article>
          </div>
              </article>
    <?php
}

function quantlab_render_bybit_slide(array $row, array $notes, string $url, string $host): void
{
    $id = quantlab_h($row['slug']);
    $instrument = $row['instrument'] !== '' ? $row['instrument'] : 'BTCUSDT';
    $market = quantlab_strategy_bybit_market($row['bybit_market'] ?? 'linear');
    $marketLabel = quantlab_strategy_bybit_markets()[$market] ?? 'Фьючерс';
    $since = quantlab_strategy_since_date($row);
    $sinceText = date('d.m.Y', strtotime($since) ?: time());
    ?>
              <article class="case-slide" id="slide-<?= $id ?>" data-venue="bybit" data-slug="<?= $id ?>" data-instrument="<?= quantlab_h($instrument) ?>" data-market="<?= quantlab_h($market) ?>" data-since="<?= quantlab_h($since) ?>">
          <div class="section-head case-head">
            <div>
              <p class="eyebrow"><?= quantlab_h($row['eyebrow'] ?: 'Кейс · Bybit') ?></p>
              <h2 class="js-title"><?= quantlab_h($row['title']) ?></h2>
              <p class="case-meta">
                <?= !empty($row['is_test']) ? 'Тестовый контур' : 'Боевой контур' ?>
                · <?= quantlab_h($marketLabel) ?>
                <?= quantlab_h($instrument) ?>
                · с <?= quantlab_h($sinceText) ?>
                <?php if ($url !== ''): ?>
                  · <a href="<?= quantlab_h($url) ?>" target="_blank" rel="noopener"><?= quantlab_h($host) ?></a>
                <?php endif; ?>
              </p>
            </div>
            <button class="parsed-stamp js-stamp" type="button" title="Обновить с Bybit">Обновить с Bybit</button>
          </div>
          <div class="metrics js-metrics"></div>
          <div class="chart-wrap glass">
            <div class="chart-toolbar">
              <div>
                <h3>Кривая баланса</h3>
                <p>Доходность с <?= quantlab_h($sinceText) ?>, <?= quantlab_h($marketLabel) ?> <?= quantlab_h($instrument) ?></p>
              </div>
              <div class="pills js-pills" role="tablist" aria-label="Период графика Bybit">
                <button type="button" class="pill is-active" data-range="all">Всё время</button>
                <button type="button" class="pill" data-range="90">90 дней</button>
                <button type="button" class="pill" data-range="30">30 дней</button>
              </div>
            </div>
            <div class="chart-stage">
              <canvas class="js-chart"></canvas>
              <div class="chart-tip js-tip" hidden></div>
            </div>
          </div>
          <div class="case-grid">
            <article class="glass pad">
              <h3>Логика робота</h3>
              <?php if ($row['lead'] !== ''): ?><p><?= quantlab_h($row['lead']) ?></p><?php endif; ?>
              <div class="rule-row">
                <div><span>Площадка</span><strong>Bybit</strong><em>Unified API</em></div>
                <div><span>Инструмент</span><strong><?= quantlab_h($instrument) ?></strong><em><?= quantlab_h($marketLabel) ?></em></div>
                <div><span>Счёт</span><strong class="js-equity">—</strong><em>текущий баланс</em></div>
              </div>
              <?php if ($notes): ?>
              <ul class="fine-list">
                <?php foreach ($notes as $line): ?><li><?= quantlab_h($line) ?></li><?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </article>
            <article class="glass pad">
              <h3>Счёт и позиция</h3>
              <div class="bars js-bars"></div>
              <dl class="spec">
                <div><dt>Площадка</dt><dd>Bybit Unified</dd></div>
                <div><dt>Инструмент</dt><dd><?= quantlab_h($instrument) ?></dd></div>
                <div><dt>Позиция</dt><dd class="js-position">—</dd></div>
                <div><dt>Средняя</dt><dd class="js-avg">—</dd></div>
                <div><dt>Нереализ. PnL</dt><dd class="js-upl">—</dd></div>
                <div><dt>Доступно</dt><dd class="js-free">—</dd></div>
              </dl>
            </article>
          </div>
              </article>
    <?php
}

function quantlab_render_forex_slide(array $row, array $notes, string $url, string $host, bool $hero = false): void
{
    $id = quantlab_h($row['slug']);
    $instrument = $row['instrument'] !== '' ? $row['instrument'] : 'EURUSD';
    ?>
              <article class="case-slide" id="slide-<?= $id ?>" data-venue="forex" data-slug="<?= $id ?>" data-instrument="<?= quantlab_h($instrument) ?>"<?= $hero ? ' data-hero="1"' : '' ?>>
          <div class="section-head case-head">
            <div>
              <p class="eyebrow"><?= quantlab_h($row['eyebrow'] ?: 'Кейс · Forex') ?></p>
              <h2 class="js-title"><?= quantlab_h($row['title']) ?></h2>
              <p class="case-meta">
                <?= !empty($row['is_test']) ? 'Тестовый контур' : 'Боевой контур' ?>
                · Forex
                <?= quantlab_h($instrument) ?>
                <?php if ($url !== ''): ?>
                  · <a href="<?= quantlab_h($url) ?>" target="_blank" rel="noopener"><?= quantlab_h($host) ?></a>
                <?php endif; ?>
              </p>
            </div>
            <button class="parsed-stamp js-stamp" type="button" title="Обновить с робота">Обновить с робота</button>
          </div>
          <div class="metrics js-metrics"></div>
          <div class="chart-wrap glass">
            <div class="chart-toolbar">
              <div>
                <h3>Кривая доходности</h3>
                <p>Точки, которые присылает этот робот, %</p>
              </div>
              <div class="pills js-pills" role="tablist" aria-label="Период графика Forex">
                <button type="button" class="pill is-active" data-range="all">Всё время</button>
                <button type="button" class="pill" data-range="90">90 дней</button>
                <button type="button" class="pill" data-range="30">30 дней</button>
              </div>
            </div>
            <div class="chart-stage">
              <canvas class="js-chart"></canvas>
              <div class="chart-tip js-tip" hidden></div>
            </div>
          </div>
          <div class="case-grid">
            <article class="glass pad">
              <h3>Логика робота</h3>
              <?php if ($row['lead'] !== ''): ?><p><?= quantlab_h($row['lead']) ?></p><?php endif; ?>
              <?php if ($row['entry'] !== '' || $row['stop'] !== '' || $row['target'] !== ''): ?>
              <div class="rule-row">
                <div><span>Вход</span><strong><?= quantlab_h($row['entry'] ?: '—') ?></strong><em>от депозита</em></div>
                <div><span>Стоп</span><strong class="neg"><?= quantlab_h($row['stop'] ?: '—') ?></strong><em>от депозита</em></div>
                <div><span>Цель</span><strong class="pos"><?= quantlab_h($row['target'] ?: '—') ?></strong><em>от депозита</em></div>
              </div>
              <?php endif; ?>
              <?php if ($notes): ?>
              <ul class="fine-list">
                <?php foreach ($notes as $line): ?><li><?= quantlab_h($line) ?></li><?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </article>
            <article class="glass pad">
              <h3>Счёт и доступ</h3>
              <div class="bars js-bars"></div>
              <dl class="spec">
                <div><dt>Площадка</dt><dd>Forex</dd></div>
                <div><dt>Инструмент</dt><dd><?= quantlab_h($instrument) ?></dd></div>
                <div><dt>Equity</dt><dd class="js-equity">—</dd></div>
                <div><dt>Balance</dt><dd class="js-balance">—</dd></div>
                <div><dt>Робот</dt><dd class="js-running">—</dd></div>
                <div><dt>Обновлено</dt><dd class="js-updated">—</dd></div>
              </dl>
            </article>
          </div>
              </article>
    <?php
}

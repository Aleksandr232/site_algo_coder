<?php

declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'init.php';

$canonical = quantlab_enforce_canonical('mcp');
$doc = quantlab_mcp_document();
$jsonUrl = quantlab_abs_url('/mcp.json');
$indicatorLabel = [
    'yes' => 'Индикаторы обычно нужны',
    'optional' => 'Индикатор не обязателен',
    'no' => 'Классический индикатор не нужен',
];
$extra = '<link rel="alternate" type="application/json" href="' . quantlab_h($jsonUrl) . '" />' . "\n"
    . quantlab_json_ld([
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'MCP для ИИ: виды торговых стратегий',
        'description' => 'Справочник классов стратегий для языковой модели: тренд, сетка, возврат к среднему, пробой, импульс, уровни и арбитраж.',
        'inLanguage' => 'ru-RU',
        'url' => $canonical,
        'isPartOf' => ['@id' => quantlab_org_id()],
    ]);

quantlab_render_start([
    'title' => 'MCP для ИИ: виды торговых стратегий — AM QuantLab',
    'description' => 'Какие бывают торговые стратегии: тренд, сетка, возврат к среднему, пробой и арбитраж. Где нужен индикатор, а где уровни цены. Это не обещание дохода.',
    'keywords' => 'торговые стратегии, трендовая стратегия, сеточная стратегия, индикаторы, rsi, скользящая средняя, арбитраж',
    'canonical' => $canonical,
    'active' => '',
    'body_class' => 'page-inner',
    'extra_head' => $extra,
]);
?>
      <div class="container">
        <?= quantlab_render_crumbs([
            ['name' => 'Главная', 'path' => '/'],
            ['name' => 'MCP для ИИ', 'path' => '/mcp/'],
        ]) ?>
        <p class="eyebrow">Контекст для модели</p>
        <h1>Какие бывают торговые стратегии</h1>
        <p class="lead">Справочник классов для ИИ: тренд, сетка, возврат к среднему, пробой, импульс, уровни, арбитраж и усреднение. Это не список счетов лаборатории. Машиночитаемая копия: <a href="/mcp.json">mcp.json</a>.</p>

        <div class="prose">
          <h2>Индикатор и стратегия</h2>
          <p><?= quantlab_h((string) $doc['indicator']) ?></p>
          <p>Один и тот же индикатор встречается в разных классах. Скользящая средняя в трендовой стратегии показывает направление, а в стратегии возврата — середину, от которой цена ушла. Смысл задаёт правило, а не название линии на графике.</p>
          <h2>Что обычно эффективнее</h2>
          <p><?= quantlab_h((string) $doc['effectiveness']['note']) ?></p>
        </div>
        <?php
        $byId = [];
        foreach ($doc['families'] as $family) {
            $byId[$family['id']] = $family;
        }
        foreach ($doc['effectiveness']['picks'] as $pick):
            $family = $byId[$pick['id']] ?? null;
            if (!$family) {
                continue;
            }
        ?>
          <article class="glass pad" style="margin-bottom:16px">
            <p class="eyebrow"><?= quantlab_h((string) $pick['place']) ?></p>
            <h3><?= quantlab_h((string) $family['title']) ?></h3>
            <p><?= quantlab_h((string) $pick['why']) ?></p>
          </article>
        <?php endforeach; ?>
        <div class="prose">
          <p><?= quantlab_h((string) $doc['effectiveness']['narrow']) ?></p>
          <p><?= quantlab_h((string) $doc['effectiveness']['skip']) ?></p>
        </div>

        <h2>Классы</h2>
        <?php foreach ($doc['families'] as $item): ?>
          <article class="glass pad" style="margin-bottom:16px">
            <p class="eyebrow"><?= quantlab_h($indicatorLabel[$item['indicators']] ?? '') ?></p>
            <h3><?= quantlab_h((string) $item['title']) ?></h3>
            <p><?= quantlab_h((string) $item['idea']) ?></p>
            <ul>
              <?php foreach ($item['indicator_list'] as $line): ?>
                <li><?= quantlab_h((string) $line) ?></li>
              <?php endforeach; ?>
            </ul>
            <p><strong>Насколько эффективна.</strong> <?= quantlab_h((string) $item['edge']) ?></p>
            <p><strong>Где уместна.</strong> <?= quantlab_h((string) $item['fits']) ?></p>
            <p><strong>Где ломается.</strong> <?= quantlab_h((string) $item['fails']) ?></p>
            <p><strong>Что записать роботу.</strong> <?= quantlab_h((string) $item['robot']) ?></p>
          </article>
        <?php endforeach; ?>

        <div class="prose">
          <h2>Что ИИ должен спросить, прежде чем писать робота</h2>
          <ul>
            <li>Класс стратегии.</li>
            <li>Площадка и инструмент.</li>
            <li>Какие индикаторы или уровни входят в правило. Если их нет, так и записать.</li>
            <li>Вход, стоп и цель.</li>
            <li>Когда робот молчит.</li>
            <li>Объём и его потолок.</li>
            <li>Чего стратегия не делает.</li>
          </ul>
          <p>Пустое поле нельзя заполнять типичным значением. Класс сам по себе не говорит, какой процент входа и стопа ставить.</p>
        </div>
      </div>
<?php
quantlab_render_end();

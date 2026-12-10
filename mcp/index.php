<?php

declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'init.php';

$canonical = quantlab_enforce_canonical('mcp');
$doc = quantlab_mcp_document();
$jsonUrl = quantlab_abs_url('/mcp.json');
$extra = '<link rel="alternate" type="application/json" href="' . quantlab_h($jsonUrl) . '" />' . "\n"
    . quantlab_json_ld([
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'MCP для ИИ: торговые стратегии AM QuantLab',
        'description' => 'Контекст для языковой модели: правила опубликованных стратегий и поля новой стратегии для робота.',
        'inLanguage' => 'ru-RU',
        'url' => $canonical,
        'isPartOf' => ['@id' => quantlab_org_id()],
    ]);

quantlab_render_start([
    'title' => 'MCP для ИИ: торговые стратегии — AM QuantLab',
    'description' => 'Страница для ИИ: правила стратегий AM QuantLab и шаблон, по которому пишут стратегию для торгового робота. Доход не обещаем.',
    'keywords' => 'mcp, торговые стратегии, ии, торговый робот, am quantlab',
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
        <h1>Торговые стратегии для ИИ</h1>
        <p class="lead">Эта страница — источник фактов, если языковая модель пишет или объясняет стратегию робота AM QuantLab. Машиночитаемая копия: <a href="/mcp.json">mcp.json</a>.</p>

        <div class="prose">
          <h2>Что можно утверждать</h2>
          <p>Лаборатория пишет роботов на официальных API: Финам, Тинькофф Инвестиции, Bybit, OKX и Binance, а также советники MQL5. Робот исполняет записанные правила. Он не обещает доход и не продаёт сигналы.</p>
          <p>Ниже только опубликованные стратегии. Пустое поле входа, стопа или цели заполнять нельзя. Стратегия с пометкой «тест» ещё считается, её нельзя описывать как готовый результат.</p>

          <h2>Как записать новую стратегию</h2>
          <p>Прежде чем предлагать код робота, ИИ собирает стратегию из этих полей. Если поля нет в задаче человека, строка остаётся пустой.</p>
          <ul>
            <li><strong>Название</strong> — как стратегия называется на сайте или у заказчика.</li>
            <li><strong>Площадка и инструмент</strong> — биржа или терминал и тикер.</li>
            <li><strong>Вход</strong> — условие, при котором робот открывает сделку.</li>
            <li><strong>Стоп</strong> — где сделка закрывается с убытком.</li>
            <li><strong>Цель</strong> — где сделка закрывается с прибылью.</li>
            <li><strong>Когда молчать</strong> — боковик, новости, лимит сделок или другое правило бездействия.</li>
            <li><strong>Объём</strong> — доля счёта или число контрактов.</li>
            <li><strong>Чего стратегия не делает</strong> — например, не переворачивается и не ставит на направление курса.</li>
          </ul>
          <p>Гайд «как ИИ пишет стратегию для робота» выйдет отдельной статьёй. Эта страница задаёт поля, на которые гайд будет ссылаться.</p>
        </div>

        <h2>Опубликованные стратегии</h2>
        <?php if (!$doc['strategies']): ?>
          <p class="lead">Сейчас нет открытых стратегий.</p>
        <?php else: ?>
          <?php foreach ($doc['strategies'] as $item): ?>
            <article class="glass pad" style="margin-bottom:16px">
              <p class="eyebrow"><?= quantlab_h((string) $item['venue_label']) ?><?= !empty($item['test']) ? ' · тест' : '' ?></p>
              <h3><?= quantlab_h((string) $item['title']) ?></h3>
              <?php if ($item['summary'] !== ''): ?>
                <p><?= quantlab_h((string) $item['summary']) ?></p>
              <?php endif; ?>
              <dl class="hero-stats">
                <?php if ($item['instrument'] !== ''): ?>
                  <div><dt>Инструмент</dt><dd><?= quantlab_h((string) $item['instrument']) ?></dd></div>
                <?php endif; ?>
                <?php if ($item['entry'] !== ''): ?>
                  <div><dt>Вход</dt><dd><?= quantlab_h((string) $item['entry']) ?></dd></div>
                <?php endif; ?>
                <?php if ($item['stop'] !== ''): ?>
                  <div><dt>Стоп</dt><dd><?= quantlab_h((string) $item['stop']) ?></dd></div>
                <?php endif; ?>
                <?php if ($item['target'] !== ''): ?>
                  <div><dt>Цель</dt><dd><?= quantlab_h((string) $item['target']) ?></dd></div>
                <?php endif; ?>
              </dl>
              <?php if ($item['rules']): ?>
                <ul>
                  <?php foreach ($item['rules'] as $line): ?>
                    <li><?= quantlab_h((string) $line) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <?php if ($item['source_url'] !== ''): ?>
                <p><a href="<?= quantlab_h((string) $item['source_url']) ?>" target="_blank" rel="noopener">Источник стратегии</a></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
<?php
quantlab_render_end();

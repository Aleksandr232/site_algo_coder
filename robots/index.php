<?php

declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'init.php';

quantlab_write_seo_files();
$canonical = quantlab_enforce_canonical('robots');
$items = quantlab_ready_visible();

$list = [];
foreach ($items as $i => $item) {
    $list[] = [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'url' => quantlab_abs_url('robots/' . $item['slug']),
        'name' => $item['title'],
    ];
}
$extra = quantlab_json_ld([
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => 'Купить торгового робота — AM QuantLab',
    'description' => 'Купить торгового робота AM QuantLab: готовые алгоритмы для Финам, Тинькофф, Bybit, OKX и Binance. Цена на карточке.',
    'inLanguage' => 'ru-RU',
    'url' => $canonical,
    'isPartOf' => ['@id' => quantlab_org_id()],
    'mainEntity' => [
        '@type' => 'ItemList',
        'itemListElement' => $list,
    ],
]);

quantlab_render_start([
    'title' => 'Купить торгового робота — готовые алгоритмы AM QuantLab',
    'description' => 'Купить торгового робота AM QuantLab: готовые алгоритмы для Финам, Тинькофф, Bybit, OKX и Binance. Цена на карточке, свой робот от 20 000 ₽.',
    'keywords' => 'купить торгового робота, готовые торговые роботы, робот для мосбиржи, индикаторы mql5, утилиты mql5, купить советник mql4',
    'canonical' => $canonical,
    'active' => 'robots',
    'body_class' => 'page-inner page-ready-list',
    'extra_head' => $extra,
]);
?>
      <div class="container">
        <?= quantlab_render_crumbs([
            ['name' => 'Главная', 'path' => '/'],
            ['name' => 'Купить робота', 'path' => '/robots/'],
        ]) ?>
        <p class="eyebrow">Каталог</p>
        <h1>Купить торгового робота</h1>
        <p class="lead">Готовые алгоритмы AM QuantLab — для Финам, Тинькофф Инвестиции, Bybit, OKX и Binance. Цена стоит на карточке робота. Ниже также индикаторы и утилиты MQL4/MQL5: у них виджет покупки. Своего робота пишем от 20 000 ₽, заявка на <a href="/#contact">главной</a>.</p>

        <?php if (!$items): ?>
          <div class="glass pad empty-blog">
            <p>Пока нет опубликованных продуктов. Можно оставить заявку на кастомную разработку на <a href="/#contact">главной</a>.</p>
          </div>
        <?php else: ?>
          <?php quantlab_render_ready_catalog($items, true); ?>
        <?php endif; ?>
      </div>
<?php
quantlab_render_end();

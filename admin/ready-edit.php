<?php

declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'init.php';

quantlab_admin_require();

$currentSlug = trim((string) ($_GET['slug'] ?? ''));
$row = $currentSlug !== '' ? quantlab_ready_load($currentSlug) : null;
if ($currentSlug !== '' && !$row) {
    http_response_code(404);
    echo 'Продукт не найден';
    exit;
}

$error = '';
$cover = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    quantlab_csrf_check();
    try {
        $images = quantlab_ready_collect_images(
            $row,
            $_FILES['photos'] ?? [],
            (array) ($_POST['remove_images'] ?? [])
        );
        $installer = is_array($row) ? (string) ($row['installer'] ?? '') : '';
        $installerName = is_array($row) ? (string) ($row['installer_name'] ?? '') : '';
        if (!empty($_POST['remove_installer'])) {
            quantlab_ready_delete_installer($installer);
            $installer = '';
            $installerName = '';
        }
        $upload = $_FILES['installer'] ?? [];
        if ((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = quantlab_ready_store_installer($upload);
            if ($installer !== '' && $installer !== $stored['path']) {
                quantlab_ready_delete_installer($installer);
            }
            $installer = $stored['path'];
            $installerName = $stored['name'];
        }
        $cover = trim((string) ($_POST['cover'] ?? ''));
        if (!in_array($cover, $images, true)) {
            $previous = is_array($row) ? trim((string) ($row['image'] ?? '')) : '';
            $cover = in_array($previous, $images, true) ? $previous : ($images[0] ?? '');
        }
        $title = (string) ($_POST['title'] ?? '');
        $slug = (string) ($_POST['slug'] ?? '');
        $description = (string) ($_POST['description'] ?? '');
        $keywords = (string) ($_POST['keywords'] ?? '');
        $seoTitle = (string) ($_POST['seo_title'] ?? '');
        $seo = (string) ($_POST['seo_description'] ?? '');
        $paste = trim((string) ($_POST['paste'] ?? ''));
        $source = $paste !== '' ? $paste : $description;
        if (function_exists('quantlab_blog_looks_like_paste') && quantlab_blog_looks_like_paste($source)) {
            $parsed = quantlab_blog_parse_paste($source);
            if ($parsed['title'] !== '') {
                $title = $parsed['title'];
            }
            if ($parsed['slug'] !== '') {
                $slug = $parsed['slug'];
            }
            if ($parsed['keywords'] !== '') {
                $keywords = $parsed['keywords'];
            }
            if ($parsed['seo_description'] !== '') {
                $seo = $parsed['seo_description'];
            }
            if ($parsed['body'] !== '') {
                $description = $parsed['body'];
            }
        }
        $saved = quantlab_ready_save([
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
            'price' => $_POST['price'] ?? '',
            'venues' => (array) ($_POST['venues'] ?? []),
            'installer' => $installer,
            'installer_name' => $installerName,
            'category' => $_POST['category'] ?? 'robot',
            'image' => $cover,
            'images' => $images,
            'buy_html' => $_POST['buy_html'] ?? '',
            'keywords' => $keywords,
            'seo_title' => $seoTitle,
            'seo_description' => $seo,
            'sort_order' => $_POST['sort_order'] ?? 10,
            'visible' => !empty($_POST['visible']),
        ], $row['slug'] ?? null);
        header('Location: /admin/ready-edit.php?slug=' . rawurlencode($saved['slug']) . '&saved=1', true, 302);
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $keptImages = isset($images) && is_array($images) ? $images : null;
        $row = array_merge($row ?: [], $_POST);
        $row['title'] = $title ?? ($row['title'] ?? '');
        $row['slug'] = $slug ?? ($row['slug'] ?? '');
        $row['description'] = $description ?? ($row['description'] ?? '');
        $row['keywords'] = $keywords ?? ($row['keywords'] ?? '');
        $row['seo_title'] = $seoTitle ?? ($row['seo_title'] ?? '');
        $row['seo_description'] = $seo ?? ($row['seo_description'] ?? '');
        $row['status'] = !empty($_POST['visible']) ? 'visible' : 'hidden';
        $row['venues'] = (array) ($_POST['venues'] ?? []);
        $row['installer'] = $installer ?? '';
        $row['installer_name'] = $installerName ?? '';
        $row['category'] = (string) ($_POST['category'] ?? 'robot');
        $row['buy_html'] = (string) ($_POST['buy_html'] ?? '');
        if ($keptImages !== null) {
            $row['images'] = $keptImages;
            $row['image'] = in_array($cover, $keptImages, true) ? $cover : ($keptImages[0] ?? '');
        }
    }
}

$saved = isset($_GET['saved']);
$venues = quantlab_ready_venues();
$categories = quantlab_ready_categories();
$photos = quantlab_ready_images_list(is_array($row) ? ($row['images'] ?? []) : []);
if (!$photos && is_array($row) && !empty($row['image'])) {
    $photos = quantlab_ready_images_list([(string) $row['image']]);
}
$cover = quantlab_ready_cover_path($photos, is_array($row) ? (string) ($row['image'] ?? '') : '');
quantlab_admin_start(($row ? 'Продукт' : 'Новый продукт') . ' — админка AM QuantLab');
$slugJs = <<<'JS'
(function () {
  var map = {а:"a",б:"b",в:"v",г:"g",д:"d",е:"e",ё:"e",ж:"zh",з:"z",и:"i",й:"j",к:"k",л:"l",м:"m",н:"n",о:"o",п:"p",р:"r",с:"s",т:"t",у:"u",ф:"f",х:"h",ц:"c",ч:"ch",ш:"sh",щ:"sch",ъ:"",ы:"y",ь:"",э:"e",ю:"yu",я:"ya"};
  function slugify(text) {
    text = String(text || "").toLowerCase();
    text = text.replace(/[а-яё]/g, function (ch) { return map[ch] || ""; });
    return text.replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "") || "robot";
  }
  var title = document.getElementById("title");
  var slug = document.getElementById("slug");
  var preview = document.getElementById("slug-preview");
  if (!title || !slug) return;
  var locked = slug.dataset.locked === "1";
  function sync() {
    if (!locked) slug.value = slugify(title.value);
    if (preview) preview.textContent = "/robots/" + (slug.value || "slug") + "/";
  }
  title.addEventListener("input", sync);
  slug.addEventListener("input", function () {
    locked = true;
    slug.dataset.locked = "1";
    sync();
  });
  sync();
  var category = document.querySelector("[name=category]");
  var venueBoxes = document.querySelectorAll("[name='venues[]']");
  var buy = document.getElementById("buy-html-field");
  function toggleBuy() {
    if (!buy) return;
    var mql = false;
    venueBoxes.forEach(function (box) {
      if (box.checked && box.value === "mql") mql = true;
    });
    var on = (category && (category.value === "mql" || category.value === "indicator")) || mql;
    buy.hidden = !on;
  }
  if (category) category.addEventListener("change", toggleBuy);
  venueBoxes.forEach(function (box) { box.addEventListener("change", toggleBuy); });
  toggleBuy();
  var labels = {
    title: "title",
    "заголовок": "title",
    description: "seo",
    "описание": "seo",
    keywords: "keywords",
    "ключевые слова": "keywords",
    slug: "slug",
    "слаг": "slug"
  };
  function parsePaste(raw) {
    raw = String(raw || "").replace(/\r\n/g, "\n").replace(/\r/g, "\n").trim();
    var lines = raw.split("\n");
    var out = { title: "", slug: "", seo: "", keywords: "", body: raw };
    var i = 0;
    var consumed = 0;
    var re = /^(?:\*\*)?(Title|Description|Keywords|Slug|Заголовок|Описание|Ключевые слова|Слаг):\s*(?:\*\*)?\s*(.*)$/i;
    while (i < lines.length) {
      var line = lines[i].trim();
      if (line === "") { i++; consumed = i; continue; }
      if (/^-{3,}$/.test(line)) { i++; consumed = i; break; }
      var m = line.match(re);
      if (!m) break;
      var field = labels[m[1].toLowerCase()];
      var value = String(m[2] || "").trim().replace(/^[`*]+|[`*]+$/g, "");
      if (field && value) {
        if (field === "seo") out.seo = value;
        else out[field] = value;
      }
      i++;
      consumed = i;
    }
    var body = lines.slice(consumed).join("\n").trim();
    if (out.title && body.indexOf("# ") === 0) {
      var first = body.split("\n")[0].replace(/^#\s+/, "").trim();
      if (first === out.title) body = body.replace(/^#\s+.+\n*/, "").trim();
    }
    if (body) out.body = body;
    return out;
  }
  function looksLike(raw) {
    return /^\s{0,3}(?:\*\*)?(Title|Description|Keywords|Slug|Заголовок|Описание|Ключевые слова|Слаг)\s*\*\*\s*:/im.test(String(raw || "").trim())
      || /^\s{0,3}(?:\*\*)?(Title|Description|Keywords|Slug|Заголовок)\s*:/im.test(String(raw || "").trim());
  }
  function applyPaste() {
    var box = document.getElementById("product-paste");
    var desc = document.getElementById("description");
    var raw = box && box.value.trim() ? box.value : (desc ? desc.value : "");
    if (!looksLike(raw)) return;
    var p = parsePaste(raw);
    if (p.title && title) title.value = p.title;
    if (p.slug && slug) {
      slug.value = p.slug;
      locked = true;
      slug.dataset.locked = "1";
    }
    var seo = document.getElementById("seo_description");
    var keywords = document.getElementById("keywords");
    if (p.seo && seo) seo.value = p.seo;
    if (p.keywords && keywords) keywords.value = p.keywords;
    if (p.body && desc) desc.value = p.body;
    if (box) box.value = "";
    sync();
  }
  var pasteBtn = document.getElementById("product-parse");
  var pasteBox = document.getElementById("product-paste");
  if (pasteBtn) pasteBtn.addEventListener("click", applyPaste);
  if (pasteBox) {
    pasteBox.addEventListener("paste", function () {
      setTimeout(function () {
        if (looksLike(pasteBox.value)) applyPaste();
      }, 0);
    });
  }
  var saveBtn = document.querySelector(".admin-form button[type=submit]");
  if (saveBtn) saveBtn.addEventListener("click", applyPaste);
  document.querySelectorAll('input[name="cover"]').forEach(function (radio) {
    radio.addEventListener("change", function () {
      document.querySelectorAll(".cover-preview").forEach(function (card) {
        var input = card.querySelector('input[name="cover"]');
        var on = input === radio;
        card.classList.toggle("is-cover", on);
        var badge = card.querySelector(".badge");
        if (on && !badge) {
          badge = document.createElement("span");
          badge.className = "badge badge-ok";
          badge.textContent = "Обложка";
          var img = card.querySelector("img");
          if (img) img.insertAdjacentElement("afterend", badge);
        } else if (!on && badge) {
          badge.remove();
        }
      });
    });
  });
})();
JS;
?>
        <?= quantlab_render_crumbs([
            ['name' => 'Главная', 'path' => '/'],
            ['name' => 'Админка', 'path' => '/admin/'],
            ['name' => 'Продукты', 'path' => '/admin/ready.php'],
            ['name' => $row ? 'Правка' : 'Новый', 'path' => '/admin/ready-edit.php'],
        ]) ?>
        <div class="admin-head">
          <div>
            <p class="eyebrow">Админка</p>
            <h1><?= $row ? 'Редактирование продукта' : 'Новый продукт' ?></h1>
            <?= quantlab_admin_storage_note() ?>
          </div>
          <a class="btn btn-ghost" href="/admin/ready.php">К списку</a>
          <?php if (!empty($row['slug'])): ?>
            <a class="btn btn-ghost" href="<?= quantlab_h(quantlab_ready_url($row['slug'])) ?>" target="_blank" rel="noopener">Открыть</a>
          <?php endif; ?>
        </div>
        <?php if ($saved): ?>
          <p class="form-note" style="display:block">Сохранено. Страница: <a href="<?= quantlab_h(quantlab_ready_url($row['slug'])) ?>"><?= quantlab_h(quantlab_ready_url($row['slug'])) ?></a></p>
        <?php endif; ?>
        <?php if ($error): ?>
          <p class="form-note" style="display:block"><?= quantlab_h($error) ?></p>
        <?php endif; ?>

        <form class="glass pad form admin-form" method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= quantlab_h(quantlab_csrf_token()) ?>" />
          <label class="admin-paste">
            Вставить описание целиком
            <textarea id="product-paste" name="paste" rows="8" placeholder="**Title:** ...&#10;**Description:** ...&#10;**Keywords:** ...&#10;**Slug:** slug-produkta&#10;&#10;---&#10;&#10;Текст со ссылками: [каталог](https://amquantlab.ru/robots/)"></textarea>
            <span class="field-hint">Как в блоге: Title, Description, Keywords, Slug и markdown. Поля заполнятся сами. Цена, раздел и площадки остаются в форме.</span>
          </label>
          <p class="hero-actions" style="margin:0">
            <button class="btn btn-ghost" type="button" id="product-parse">Разложить по полям</button>
          </p>
          <label>
            Название
            <input id="title" type="text" name="title" required value="<?= quantlab_h($row['title'] ?? '') ?>" placeholder="Юань тренд 2-5-15" />
          </label>
          <label>
            Слаг
            <input id="slug" type="text" name="slug" value="<?= quantlab_h($row['slug'] ?? '') ?>" data-locked="<?= !empty($row['slug']) ? '1' : '0' ?>" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" />
            <span class="field-hint">Адрес: <strong id="slug-preview">/robots/slug/</strong></span>
          </label>
          <label>
            Раздел
            <select name="category">
              <?php foreach ($categories as $key => $label): ?>
                <option value="<?= quantlab_h($key) ?>" <?= (($row['category'] ?? 'robot') === $key) ? 'selected' : '' ?>><?= quantlab_h($label) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="field-hint">Роботы, индикаторы и утилиты MQL4/MQL5 идут отдельными блоками каталога.</span>
          </label>
          <?php $selectedVenues = is_array($row) ? quantlab_ready_venues_of($row) : ['finam']; ?>
          <fieldset class="admin-venues">
            <legend>Площадки</legend>
            <?php foreach ($venues as $key => $label): ?>
              <?php if ($key === 'multi') { continue; } ?>
              <label class="check-row">
                <input type="checkbox" name="venues[]" value="<?= quantlab_h($key) ?>" <?= in_array($key, $selectedVenues, true) ? 'checked' : '' ?> />
                <?= quantlab_h($label) ?>
              </label>
            <?php endforeach; ?>
            <span class="field-hint">Можно отметить сразу несколько. На карточке они выводятся через точку.</span>
          </fieldset>
          <label>
            Цена
            <input type="text" name="price" required value="<?= quantlab_h($row['price'] ?? '') ?>" placeholder="45 000 ₽" />
            <span class="field-hint">Как на витрине, например 45 000 ₽ или от 20 000 ₽.</span>
          </label>
          <label>
            Описание
            <textarea id="description" name="description" rows="16" required placeholder="## Подзаголовок&#10;&#10;Абзац. Ссылка: [каталог](https://amquantlab.ru/robots/)"><?= quantlab_h($row['description'] ?? '') ?></textarea>
            <span class="field-hint">Markdown, как в статье: заголовки, списки, таблицы и ссылки.</span>
          </label>
          <label>
            Title для поиска
            <input type="text" name="seo_title" value="<?= quantlab_h($row['seo_title'] ?? '') ?>" placeholder="Юань тренд — готовый робот для Мосбиржи | AM QuantLab" />
            <span class="field-hint">Если пусто, соберём из названия. Это title в Google и Яндексе.</span>
          </label>
          <label>
            SEO-описание
            <textarea id="seo_description" name="seo_description" rows="2" placeholder="150–160 символов для сниппета"><?= quantlab_h($row['seo_description'] ?? '') ?></textarea>
          </label>
          <label>
            Keywords
            <input id="keywords" type="text" name="keywords" value="<?= quantlab_h($row['keywords'] ?? '') ?>" placeholder="торговый робот, юань, мосбиржа, финам" />
          </label>
          <label>
            Фотографии
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple />
            <span class="field-hint">До 8 штук. JPG, PNG, WEBP или GIF, каждая до 5 МБ. Новые снимки добавятся после сохранения. Затем отметьте, какая фотография будет обложкой карточки и страницы.</span>
          </label>
          <?php if ($photos): ?>
            <div class="cover-preview-list">
              <?php foreach ($photos as $path): ?>
                <?php $isCover = $path === $cover; ?>
                <div class="cover-preview<?= $isCover ? ' is-cover' : '' ?>">
                  <img src="<?= quantlab_h($path) ?>" alt="" />
                  <?php if ($isCover): ?>
                    <span class="badge badge-ok">Обложка</span>
                  <?php endif; ?>
                  <label class="check-row">
                    <input type="radio" name="cover" value="<?= quantlab_h($path) ?>" <?= $isCover ? 'checked' : '' ?> />
                    Сделать обложкой
                  </label>
                  <label class="check-row">
                    <input type="checkbox" name="remove_images[]" value="<?= quantlab_h($path) ?>" />
                    Удалить
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <label>
            Установочный файл
            <input type="file" name="installer" accept=".zip,.rar,.7z,.exe,.msi,.mq4,.mq5,.ex4,.ex5,.pdf" />
            <span class="field-hint">zip, rar, 7z, exe, msi, mq4, mq5, ex4, ex5 или pdf, до 40 МБ. После сохранения файл появится на странице продукта, его можно скачать.</span>
          </label>
          <?php if (is_array($row) && !empty($row['installer'])): ?>
            <p class="field-hint">Сейчас: <a href="<?= quantlab_h((string) $row['installer']) ?>"><?= quantlab_h((string) ($row['installer_name'] ?: 'файл')) ?></a></p>
            <label class="check-row">
              <input type="checkbox" name="remove_installer" value="1" />
              Удалить установочный файл
            </label>
          <?php endif; ?>
          <label id="buy-html-field" <?= quantlab_ready_is_mql($row ?: ['category' => 'robot', 'venues' => ['finam']]) ? '' : 'hidden' ?>>
            HTML-виджет покупки
            <textarea name="buy_html" rows="8" placeholder="<script src=&quot;...&quot;></script> или iframe виджета"><?= quantlab_h($row['buy_html'] ?? '') ?></textarea>
            <span class="field-hint">Для индикаторов и утилит MQL4/MQL5. Код вставляется как есть. На сайте вместо «Оставить заявку» будет блок «Купить» с этим виджетом.</span>
          </label>
          <label>
            Порядок
            <input type="number" name="sort_order" value="<?= quantlab_h((string) ($row['sort_order'] ?? 10)) ?>" />
          </label>
          <label class="check-row">
            <input type="checkbox" name="visible" value="1" <?= (($row['status'] ?? 'visible') === 'visible') ? 'checked' : '' ?> />
            Показывать на сайте и в sitemap
          </label>
          <div class="hero-actions">
            <button class="btn" type="submit">Сохранить</button>
            <a class="btn btn-ghost" href="/admin/ready.php">Отмена</a>
          </div>
        </form>
<?php
quantlab_admin_end($slugJs);

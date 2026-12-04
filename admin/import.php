<?php
// Supabase theke export kora CSV gulo ke MySQL e ane.
// import/ folder e CSV rakho: categories.csv, products.csv, orders.csv, store_settings.csv, offer_pages.csv, offer_items.csv
$active = 'settings';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
set_time_limit(0);

const IMPORT_DIR = __DIR__ . '/../import/';
$files = ['categories', 'products', 'orders', 'store_settings', 'offer_pages', 'offer_items'];

// Supabase export er nam hoy 'products_rows.csv' — duto nam-i cholbe
function csv_path(string $name): ?string {
    foreach ([$name . '.csv', $name . '_rows.csv'] as $f) if (is_file(IMPORT_DIR . $f)) return IMPORT_DIR . $f;
    return null;
}
function read_csv(string $name): array {
    $path = csv_path($name);
    if (!$path) return [];
    $h = fopen($path, 'r'); $rows = []; $head = null;
    while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
        if ($head === null) { $head = array_map(fn($c) => trim(preg_replace('/^\xEF\xBB\xBF/', '', $c)), $r); continue; }
        if (count($r) === 1 && $r[0] === null) continue;
        $rows[] = array_combine($head, array_pad(array_slice($r, 0, count($head)), count($head), null));
    }
    fclose($h);
    return $rows;
}
// Postgres array: {url1,url2} ba {"url 1","url2"}
function parse_pg_array(?string $s): array {
    $s = trim((string)$s);
    if ($s === '' || $s === '{}') return [];
    $s = trim($s, '{}');
    $out = [];
    foreach (str_getcsv($s, ',', '"', '\\') as $v) { $v = trim((string)$v); if ($v !== '') $out[] = $v; }
    return $out;
}
function to_local(?string $ts): string {
    if (!$ts) return date('Y-m-d H:i:s');
    try { return (new DateTime($ts))->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('Y-m-d H:i:s'); }
    catch (Exception $e) { return date('Y-m-d H:i:s'); }
}
function download_image(string $url): ?string {
    $ctx = stream_context_create(['http' => ['timeout' => 20], 'ssl' => ['verify_peer' => true]]);
    $data = @file_get_contents($url, false, $ctx);
    if (!$data || strlen($data) > 8 * 1024 * 1024) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($data);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if (!$ext) return null;
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    return file_put_contents(UPLOAD_DIR . $name, $data) !== false ? $name : null;
}

$log = [];
$present = array_filter($files, fn($f) => csv_path($f) !== null);
$hasData = (int)$pdo->query('SELECT (SELECT COUNT(*) FROM products) + (SELECT COUNT(*) FROM categories)')->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if ($hasData) { flash('Database e age theke data ache — duplicate hobe tai import bondho. Age products/categories khali koro.', 'err'); redirect('import.php'); }
    $download = !empty($_POST['download_images']);
    $defaultStock = max(0, (int)($_POST['default_stock'] ?? 0));
    $catMap = $prodMap = $pageMap = [];

    $pdo->beginTransaction();
    try {
        foreach (read_csv('categories') as $r) {
            $pdo->prepare('INSERT INTO categories (name, created_at) VALUES (?,?)')->execute([$r['name'], to_local($r['created_at'] ?? null)]);
            $catMap[$r['id']] = (int)$pdo->lastInsertId();
        }
        $log[] = count($catMap) . ' ta category';

        $imgCount = 0; $imgFail = 0;
        foreach (read_csv('products') as $r) {
            $pdo->prepare('INSERT INTO products (product_code, name, description, price, stock, category_id, created_at) VALUES (?,?,?,?,?,?,?)')
                ->execute([$r['product_code'], $r['name'], ($r['description'] ?? '') !== '' ? $r['description'] : null, $r['price'], $defaultStock,
                           $catMap[$r['category_id'] ?? ''] ?? null, to_local($r['created_at'] ?? null)]);
            $pid = (int)$pdo->lastInsertId(); $prodMap[$r['id']] = $pid;

            $urls = parse_pg_array($r['image_urls'] ?? '');
            if (!$urls && !empty($r['image_url'])) $urls = [$r['image_url']];
            foreach (array_values(array_unique($urls)) as $i => $u) {
                $stored = $u;
                if ($download) { $local = download_image($u); if ($local) $stored = $local; else $imgFail++; }
                $pdo->prepare('INSERT INTO product_images (product_id, image_url, sort_order) VALUES (?,?,?)')->execute([$pid, $stored, $i]);
                $imgCount++;
            }
        }
        $log[] = count($prodMap) . " ta product, $imgCount ta chobi" . ($imgFail ? " ($imgFail ta download hoyni — original link e rakha hoyeche)" : '');

        // Purono order e ekta product chilo -> notun structure e: 1 ta order + 1 ta order_item
        $n = 0;
        foreach (read_csv('orders') as $r) {
            $qty = max(1, (int)($r['quantity'] ?: 1));
            $unit = (float)($r['product_price'] ?? 0);
            $delivery = (float)($r['delivery_charge'] ?? 0);
            $total = (float)($r['total_amount'] ?? 0) ?: ($unit * $qty + $delivery);
            $status = in_array($r['status'], ['new', 'confirmed', 'shipped', 'done', 'cancelled']) ? $r['status'] : 'new';
            $when = to_local($r['created_at'] ?? null);
            $pdo->prepare('INSERT INTO orders (customer_id, customer_name, customer_phone, customer_address, subtotal, delivery_charge, total_amount, status, created_at) VALUES (NULL,?,?,?,?,?,?,?,?)')
                ->execute([$r['customer_name'], $r['customer_phone'], $r['customer_address'], $unit * $qty, $delivery, $total, $status, $when]);
            $oid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_code, product_name, unit_price, quantity, line_total) VALUES (?,?,?,?,?,?,?)')
                ->execute([$oid, $prodMap[$r['product_id'] ?? ''] ?? null, $r['product_code'], $r['product_name'], $unit, $qty, $unit * $qty]);
            $n++;
        }
        $log[] = "$n ta order";

        if ($s = read_csv('store_settings')[0] ?? null) {
            $pdo->prepare('UPDATE store_settings SET delivery_charge=?, delivery_message=?, hero_title=?, hero_subtitle=?, hero_image_url=? WHERE id=1')
                ->execute([(float)($s['delivery_charge'] ?? 60), $s['delivery_message'] ?? '', $s['hero_title'] ?? '', $s['hero_subtitle'] ?? '', ($s['hero_image_url'] ?? '') ?: null]);
            if ($download && !empty($s['hero_image_url']) && ($l = download_image($s['hero_image_url'])))
                $pdo->prepare('UPDATE store_settings SET hero_image_url = ? WHERE id = 1')->execute([$l]);
            $log[] = 'store settings (delivery + hero)';
        }

        foreach (read_csv('offer_pages') as $r) {
            $pdo->prepare('INSERT INTO offer_pages (slug, title, banner_text, banner_color, banner_text_color, tag, footer_text, is_active, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$r['slug'], $r['title'], $r['banner_text'] ?: null, $r['banner_color'] ?: '#3f1d61', $r['banner_text_color'] ?: '#ffffff',
                           $r['tag'] ?: null, $r['footer_text'] ?: null, in_array(strtolower((string)$r['is_active']), ['true', 't', '1'], true) ? 1 : 0, to_local($r['created_at'] ?? null)]);
            $pageMap[$r['id']] = (int)$pdo->lastInsertId();
        }
        $n = 0;
        foreach (read_csv('offer_items') as $r) {
            $pg = $pageMap[$r['offer_page_id']] ?? null; $pr = $prodMap[$r['product_id']] ?? null;
            if (!$pg || !$pr) continue;
            $pdo->prepare('INSERT INTO offer_items (offer_page_id, product_id, offer_price, sort_order) VALUES (?,?,?,?)')->execute([$pg, $pr, $r['offer_price'], (int)($r['sort_order'] ?? 0)]);
            $n++;
        }
        $log[] = count($pageMap) . " ta offer page, $n ta offer item";
        $pdo->commit();
        flash('Import shesh! ' . implode(' · ', $log));
        redirect('import.php');
    } catch (Throwable $ex) {
        $pdo->rollBack();
        flash('Import fail: ' . $ex->getMessage(), 'err');
        redirect('import.php');
    }
}
require __DIR__ . '/_header.php';
?>
<div class="admin-panel-header"><h2>Import from old Supabase site</h2></div>
<div class="form-card">
  <h3>CSV files</h3>
  <p style="font-size:14px;margin-bottom:12px;">Supabase → Table Editor → table select → <b>Export → CSV</b>. CSV gulo <code>minasa/import/</code> folder e rakho.</p>
  <table style="margin-bottom:16px;"><tbody>
    <?php foreach ($files as $f): $ok = in_array($f, $present); ?>
      <tr><td><code><?= $f ?>.csv</code> <small style="color:var(--color-ink-soft)">(ba <?= $f ?>_rows.csv)</small></td><td><?= $ok ? '✅ pawa gese' : '— nai (skip hobe)' ?></td></tr>
    <?php endforeach; ?></tbody></table>
  <?php if ($hasData): ?>
    <p class="form-error is-visible">Database e age theke product/category ache, tai import bondho. Notun kore import korte hole phpMyAdmin e products ar categories table empty koro.</p>
  <?php elseif (!$present): ?>
    <p class="form-error is-visible">import/ folder e kono CSV paini.</p>
  <?php else: ?>
    <form method="post"><?= csrf_field() ?>
      <div class="field" style="max-width:320px;margin-bottom:12px;"><label>Imported product gulo er stock (Supabase e stock chilo na)</label><input type="number" name="default_stock" min="0" value="50" style="padding:10px;border:1px solid var(--color-line);border-radius:6px;"></div>
      <label style="font-size:14px;"><input type="checkbox" name="download_images" value="1" checked> Supabase theke chobi download kore uploads/ e rakho (Supabase project bondho hole-o chobi thakbe)</label>
      <button class="btn-primary" type="submit" style="width:fit-content;padding:12px 24px;">Import now</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_footer.php'; ?>

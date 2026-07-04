<?php
/**
 * OnlineLambo — Auto Cron Jobs
 * Add to Hostinger cron: php /path/to/auto-cron.php
 * Or visit: yoursite.com/auto-cron.php?key=onlinelambo2025
 * 
 * Runs automatically every hour to:
 * - Send low stock alerts
 * - Clean expired coupons
 * - Generate daily sales report
 * - Cancel old pending orders
 */
require_once __DIR__.'/includes/config.php';
require_once __DIR__.'/auto-email.php';

if(php_sapi_name() !== 'cli'){
    // Web access — check key. Define CRON_KEY in onlinelambo-secrets.php to
    // override this default; hash_equals() keeps the comparison timing-safe.
    $cronKey = defined('CRON_KEY') ? CRON_KEY : 'onlinelambo2025';
    if(!hash_equals($cronKey, (string)($_GET['key'] ?? ''))){
        http_response_code(403); die('Forbidden');
    }
}

$log = [];
$db  = DB::getInstance();
$now = date('Y-m-d H:i:s');

// ── 1. Low stock alert (stock < 5) ──────────────────────────────────────
$low = $db->query("SELECT name, stock_qty FROM products WHERE stock_qty > 0 AND stock_qty <= 5 AND is_active=1")->fetchAll();
if($low){
    $admin_email = getSetting('contact_email') ?: 'admin@onlinelambo.com';
    $rows = implode('', array_map(fn($p)=>"<tr><td style='padding:7px 12px;border-bottom:1px solid #1a1a1a;color:#ddd'>{$p['name']}</td><td style='padding:7px 12px;border-bottom:1px solid #1a1a1a;color:#f97316;font-weight:700'>{$p['stock_qty']} left</td></tr>", $low));
    $html = "<html><body style='background:#0A0A0A;font-family:Arial,sans-serif'>
      <div style='max-width:500px;margin:0 auto;background:#111;border-radius:14px;overflow:hidden;border:1px solid #1a1a1a'>
        <div style='background:#1a0800;padding:18px;text-align:center'>
          <div style='font-size:28px;margin-bottom:5px'>⚠️</div>
          <h2 style='color:#f97316;font-size:1rem;margin:0'>Low Stock Alert — OnlineLambo</h2>
        </div>
        <div style='padding:20px'>
          <p style='color:#666;font-size:13px;margin-bottom:14px'>These products need restocking:</p>
          <table style='width:100%;border-collapse:collapse;background:#0d0d0d;border-radius:9px;overflow:hidden;border:1px solid #1a1a1a'>
            <thead><tr><th style='padding:7px 12px;text-align:left;color:#555;font-size:10px;text-transform:uppercase;letter-spacing:.07em;background:#050505'>Product</th><th style='padding:7px 12px;text-align:left;color:#555;font-size:10px;text-transform:uppercase;letter-spacing:.07em;background:#050505'>Stock</th></tr></thead>
            <tbody>$rows</tbody>
          </table>
          <a href='" . (getSetting('site_url')?:'https://onlinelambo.com') . "/admin/products.php' style='display:inline-block;background:#C9A84C;color:#000;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;margin-top:14px'>Update Stock →</a>
        </div>
      </div></body></html>";
    mail("$admin_email","⚠️ Low Stock Alert — ".count($low)." products",$html,"Content-Type: text/html\r\nFrom: OnlineLambo <noreply@onlinelambo.com>");
    $log[] = "Low stock alert sent for ".count($low)." products";
}

// ── 2. Auto-cancel orders pending > 7 days ──────────────────────────────
$old = $db->query("SELECT id, order_number FROM orders WHERE status='pending' AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchAll();
foreach($old as $o){
    $db->query("UPDATE orders SET status='cancelled' WHERE id=?",[$o['id']]);
    $log[] = "Auto-cancelled old pending order: {$o['order_number']}";
}

// ── 3. Deactivate maxed coupons ──────────────────────────────────────────
$db->query("UPDATE coupons SET is_active=0 WHERE max_uses > 0 AND used_count >= max_uses AND is_active=1");
$db->query("UPDATE coupons SET is_active=0 WHERE expires_at IS NOT NULL AND expires_at < NOW() AND is_active=1");
$log[] = "Checked coupon statuses";

// ── 4. Daily sales summary (send at 8am) ────────────────────────────────
if(date('H') == '08'){
    $today  = $db->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as t FROM orders WHERE DATE(created_at)=CURDATE() AND status!='cancelled'")->fetch();
    $week   = $db->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as t FROM orders WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY) AND status!='cancelled'")->fetch();
    $admin_email = getSetting('contact_email') ?: 'admin@onlinelambo.com';
    $html = "<html><body style='background:#0A0A0A;font-family:Arial,sans-serif'>
      <div style='max-width:500px;margin:0 auto;background:#111;border-radius:14px;overflow:hidden;border:1px solid #1a1a1a'>
        <div style='background:linear-gradient(135deg,#1a1400,#111);padding:18px;text-align:center;border-bottom:1px solid #2a2200'>
          <div style='font-family:Georgia,serif;font-size:22px;font-weight:700;color:#fff'>Online<span style='color:#C9A84C'>Lambo</span></div>
          <div style='font-size:12px;color:#555;margin-top:3px'>Daily Sales Report — ".date('M j, Y')."</div>
        </div>
        <div style='padding:20px;display:grid;grid-template-columns:1fr 1fr;gap:12px'>
          <div style='background:#0d0d0d;border-radius:10px;padding:16px;text-align:center;border:1px solid #111'>
            <div style='font-size:10px;color:#333;text-transform:uppercase;letter-spacing:.08em;margin-bottom:5px'>Today Orders</div>
            <div style='font-size:28px;font-weight:800;color:#C9A84C'>{$today['c']}</div>
          </div>
          <div style='background:#0d0d0d;border-radius:10px;padding:16px;text-align:center;border:1px solid #111'>
            <div style='font-size:10px;color:#333;text-transform:uppercase;letter-spacing:.08em;margin-bottom:5px'>Today Revenue</div>
            <div style='font-size:28px;font-weight:800;color:#C9A84C'>\$".number_format($today['t'],2)."</div>
          </div>
          <div style='background:#0d0d0d;border-radius:10px;padding:16px;text-align:center;border:1px solid #111'>
            <div style='font-size:10px;color:#333;text-transform:uppercase;letter-spacing:.08em;margin-bottom:5px'>7-Day Orders</div>
            <div style='font-size:28px;font-weight:800;color:#fff'>{$week['c']}</div>
          </div>
          <div style='background:#0d0d0d;border-radius:10px;padding:16px;text-align:center;border:1px solid #111'>
            <div style='font-size:10px;color:#333;text-transform:uppercase;letter-spacing:.08em;margin-bottom:5px'>7-Day Revenue</div>
            <div style='font-size:28px;font-weight:800;color:#fff'>\$".number_format($week['t'],2)."</div>
          </div>
        </div>
        <div style='padding:0 20px 20px'>
          <a href='" . (getSetting('site_url')?:'https://onlinelambo.com') . "/admin/dashboard.php' style='display:block;background:#C9A84C;color:#000;padding:12px;border-radius:9px;font-size:14px;font-weight:800;text-decoration:none;text-align:center'>Open Admin Dashboard →</a>
        </div>
      </div></body></html>";
    mail("$admin_email","📊 Daily Report — \$".number_format($today['t'],2)." today",$html,"Content-Type: text/html\r\nFrom: OnlineLambo <noreply@onlinelambo.com>");
    $log[] = "Daily sales report sent";
}

// Output
if(php_sapi_name() === 'cli'){
    foreach($log as $l) echo date('[H:i:s]')." $l\n";
} else {
    header('Content-Type: application/json');
    echo json_encode(['ok'=>true,'log'=>$log,'time'=>$now]);
}

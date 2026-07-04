<?php
/**
 * OnlineLambo — Auto Email System
 * Sends automated emails for: new orders, order status changes, welcome emails, low stock alerts
 */
require_once __DIR__.'/includes/config.php';

class OnlineLamboMailer {

    private static function getTemplate(string $type, array $data): array {
        $site = getSetting('site_name') ?: 'OnlineLambo';
        $logo = "OnlineLambo";

        $base_style = "
        body{font-family:'Helvetica Neue',Arial,sans-serif;background:#0A0A0A;margin:0;padding:0}
        .wrap{max-width:560px;margin:0 auto;background:#111;border-radius:16px;overflow:hidden;border:1px solid #1a1a1a}
        .top{background:linear-gradient(135deg,#1a1400,#111);padding:28px;text-align:center;border-bottom:1px solid #2a2200}
        .logo{font-family:Georgia,serif;font-size:26px;font-weight:700;color:#fff;letter-spacing:-.5px}
        .logo em{color:#C9A84C;font-style:normal}
        .body{padding:28px}
        .btn{display:inline-block;background:#C9A84C;color:#000;padding:12px 28px;border-radius:9px;font-size:14px;font-weight:700;text-decoration:none;margin:16px 0}
        .order-box{background:#0d0d0d;border:1px solid #1a1a1a;border-radius:10px;padding:18px;margin:16px 0}
        .row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #111;font-size:13px;color:#aaa}
        .row:last-child{border-bottom:none}
        .row strong{color:#fff}
        h2{color:#fff;font-size:1.2rem;margin-bottom:8px}
        p{color:#666;font-size:13px;line-height:1.7;margin-bottom:12px}
        .footer{background:#050505;padding:16px 28px;text-align:center;font-size:11px;color:#333;border-top:1px solid #111}
        .badge{display:inline-block;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700}
        .b-green{background:#001a08;color:#4ade80;border:1px solid #003515}
        .b-yellow{background:#1a0f00;color:#fbbf24;border:1px solid #3a2500}
        .b-blue{background:#00061a;color:#60a5fa;border:1px solid #001060}
        ";

        switch($type) {

            case 'order_placed':
                $items_html = '';
                foreach(($data['items'] ?? []) as $item){
                    $q = $item['quantity'] ?? $item['qty'] ?? 1;
                    $items_html .= "<div class='row'><span>{$item['name']} × {$q}</span><strong>$".number_format($item['price']*$q,2)."</strong></div>";
                }
                return [
                    'subject' => "Order Confirmed — {$data['order_num']} 🎉",
                    'html' => "<style>{$base_style}</style>
                    <div class='wrap'>
                      <div class='top'><div class='logo'>Online<em>Lambo</em></div><p style='color:#555;font-size:12px;margin-top:5px'>Houston's Premium Smoke Shop</p></div>
                      <div class='body'>
                        <h2>Order Confirmed! 🎉</h2>
                        <p>Thank you for your order. We've received it and will dispatch it from Houston today.</p>
                        <div class='order-box'>
                          <div class='row'><span>Order #</span><strong style='color:#C9A84C'>{$data['order_num']}</strong></div>
                          $items_html
                          <div class='row'><span>Shipping</span><strong>".($data['shipping']=='0.00'?'Free':"\${$data['shipping']}")."</strong></div>
                          <div class='row'><span>Tax (8.25%)</span><strong>\${$data['tax']}</strong></div>
                          <div class='row'><span>Total</span><strong style='color:#C9A84C;font-size:16px'>\${$data['total']}</strong></div>
                          <div class='row'><span>Payment</span><strong>{$data['payment']}</strong></div>
                          <div class='row'><span>Est. delivery</span><strong>3–5 business days</strong></div>
                        </div>
                        <p><strong style='color:#fff'>Shipping to:</strong><br><span style='color:#888'>{$data['address']}</span></p>
                        <a href='{$data['track_url']}' class='btn'>Track Your Order →</a>
                        <p style='font-size:11px;color:#333'>Questions? Reply to this email or contact us at support@onlinelambo.com</p>
                      </div>
                      <div class='footer'>© ".date('Y')." OnlineLambo · Houston, TX · Must be 21+ to purchase</div>
                    </div>"
                ];

            case 'order_status':
                $badges = ['processing'=>"<span class='badge b-blue'>⚙️ Processing</span>",'shipped'=>"<span class='badge b-yellow'>🚚 Shipped</span>",'delivered'=>"<span class='badge b-green'>✅ Delivered</span>"];
                $badge = $badges[$data['status']] ?? "<span class='badge b-yellow'>{$data['status']}</span>";
                $msgs  = ['processing'=>'Great news! We\'re now packing your order.','shipped'=>'Your order is on the way!','delivered'=>'Your order has been delivered. Enjoy!'];
                $msg   = $msgs[$data['status']] ?? 'Your order status has been updated.';
                return [
                    'subject' => "Order {$data['order_num']} — Status Update: ".ucfirst($data['status']),
                    'html' => "<style>{$base_style}</style>
                    <div class='wrap'>
                      <div class='top'><div class='logo'>Online<em>Lambo</em></div></div>
                      <div class='body'>
                        <h2>Order Update 📦</h2>
                        <p>$msg</p>
                        <div class='order-box'>
                          <div class='row'><span>Order #</span><strong style='color:#C9A84C'>{$data['order_num']}</strong></div>
                          <div class='row'><span>New Status</span><strong>$badge</strong></div>
                          ".(!empty($data['tracking'])?"<div class='row'><span>Tracking</span><strong>{$data['tracking']}</strong></div>":'')."
                        </div>
                        <a href='{$data['track_url']}' class='btn'>Track Your Order →</a>
                      </div>
                      <div class='footer'>© ".date('Y')." OnlineLambo · Houston, TX</div>
                    </div>"
                ];

            case 'welcome':
                return [
                    'subject' => "Welcome to OnlineLambo! 🎉 Here's 15% off your first order",
                    'html' => "<style>{$base_style}</style>
                    <div class='wrap'>
                      <div class='top'><div class='logo'>Online<em>Lambo</em></div></div>
                      <div class='body'>
                        <h2>Welcome, {$data['name']}! 👋</h2>
                        <p>Thank you for joining OnlineLambo — Houston's premium online smoke shop. We're excited to have you!</p>
                        <div class='order-box' style='text-align:center'>
                          <div style='font-size:13px;color:#888;margin-bottom:8px'>Your first order discount</div>
                          <div style='font-size:28px;font-weight:800;color:#C9A84C;letter-spacing:.2em;font-family:monospace'>WELCOME15</div>
                          <div style='font-size:12px;color:#555;margin-top:6px'>15% off everything · No minimum order</div>
                        </div>
                        <a href='" . (getSetting('site_url')?:'https://onlinelambo.com') . "/shop.php' class='btn'>Shop Now →</a>
                        <p style='font-size:12px;color:#444'>Age verification: By joining you confirmed you are 21+ years of age.</p>
                      </div>
                      <div class='footer'>© ".date('Y')." OnlineLambo · Houston, TX · Must be 21+ to purchase</div>
                    </div>"
                ];

            case 'admin_new_order':
                $items_html = '';
                foreach(($data['items'] ?? []) as $item){
                    $q = $item['quantity'] ?? $item['qty'] ?? 1;
                    $items_html .= "<div class='row'><span>{$item['name']} × {$q}</span><strong>\$".number_format($item['price']*$q,2)."</strong></div>";
                }
                return [
                    'subject' => "🛍️ New Order {$data['order_num']} — \${$data['total']} — Action Required",
                    'html' => "<style>{$base_style}</style>
                    <div class='wrap'>
                      <div class='top' style='background:linear-gradient(135deg,#0a0a1a,#111)'><div class='logo'>Online<em>Lambo</em> <span style='font-size:14px;color:#666'>Admin</span></div></div>
                      <div class='body'>
                        <h2>New Order Received 🛍️</h2>
                        <div class='order-box'>
                          <div class='row'><span>Order #</span><strong style='color:#C9A84C'>{$data['order_num']}</strong></div>
                          <div class='row'><span>Customer</span><strong>{$data['customer']}</strong></div>
                          <div class='row'><span>Email</span><strong>{$data['email']}</strong></div>
                          <div class='row'><span>Phone</span><strong>{$data['phone']}</strong></div>
                          $items_html
                          <div class='row'><span>Total</span><strong style='color:#C9A84C;font-size:16px'>\${$data['total']}</strong></div>
                          <div class='row'><span>Payment</span><strong>{$data['payment']}</strong></div>
                          <div class='row'><span>Ship to</span><strong>{$data['address']}</strong></div>
                        </div>
                        <a href='" . (getSetting('site_url')?:'https://onlinelambo.com') . "/admin/orders.php' class='btn' style='background:#a78bfa;color:#000'>View in Admin Panel →</a>
                      </div>
                      <div class='footer'>OnlineLambo Admin Notification</div>
                    </div>"
                ];
        }

        return ['subject'=>'OnlineLambo Notification','html'=>'<p>No template found.</p>'];
    }

    public static function send(string $to, string $to_name, string $type, array $data): bool {
        $tpl = self::getTemplate($type, $data);
        $from_name  = getSetting('site_name') ?: 'OnlineLambo';
        $from_email = getSetting('contact_email') ?: 'noreply@onlinelambo.com';

        // Strip CR/LF so a stray newline in a name/email can't inject extra mail headers.
        $to_name    = str_replace(["\r", "\n"], '', $to_name);
        $to         = str_replace(["\r", "\n"], '', $to);
        $from_name  = str_replace(["\r", "\n"], '', $from_name);
        $from_email = str_replace(["\r", "\n"], '', $from_email);

        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            "From: $from_name <$from_email>",
            "Reply-To: $from_email",
            "X-Mailer: OnlineLambo v1.0",
        ]);

        return @mail(
            "$to_name <$to>",
            $tpl['subject'],
            $tpl['html'],
            $headers
        );
    }

    // ── Trigger helpers (called from other PHP files) ──────────────────────

    public static function orderPlaced(int $order_id): void {
        try {
            $db    = DB::getInstance();
            $order = $db->query("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) as cname, u.email as uemail FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?",[$order_id])->fetch();
            if(!$order) return;

            $items = $db->query("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?",[$order_id])->fetchAll();

            $email = $order['guest_email'] ?: $order['uemail'];
            $name  = $order['cname'] ?: 'Customer';
            $addr  = "{$order['shipping_address1']}, {$order['shipping_city']}, {$order['shipping_state']}";
            $site  = getSetting('site_url') ?: 'https://onlinelambo.com';

            // Email customer
            if($email){
                self::send($email, $name, 'order_placed', [
                    'order_num'   => $order['order_number'],
                    'items'       => $items,
                    'total'       => number_format($order['total'],2),
                    'shipping'    => number_format($order['shipping'],2),
                    'tax'         => number_format($order['tax'],2),
                    'payment'     => ucfirst($order['payment_method']),
                    'address'     => $addr,
                    'track_url'   => "$site/track-order.php?order={$order['order_number']}",
                ]);
            }

            // Notify admin
            $admin_email = getSetting('contact_email') ?: 'admin@onlinelambo.com';
            self::send($admin_email, 'Admin', 'admin_new_order', [
                'order_num' => $order['order_number'],
                'customer'  => $name,
                'email'     => $email,
                'phone'     => $order['phone'] ?? '',
                'items'     => $items,
                'total'     => number_format($order['total'],2),
                'payment'   => ucfirst($order['payment_method']),
                'address'   => $addr,
            ]);

        } catch(Exception $e){ error_log("Mail error: ".$e->getMessage()); }
    }

    public static function orderStatusChanged(int $order_id, string $new_status): void {
        try {
            $db    = DB::getInstance();
            $order = $db->query("SELECT o.*, CONCAT(u.first_name,' ',u.last_name) as cname, u.email as uemail FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?",[$order_id])->fetch();
            if(!$order) return;

            $email = $order['guest_email'] ?: $order['uemail'];
            $name  = $order['cname'] ?: 'Customer';
            $site  = getSetting('site_url') ?: 'https://onlinelambo.com';

            if($email){
                self::send($email, $name, 'order_status', [
                    'order_num' => $order['order_number'],
                    'status'    => $new_status,
                    'tracking'  => $order['tracking_number'] ?? '',
                    'track_url' => "$site/track-order.php?order={$order['order_number']}",
                ]);
            }
        } catch(Exception $e){ error_log("Mail error: ".$e->getMessage()); }
    }

    public static function welcomeEmail(int $user_id): void {
        try {
            $db   = DB::getInstance();
            $user = $db->query("SELECT * FROM users WHERE id=?",[$user_id])->fetch();
            if(!$user) return;
            self::send($user['email'], $user['first_name'], 'welcome', [
                'name' => $user['first_name'],
            ]);
        } catch(Exception $e){ error_log("Mail error: ".$e->getMessage()); }
    }
}

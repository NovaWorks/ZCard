<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/**
 * 店铺外观配置辅助(spec §3.3, group=storefront)。
 * 读写 settings 表;提供默认值。
 */
class StorefrontConfig
{
    public const SECRET_MASK = '••••••••';

    /** 必须加密保存且不得通过接口回显的配置。 */
    private const SECRET_KEYS = [
        'card_encryption_key',
        'mail_password',
        'sms_access_key',
        'sms_access_secret',
        'admin_alert_tg_token',
        'admin_alert_wecom_webhook',
    ];

    /** 前台确实需要的公开配置白名单。 */
    private const PUBLIC_KEYS = [
        'category_nav_style', 'list_default_view', 'grid_columns', 'page_size', 'default_order',
        'show_stock', 'show_sales', 'show_price', 'show_description', 'show_reviews',
        'show_out_of_stock', 'allow_post_review', 'review_need_audit', 'show_featured',
        'featured_count', 'show_hot_tags', 'hot_tag_categories', 'order_query_password',
        'order_query_faqs', 'trade_captcha', 'order_close_minutes', 'contact_type',
        'guest_checkout', 'require_contact', 'register_open', 'register_type',
        'captcha_register', 'captcha_login', 'username_min_length', 'forget_type',
        'maintenance_mode', 'maintenance_message',
        'site_notice', 'site_name', 'site_url', 'site_logo', 'site_favicon', 'site_description', 'site_keywords',
        'brand_slogan', 'brand_slogan_en', 'brand_secure', 'brand_secure_en',
        'brand_privacy', 'brand_privacy_en', 'footer_about', 'footer_links',
        'footer_contact', 'footer_social', 'footer_help_links', 'footer_copyright',
        'service_widget', 'analytics',
        'cash_min', 'cash_fee', 'cash_type_alipay', 'cash_type_wechat', 'cash_type_usdt',
        'base_currency', 'default_display_currency', 'enabled_languages', 'default_language',
        'distribution_enabled', 'subsite_enabled',
    ];

    /** 所有配置 key 及默认值 */
    public static function defaults(): array
    {
        return [
            'category_nav_style' => 'pills',
            'list_default_view' => 'grid',
            'grid_columns' => 4,
            'page_size' => 12,
            'default_order' => 'newest',
            'show_stock' => true,
            'show_sales' => true,
            'show_price' => true,
            'show_description' => true,
            'show_reviews' => false,
            // 是否显示缺货商品:false 时前台列表/推荐不展示库存为 0 的商品
            'show_out_of_stock' => true,
            'allow_post_review' => true,
            'review_need_audit' => true,
            'show_featured' => true,
            'featured_count' => 8,
            'show_hot_tags' => true,
            'hot_tag_categories' => [],
            'order_query_password' => true,
            // 订单查询页常见问题(后台可配置,前台优先展示;空则回退前台内置文案)
            'order_query_faqs' => [
                ['q' => '下单后多久能收到卡密?', 'a' => '付款成功后系统自动发货,通常几秒内即可在订单中查看并复制卡密。如遇高峰可能略有延迟,请耐心刷新订单页面。'],
                ['q' => '找不到订单怎么办?', 'a' => '请确认输入的订单号或联系方式与下单时完全一致。使用邮箱或手机号可查询该联系方式下的全部历史订单。'],
                ['q' => '已付款但看不到卡密?', 'a' => '在订单卡片中点击「查看卡密」即可展开并复制。若订单显示已支付但仍无卡密内容,可能是库存补货中,请联系在线客服处理。'],
                ['q' => '订单各状态是什么意思?', 'a' => '待支付:订单已创建但未完成付款;已支付:付款成功,卡密已自动发货;已关闭:超时未支付,系统自动取消并释放库存。'],
                ['q' => '购买的卡密无法使用怎么办?', 'a' => '请先核对卡密是否完整复制(注意前后空格)。若确认卡密无效,请保留订单号和卡密截图,第一时间联系客服,核实后可补发或退款。'],
                ['q' => '可以申请退款吗?', 'a' => '虚拟商品具有可复制性,原则上卡密一经查看不支持无理由退款。如遇卡密本身质量问题,请联系客服核实处理。'],
            ],
            'trade_captcha' => true,
            'order_close_minutes' => 15,
            // 慢支付通道(USDT 链上)未结流水的关单宽限分钟(安全审计 H-8):
            // 到账常超常规关单时间,宽限期内不自动关单,防止付款成功但订单已关、永不发货。
            'slow_channel_close_grace_minutes' => 60,
            'contact_type' => 'email',
            'guest_checkout' => true,
            'require_contact' => true,

            // 安全与注册设置
            'register_open' => true,
            'register_type' => 'email',
            'captcha_register' => true,
            'captcha_login' => true,
            'username_min_length' => 3,
            'forget_type' => 'email',

            // 卡密加密(M-9:密钥存在时默认开启——安装器已写入 CARD_ENCRYPTION_KEY,
            // 明文落库会随 DB 备份/注入直接泄露库存;后台仍可显式关闭)
            'card_encryption_enabled' => (bool) env('CARD_ENCRYPTION_KEY'),
            // 卡密加密密钥(存 Crypt 密文;开启时必填;变更会导致已加密卡密无法解密)
            'card_encryption_key' => '',

            // 系统运维
            'maintenance_mode' => false,
            'maintenance_message' => '系统维护中,请稍后再来访问。',
            // 支付回调公网入口;留空时根据当前访问域名/site_url 自动生成。
            'payment_callback_domain' => '',
            'site_notice' => '',

            // 站点与页脚信息(全前台通用,后台「店铺设置-站点信息」编辑)
            'site_name' => 'ZCard',
            'site_url' => '',
            'site_logo' => '',
            // 站点图标(favicon,浏览器标签页;留空回退 site_logo)
            'site_favicon' => '',
            'site_description' => 'ZCard — 现代化插件制虚拟商品自动发卡平台,7×24 小时极速发货,安全可靠。',
            'site_keywords' => '虚拟商品,自动发卡,卡密,游戏账号,会员充值',
            // 顶部品牌条文案(后台可自定义;英文留空回退中文;中文留空回退前端 i18n 默认)
            'brand_slogan' => '全球领先的虚拟商品自动发卡平台 · 7×24 小时极速发货',
            'brand_slogan_en' => 'Leading virtual goods auto-delivery platform · 24/7 instant dispatch',
            'brand_secure' => '安全支付',
            'brand_secure_en' => 'Secure payment',
            'brand_privacy' => '隐私保护',
            'brand_privacy_en' => 'Privacy protected',
            'footer_about' => 'ZCard 是现代化的插件制虚拟商品自动发卡平台,7×24 小时极速发货、安全可靠,为您提供优质的数字商品购物体验。',
            'footer_links' => [
                ['title' => '首页', 'url' => '/'],
                ['title' => '订单查询', 'url' => '/orders/query'],
                ['title' => '用户登录', 'url' => '/login'],
                ['title' => '用户注册', 'url' => '/register'],
            ],
            'footer_contact' => [
                ['label' => '客服', 'value' => ''],
                ['label' => '客服邮箱', 'value' => 'support@example.com'],
                ['label' => '工作时间', 'value' => '7×24 小时'],
                ['label' => 'Telegram', 'value' => ''],
            ],
            'footer_social' => [
                ['name' => 'Telegram 群', 'icon' => '✈️', 'url' => ''],
                ['name' => 'QQ 群', 'icon' => '💬', 'url' => ''],
                ['name' => '微信', 'icon' => '🟢', 'url' => ''],
                ['name' => 'Discord', 'icon' => '🎮', 'url' => ''],
            ],
            // 帮助中心(页脚栏4):后台可配置的链接/文本列表
            // title 为默认语言标题;title_en 为英文标题(前台英文界面时显示,缺省回退 title)
            'footer_help_links' => [
                ['title' => '常见问题', 'title_en' => 'FAQ', 'url' => '/orders/query'],
                ['title' => '购买须知', 'title_en' => 'Purchase Guide', 'url' => ''],
            ],
            'footer_copyright' => '© 2026 ZCard · 现代化插件制自动发卡系统',
            // 【已弃用,仅用于迁移】v1.12.55 起不再下发/注入,由下方结构化的 analytics 取代。
            // 存量数据由迁移搬入 analytics.script(保持关闭,需管理员确认白名单后手动启用)。
            'footer_analytics' => '',

            // 站点统计代码(issue #39):GA4/百度统计等安装代码,经受信域名白名单编译后
            // 由同源端点 /api/settings/analytics-script 下发,CSP 仅在启用时按白名单放宽。
            'analytics' => [
                'enabled' => false,
                'script' => '',
            ],
            // 统计脚本受信域名白名单:脚本内引用的外部主机必须在此列表(默认含 GA4/百度统计官方域名)。
            'analytics_allowed_hosts' => AnalyticsScript::DEFAULT_ALLOWED_HOSTS,

            // 右下角在线客服浮窗(issue #7)
            // script:Chatwoot/Crisp 等第三方客服代码,原样注入;links:可跳转的客服链接列表
            'service_widget' => [
                'enabled' => false,
                'title' => '在线客服',
                'title_en' => 'Customer Service',
                'links' => [
                    ['label' => 'Telegram', 'url' => ''],
                    ['label' => 'Discord', 'url' => ''],
                    ['label' => '客服邮箱', 'url' => ''],
                ],
                'script' => '',
            ],
            // 客服脚本受信域名白名单(安全审计 M2):脚本内引用的外部主机必须在此列表。
            'service_widget_allowed_hosts' => ServiceWidgetScript::DEFAULT_ALLOWED_HOSTS,

            // 管理员登录安全告警(issue #6):渠道配置非空即启用;总开关 admin_alert_enabled
            'admin_alert_enabled' => false,
            'admin_alert_email' => '',
            'admin_alert_tg_token' => '',
            'admin_alert_tg_chat_id' => '',
            'admin_alert_wecom_webhook' => '',

            // 邮件设置(SMTP)
            'mail_enabled' => false,
            'mail_host' => '',
            'mail_port' => 465,
            'mail_encryption' => 'ssl',
            'mail_username' => '',
            'mail_password' => '',
            'mail_from_address' => '',
            'mail_from_name' => 'ZCard',

            // 短信设置(阿里云/腾讯云,从店铺设置配置)
            'sms_enabled' => false,
            'sms_platform' => 'aliyun',
            'sms_access_key' => '',
            'sms_access_secret' => '',
            'sms_sign_name' => '',
            'sms_template_code' => '',           // 验证码模板 CODE
            'sms_delivery_template_code' => '',   // 发货通知模板 CODE

            // 提现设置(预留)
            'cash_min' => 100,
            'cash_fee' => 5,
            'cash_type_alipay' => true,
            'cash_type_wechat' => true,
            'cash_type_usdt' => true,

            // 多货币与多语言
            'base_currency' => 'CNY',
            'default_display_currency' => 'CNY',
            'enabled_languages' => ['zh'],
            'default_language' => 'zh',

            // 会员等级自动升级依据: recharge=按累计充值, consumption=按累计消费
            'member_upgrade_basis' => 'recharge',

            // 三级分销
            'distribution_enabled' => false,
            'distribution_rate_l1' => 10,   // 百分比(10 = 10%)
            'distribution_rate_l2' => 5,
            'distribution_rate_l3' => 2,

            // 分站
            'subsite_enabled' => false,
            'subsite_default_confirm_days' => 7,
            'subsite_subdomain_base' => '',

            // 货源对接(spec §8.5) —— 网页可配,取代 .env 的 ZCARD_SUPPLY_*
            'supply_enabled' => false,            // 总开关(原 ZCARD_SUPPLY)
            'supply_upstream_enabled' => true,    // 作为下游拿货(原 ZCARD_SUPPLY_UPSTREAM)
            'supply_supplier_enabled' => true,    // 作为上游供货(原 ZCARD_SUPPLY_SUPPLIER)
            'supply_nonce_store' => 'cache',      // 防重放存储: cache|redis|database(原 ZCARD_SUPPLY_NONCE_STORE)
            'supply_rate_limit' => 60,            // 供货API限流: 每账号每分钟(原 ZCARD_SUPPLY_RATE_LIMIT)
            'supply_timestamp_skew' => 300,       // 签名时间窗口秒(原 ZCARD_SUPPLY_TS_SKEW)
            // 自助供货自动审核(安全审计 H-2):true=注册用户自助开通即审核通过(注册即享供货价);
            // false=需管理员在后台审核通过后才能调用供货 API。默认关(先审后用)。
            'supply_auto_approve' => false,
        ];
    }

    /** 取全部配置(合并默认值),数组返回 */
    public static function all(): array
    {
        $rows = Setting::where('group', 'storefront')->get()->keyBy('key');
        $merged = self::defaults();
        foreach ($merged as $key => $default) {
            if (isset($rows[$key])) {
                $merged[$key] = $rows[$key]->value;
            }
        }

        foreach (self::SECRET_KEYS as $key) {
            if (! empty($merged[$key])) {
                $merged[$key] = self::SECRET_MASK;
            }
        }

        return $merged;
    }

    /** 公开前台配置：严格白名单，并在返回前清理富文本和 URL。 */
    public static function public(): array
    {
        $config = array_intersect_key(self::all(), array_flip(self::PUBLIC_KEYS));
        $config['maintenance_mode'] = (bool) $config['maintenance_mode'];
        // 未开始维护时，不公开后台预先编辑的维护文案。
        $config['maintenance_message'] = $config['maintenance_mode'] ? (string) $config['maintenance_message'] : '';
        $config['site_notice'] = HtmlContentSanitizer::sanitize((string) ($config['site_notice'] ?? ''));

        foreach (['site_url', 'site_logo', 'site_favicon'] as $key) {
            $config[$key] = self::safePublicUrl((string) ($config[$key] ?? ''));
        }
        foreach (['footer_links', 'footer_social', 'footer_help_links'] as $key) {
            $config[$key] = array_map(function ($item) {
                if (is_array($item) && array_key_exists('url', $item)) {
                    $item['url'] = self::safePublicUrl((string) $item['url']);
                }

                return $item;
            }, is_array($config[$key] ?? null) ? $config[$key] : []);
        }

        // 客服浮窗链接同样做安全 URL 清洗
        $widget = $config['service_widget'] ?? null;
        if (is_array($widget)) {
            $widget['links'] = array_map(function ($item) {
                if (is_array($item) && array_key_exists('url', $item)) {
                    $item['url'] = self::safePublicUrl((string) $item['url']);
                }

                return $item;
            }, is_array($widget['links'] ?? null) ? $widget['links'] : []);
            // 原始安装代码由同源 JS 端点返回，公开 JSON 只告诉前端是否启用原生客服。
            // 修复(2026-08-14):script_configured 以「编译结果非空」为准,而非「脚本非空」——
            // 否则脚本被白名单整段丢弃时,前端进入原生模式却加载到空 JS,连兜底链接浮窗都不渲染,
            // 表现为「后台填了客服代码,前台什么都不显示」。编译被丢弃时回退 links 模式。
            $compiled = ServiceWidgetScript::compile($widget, StorefrontConfig::get('service_widget_allowed_hosts'));
            $widget['script_configured'] = trim($compiled) !== '';
            unset($widget['script']);
            $config['service_widget'] = $widget;
        }

        // 统计代码同理(issue #39):公开配置只告诉前端"是否有可执行的统计脚本",
        // 原始脚本一律不下发,由同源端点在编译后返回。
        $analytics = $config['analytics'] ?? null;
        if (is_array($analytics)) {
            $compiled = AnalyticsScript::compile($analytics, StorefrontConfig::get('analytics_allowed_hosts'));
            $config['analytics'] = [
                'enabled' => (bool) filter_var($analytics['enabled'] ?? false, FILTER_VALIDATE_BOOL),
                'script_configured' => trim($compiled) !== '',
            ];
        }

        return $config;
    }

    /** 取单个值 */
    public static function get(string $key): mixed
    {
        if (! array_key_exists($key, self::defaults())) {
            return null;
        }

        $row = Setting::where('group', 'storefront')->where('key', $key)->first();
        $value = $row?->value ?? self::defaults()[$key];

        if (in_array($key, self::SECRET_KEYS, true) && is_string($value) && $value !== '') {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                // 兼容升级前的历史明文，迁移会将其转为密文。
                return $value;
            }
        }

        return $value;
    }

    /**
     * 数值边界(安全审计 M-5):防止越界配置破坏资金/安全逻辑。
     * 格式: key => [min, max],null 表示不设该侧边界。
     */
    private const NUMERIC_BOUNDS = [
        'cash_fee' => [0, null],
        'cash_min' => [0, null],
        'distribution_rate_l1' => [0, 100],
        'distribution_rate_l2' => [0, 100],
        'distribution_rate_l3' => [0, 100],
        'supply_rate_limit' => [1, 60000],
        'supply_timestamp_skew' => [30, 86400],
        'order_close_minutes' => [1, 1440],
        'slow_channel_close_grace_minutes' => [5, 1440],
        'recharge_max_amount' => [0.01, null],
        'username_min_length' => [1, 30],
    ];

    /** 批量保存 */
    public static function setMany(array $kv): void
    {
        $defaults = self::defaults();
        foreach ($kv as $key => $value) {
            if (! array_key_exists($key, $defaults)) {
                continue;
            }

            if (in_array($key, self::SECRET_KEYS, true)) {
                if ($value === null || $value === '' || $value === self::SECRET_MASK) {
                    continue;
                }
                $value = Crypt::encryptString((string) $value);
            }

            if ($key === 'site_notice') {
                $value = HtmlContentSanitizer::sanitize((string) $value);
            }

            // 数值边界校验:越界直接 422,不落库。
            if (array_key_exists($key, self::NUMERIC_BOUNDS) && is_numeric($value)) {
                [$min, $max] = self::NUMERIC_BOUNDS[$key];
                $num = (float) $value;
                if (($min !== null && $num < $min) || ($max !== null && $num > $max)) {
                    $range = ($min !== null ? "不小于 {$min}" : '').($max !== null ? ($min !== null ? ' 且 ' : '')."不大于 {$max}" : '');
                    throw ValidationException::withMessages([
                        $key => ["配置项 {$key} 取值越界:{$range}"],
                    ]);
                }
            }

            Setting::updateOrCreate(
                ['key' => $key, 'group' => 'storefront'],
                ['value' => $value]
            );
        }
    }

    private static function safePublicUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || (str_starts_with($url, '/') && ! str_starts_with($url, '//')) || str_starts_with($url, '#')) {
            return $url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $url : '';
    }
}

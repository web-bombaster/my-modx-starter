<?php
/**
 * ClientConfig groups (docs/decisions/tz.md §9.2).
 * Skeleton stage 4: applied by site-bootstrap.php.
 */

return [
    'Контакты' => [
        'contact_phone' => ['Телефон', 'textfield', '+7 (900) 000-00-00'],
        'contact_phone_link' => ['Телефон для tel:', 'textfield', 'tel:+79000000000'],
        'contact_email' => ['Email', 'textfield', 'hello@example.com'],
        'contact_address' => ['Адрес', 'textarea', ''],
        'contact_schedule' => ['График работы', 'textfield', 'Пн–Пт, 9:00–18:00'],
        'social_telegram' => ['Telegram', 'textfield', ''],
        'social_whatsapp' => ['WhatsApp', 'textfield', ''],
        'social_vk' => ['ВКонтакте', 'textfield', ''],
    ],
    // SEO-настройки живут в SEO Suite (tools/bootstrap/seosuite.php),
    // а не в ClientConfig: не дублируем конкурирующие поля.
    'Шаблон' => [
        'brand_name' => ['Название бренда', 'textfield', 'MODX Starter'],
        'brand_tagline' => ['Слоган', 'textfield', ''],
        'brand_logo' => ['Логотип', 'image', 'assets/images/logo.svg'],
        'layout_header_cta_text' => ['Текст CTA в шапке', 'textfield', 'Связаться'],
        'layout_header_cta_url' => ['Ссылка CTA в шапке', 'textfield', '#'],
        'footer_legal' => ['Юридический текст', 'textarea', ''],
    ],
];

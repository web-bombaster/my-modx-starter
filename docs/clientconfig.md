# ClientConfig

Единое место клиентских данных.

## Группы

- **Контакты:** телефоны, email, адрес, график, соцсети.
- **SEO:** суффикс title, description по умолчанию, OG, подтверждения, глобальный noindex.
- **Шаблон:** бренд, логотип, theme-color, CTA, юридический текст.

Группа «Формы» и другие добавляются после анализа макета, если нужны.

## Использование

```fenom
<a href="{$_modx->config.contact_phone_link}">{$_modx->config.contact_phone}</a>
<img src="{$_modx->config.brand_logo}" alt="{$_modx->config.brand_logo_alt}">
```

```php
$phone = $modx->getOption('contact_phone');
```

## Правила

- не хранить пароли/API-ключи;
- не дублировать контакты в TV/чанках;
- `xtype` — `textfield`, не `text`;
- значение менять только если новое/пустое/`--force`;
- после bootstrap очищать кэш ClientConfig.

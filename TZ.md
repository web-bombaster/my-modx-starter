J# Техническое задание: `my-modx-starter`

**Статус:** черновик для обсуждения  
**Дата:** 2026-12-08 (обновлено 2026-12-09)  
**Основа:** [`modx-starter`](../modx-starter/) (MODX Revolution 3.2.4, Deploy Local, Docker)  
**Цель:** новый стартовый набор для быстрого развёртывания проектов на MODX 3 с преднастройками, Fenom, ClientConfig, готовыми `robots.txt` / `sitemap.xml` и инструкциями для ИИ-агентов по интеграции вёрстки.

---

## 0. Краткое резюме

Стартер должен делать «из коробки»:

1. Стартер поставляется **без MODX**. При первом запуске проекта скачивать официальную **Advanced**-сборку MODX Revolution 3, устанавливать её локально через Deploy Local (`dl`) + Docker с переименованными служебными каталогами и своим префиксом таблиц, а после установки коммитить полученную раскладку (`core/`, `manager`/`connectors`, корневые файлы) в Git проекта. Установщик в Git не попадает.
2. Применять набор системных настроек: ЧПУ, шаблон по умолчанию, часовой пояс, Fenom, кэш, SEO-базис, схема URL - full.
3. Включать **Fenom** для шаблонов и чанков (через pdoTools 3) и использовать его как основной синтаксис сайта.
4. Создавать **ClientConfig** с группами «Контакты» (все, что относится к контактам - телефоны, почта, соцсети), «SEO» (должно быть поле с галочкой для запрета индексации всего сайта), «Шаблон» (поля для редактирования чего-то типа копирайта) и выводить значения в шаблоне через `{$_modx->config.*}`. Точный список полей для ClientConfig будет согласован после анализа макета с помощью ИИ перед интеграцией.
5. Создавать ресурсы **`robots.txt`** (content-type `text/plain`) и **`sitemap.xml`** (content-type `XML`, на базе `pdoSitemap` из pdoTools).
6. Хранить шаблоны, чанки и сниппеты в Git как static elements.
7. Содержать тонкие `README.md` и `AGENTS.md` в корне, полные правила и справочники в `docs/`, правила `.cursor/rules/` и отдельный промпт для ИИ-агента по интеграции вёрстки из `verstka/`.
8. Сохранять подходы `modx-starter`: Docker/`dl`, отвязка Git от стартера, дампы БД для переноса офис ↔ дом, идемпотентные bootstrap-скрипты.
9. Формализовать интеграцию вёрстки как двухфазный процесс: агент анализирует `verstka/` и готовит отдельное **ТЗ на интеграцию**, разработчик утверждает его статусом в шапке, и только после этого создаются чанки, поля и пр. (§20).

**Про Advanced:** Advanced — та же MODX, но установщик поддерживает нестандартные пути `manager/` и `connectors/`, имя config-файла и размещение `core/`. Это то, что нужно для переименования служебных каталогов и своего префикса таблиц. Advanced-архив самодостаточен: на верхнем уровне в нём `core/` и `setup/`, а файлы `manager/`/`connectors/`/корня устанавливаются из `core/packages/core.transport.zip` в заданные пути при `inplace=0`. Traditional не нужен. Подробности — §3.

---

## 1. Что берём из `modx-starter`

| Что | Как используем |
|-----|----------------|
| Docker через Deploy Local (`dl`) | Сохраняем: `dl up/down/exec`, `start-local.sh` |
| CLI-установка MODX | Сохраняем: `generate-setup-config.php`, `setup/index.php --installmode=new` |
| Отвязка Git от стартера | Сохраняем, но делаем имя стартера настраиваемым |
| `PACKAGES.md` с матрицей MODX 3 | Переносим в `docs/packages.md`, расширяем пояснениями по Fenom/ClientConfig/pdoSitemap |
| `AGENTS.md` и `.cursor/rules/` | Полные правила — `docs/agents.md`, в корне — короткий `AGENTS.md`-указатель |
| Static elements + sync | Сохраняем путь `assets/static/elements/` |
| `tools/*.sh` | Сохраняем `db-dump.sh`, `db-restore.sh`, `sync-static.sh`, добавляем `fetch-modx.sh` (первичная заливка и обновление ядра) и `verify.sh` |
| Идемпотентные bootstrap-скрипты | Развиваем в модульный `tools/site-bootstrap.php` |
| Перенос БД офис ↔ дом | Сохраняем через `dumps/` |
| `.env.example` | Расширяем: версия/сборка MODX, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX`, `MODX_CONFIG_KEY`, `APP_ENV`, имя сайта |

---

## 2. Что меняем принципиально

1. **Стартер без MODX, проект — с MODX в Git (решение 2026-12-09).** Исходный стартер содержит только проект: элементы, ассеты, настройки, bootstrap, документацию, transport.zip extras. При первом запуске `fetch-modx.sh` скачивает advanced-архив, `first-run.sh` устанавливает MODX, после чего `start-local.sh` коммитит полученную раскладку: `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые `index.php`/`config.core.php`/`ht.access`. Установщик `setup/` в Git не хранится и удаляется после установки. Не коммитятся runtime и секреты: `core/config/${MODX_CONFIG_KEY}.inc.php`, `core/cache/`, `setup/`, `.env`, дампы. Клон репозитория уже инициализированного проекта содержит ядро и не скачивает его; установщик доставляется только чтобы выполнить install/upgrade.
2. **Новая структура внутри `assets/static/elements/`.** Путь остаётся как в `modx-starter`; меняется внутренняя раскладка папок (см. §11).
3. **Fenom как основной синтаксис.** Шаблоны и чанки сайта пишутся на Fenom; MODX-теги `[[...]]` в них не используются (кроме документированных исключений вроде FormIt).
4. **ClientConfig — единый источник клиентских настроек.** Телефоны, соцсети, SEO, логотип, тексты подвала — не хардкодятся в чанках. Email/тема форм добавляются отдельной группой только если формы есть в макете.
5. **`robots.txt` и `sitemap.xml` — ресурсы MODX,** а не физические файлы. Это позволяет редактировать их из manager и строить sitemap динамически.
6. **Появляется слой документации для ИИ:** `docs/agents.md`, `docs/fenom.md`, `docs/clientconfig.md`, `docs/seo.md`, `docs/ai/layout-integration.md`, обновлённые `.cursor/rules/`.
7. **Меняется `.gitignore`:** ядро MODX, появившееся после первого запуска проекта, и изображения сайта коммитятся; установщик (`setup/`) не коммитится — скачивается по требованию и удаляется; исключаются runtime и секреты (`core/config/*.inc.php`, `core/cache/`, `.env`, дампы). Это исправляет известную ловушку старого стартера с картинками.

---

## 3. Выбор сборки: Traditional vs Advanced

### 3.1. Отличия

| | Traditional | Advanced |
|---|---|---|
| Состав архива | `core/`, `manager/`, `connectors/`, `setup/`, корневые файлы | `core/`, `setup/` |
| manager/connectors | готовые каталоги в архиве | файлы внутри `core/packages/core.transport.zip` (vehicles), устанавливаются в заданные пути |
| Пути manager/connectors | стандартные | можно задать свои path + URL |
| Имя config-файла (`MODX_CONFIG_KEY`) | `config` | можно изменить; в стартере `config-LicVSn` |
| Размещение `core/` | в каталоге сайта | можно вынести/указать отдельно |
| Префикс таблиц | задаётся в setup | задаётся в setup |
| Сложность установки | минимальная | средняя: задать пути и `inplace=0`/`unpacked=0` |

Файлы в итоге аналогичные; Advanced даёт больше гибкости в раскладке. Для задачи «переименовать `manager`/`connectors` и задать свой префикс таблиц» подходит именно Advanced.

### 3.2. Что показала проверка архивов (2026-12-08)

- `modx-3.2.4-pl-advanced.zip` — 15.9 МБ, верхний уровень: `core/`, `setup/`.
- `modx-3.2.4-pl.zip` — 24.8 МБ, верхний уровень: `core/`, `manager/`, `connectors/`, `setup/`, `index.php`, `config.core.php`, `ht.access`.
- В `setup/includes/config.core.php` advanced-сборки: `define('MODX_SETUP_KEY', '@advanced@')`.
- Внутри `core/packages/core.transport.zip`:
  - manager-файлы — `modContext`-vehicles с target `MODX_MANAGER_PATH`;
  - connectors-файлы — `xPDOFileVehicle` с target `MODX_CONNECTORS_PATH`;
  - корневые `index.php`, `config.core.php`, `ht.access` — `modContext` web с target `MODX_BASE_PATH`.
- При `inplace=0` установщик устанавливает эти файлы в заданные `context_mgr_path`/`context_connectors_path`/`context_web_path`.
- При `unpacked=0` установщик сам распаковывает `core.transport.zip`.

**Вывод:** advanced-архив **самодостаточен**. Traditional не нужен: `manager/` и `connectors/` создаются установщиком из core-пакета в нужных каталогах.

### 3.3. Как это делает стартер

1. Стартер не содержит MODX. При первом запуске `fetch-modx.sh` скачивает advanced-архив и распаковывает `core/` и `setup/`; после install `start-local.sh` коммитит `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/` и корневые файлы в Git проекта.
2. При отсутствии config-файла `first-run.sh` использует runtime `/setup/`, доставленный `fetch-modx.sh` (или `MODX_ZIP_PATH`), и удаляет его после установки.
3. Генерирует `setup/config.xml` с:
   - `context_mgr_path` / `context_mgr_url` (из `MODX_MANAGER_DIR`);
   - `context_connectors_path` / `context_connectors_url` (из `MODX_CONNECTORS_DIR`);
   - `table_prefix` из `MODX_TABLE_PREFIX`;
   - `core_path`, `context_web_path` и остальными путями;
   - **`inplace=0`** — при первой установке установщик создаёт manager/connectors/корневые файлы;
   - **`unpacked=0`** — при первой установке установщик распаковывает `core.transport.zip`.
4. Запускает advanced-установщик (`@advanced@`) в CLI: `php setup/index.php --installmode=new --config=setup/config.xml`.
5. Удаляет runtime `/setup/` и проверяет: `${MODX_MANAGER_DIR}/` открывается, `${MODX_CONNECTORS_DIR}/system/phpthumb.php` существует, `${MODX_CONNECTORS_DIR}/config.core.php` существует; если имена не `manager`/`connectors`, старые `/manager/` и `/connectors/` отсутствуют.

> В клоне репозитория уже инициализированного проекта (`core/` и manager/connectors есть, а config-файл — нет, он не в Git) first-run использует `inplace=1`/`unpacked=1`; `inplace=0`/`unpacked=0` — только при первой установке или восстановлении manager/connectors из `core.transport.zip`.

### 3.4. Префикс таблиц

Префикс таблиц задаётся в setup и в Traditional, и в Advanced. В стартере он уже вынесен в `.env`:

```dotenv
MODX_TABLE_PREFIX=aR4huh_
```

Для стартера выбран `aR4huh_`; в конкретном проекте можно переопределить. Это не причина выбирать Advanced, но с Advanced это сочетается с переименованием каталогов.

### 3.5. Рекомендация

- **По умолчанию:** `MODX_DISTRIBUTION=advanced`.
- **Каталоги по умолчанию:** `MODX_MANAGER_DIR=xf44GrsdzKvq`, `MODX_CONNECTORS_DIR=PS7YoOo80` (можно вернуть `manager`/`connectors`).
- **Fallback:** `MODX_DISTRIBUTION=traditional` — стандартная установка без переименования.
- Переименование каталогов — это «security through obscurity»; оно не заменяет сильный пароль, 2FA и ограничение доступа к manager.

### 3.6. Решено

Имена по умолчанию:

```dotenv
MODX_MANAGER_DIR=xf44GrsdzKvq
MODX_CONNECTORS_DIR=PS7YoOo80
MODX_TABLE_PREFIX=aR4huh_
```

`MODX_CONFIG_KEY` также переименован:

```dotenv
MODX_CONFIG_KEY=config-LicVSn
```

Соответственно config-файл называется `core/config/config-LicVSn.inc.php`, а кэш — `core/cache/config-LicVSn/`.

---

## 4. Целевая структура репозитория

Ниже — состояние **после первого запуска проекта**. Исходный стартер этих каталогов не содержит: `start-local.sh` скачивает и устанавливает MODX, после чего раскладка коммитится в проект (см. §5–§6).

```
my-modx-starter/
├── .env.example
├── .gitignore
├── README.md                     # краткий вход: что это, быстрый старт, ссылки
├── AGENTS.md                     # краткий AI-указатель на docs/agents.md
├── start-local.sh
│
├── core/                         # MODX core (появляется после первого запуска, коммитится)
├── ${MODX_MANAGER_DIR}/          # manager, переименованный (после init, в Git)
├── ${MODX_CONNECTORS_DIR}/       # connectors, переименованный (после init, в Git)
├── index.php                     # корневые файлы установки (после init, в Git)
├── config.core.php
├── ht.access
│
├── assets/                       # публичные ассеты
│   ├── css/
│   ├── js/
│   ├── images/
│   ├── fonts/
│   ├── components/.gitkeep       # runtime extras, не коммитить содержимое
│   └── static/
│       ├── .htaccess             # deny direct HTTP access to sources
│       └── elements/             # static elements (источник правды)
│           ├── templates/        # шаблоны для разных типов страниц
│           │   ├── base.template.tpl
│           │   ├── home.template.tpl
│           │   └── contacts.template.tpl
│           ├── chunks/
│           │   ├── layout/       # head, header, footer, scripts
│           │   ├── menu/         # menu_outer, menu_row, menu_parent (если меню на pdoMenu)
│           │   ├── blocks/       # секции страниц и переиспользуемые блоки (home_*, contacts_*, hero, faq, cta)
│           │   ├── forms/        # FormIt markup + emailTpl
│           │   ├── tpl/          # row-tpl для getImageList/pdoResources
│           │   └── common/       # крошки, disclaimer, общие куски
│           ├── snippets/
│           │   └── site/         # только свои сниппеты сайта
│           └── manifest.json
│
├── packages/                     # transport.zip extras (последние MODX 3-совместимые версии)
│   ├── pdotools-3.1.0-pl.transport.zip
│   └── ...
│
├── tools/
│   ├── fetch-modx.sh             # скачать/распаковать MODX
│   ├── first-run.sh              # install + extras + sync + bootstrap
│   ├── generate-setup-config.php
│   ├── install-extras.php        # читает packages/
│   ├── modx-sync-static-elements.php
│   ├── sync-static.sh            # import/export, путь assets/static/elements/
│   ├── site-bootstrap.php        # точка входа bootstrap
│   ├── bootstrap/
│   │   ├── lib.php               # upsert-хелперы
│   │   ├── settings.php          # системные настройки
│   │   ├── fenom.php             # pdotools_fenom_*
│   │   ├── clientconfig.php      # группы и ключи ClientConfig
│   │   ├── content-types.php     # HTML/Text/XML расширения
│   │   ├── resources.php         # robots, sitemap, privacy (ресурс menu не создаётся)
│   │   └── tvs.php               # опционально: базовые TV
│   ├── post-install.php          # home, default_template, HTTPS proxy
│   ├── set-site-url.php          # MODX_SITE_URL/HTTP_HOST/BASE_URL после переноса
│   ├── db-dump.sh
│   ├── db-restore.sh
│   └── verify.sh                 # проверка настроек/ресурсов/URL
│
├── docs/
│   ├── README.md                 # индекс документации
│   ├── agents.md                 # полные правила для ИИ
│   ├── architecture.md
│   ├── settings.md
│   ├── fenom.md
│   ├── clientconfig.md
│   ├── seo.md
│   ├── deploy.md
│   ├── troubleshooting.md
│   ├── packages.md               # бывший PACKAGES.md
│   ├── static-elements.md        # бывший STATIC_ELEMENTS.md
│   ├── ai/
│   │   ├── layout-integration.md # бывший PROMPT_LAYOUT.md
│   │   └── integration-tz-template.md # шаблон ТЗ на интеграцию (Приложение G)
│   └── decisions/
│       └── tz.md                 # это ТЗ в итоговом стартере
│
├── .cursor/rules/
│   ├── modx-starter.mdc
│   ├── static-elements.mdc
│   ├── fenom.mdc
│   ├── clientconfig.mdc
│   ├── seo.mdc
│   └── verstka-integration.mdc
│
├── verstka/.gitkeep              # эталон вёрстки; удаляется после приёмки интеграции
└── dumps/.gitkeep                # SQL-дампы, в Git не коммитятся
```

В корне остаются только два `.md`:

- `README.md` — короткий вход: что это, требования, быстрый старт, ссылки на `docs/`;
- `AGENTS.md` — короткий указатель для ИИ: 10–20 строк + ссылка на `docs/agents.md`.

Полные правила и справочники — в `docs/`. `.cursor/rules/modx-starter.mdc` с `alwaysApply: true` явно отправляет агента в `docs/agents.md`. Рабочая копия этого ТЗ лежит в `my-modx-starter/TZ.md`; в итоговом стартере — `docs/decisions/tz.md`.

### 4.1. Что хранится и что не хранится в Git (проект после первого запуска)

После первого запуска проекта в Git коммитится раскладка MODX: `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые `index.php`/`config.core.php`/`ht.access`. В исходном стартере этих каталогов нет. Установщик в Git не хранится: `fetch-modx.sh` доставляет `setup/` во временный runtime `/setup/`, который удаляется после install/upgrade. Исключаются runtime и секреты:

```
setup/                              # runtime-установщик, удаляется после install
core/config/${MODX_CONFIG_KEY}.inc.php
core/cache/
core/export/
core/import/
core/xpdo/cache/
assets/cache_image/
.htaccess                           # генерируется из ht.access
core/.htaccess                      # генерируется из core/ht.access
assets/components/*
uploads/
.env
.docker/
dumps/*.sql
```

`core/packages/*.transport.zip` — хранятся вместе с ядром. Это осознанный компромисс: ~13 МБ бинарников, зато extras воспроизводимы и доступны offline. Распакованные `core/packages/<signature>/` не коммитятся (кроме `core/packages/core/`, нужного установщику).

### 4.2. Решение по структуре (согласовано 2026-12-08)

**Static elements остаются в `assets/static/elements/`**, как в `modx-starter`. Путь не меняем — это минимизирует правки sync-скрипта, `.gitignore` и документации. Меняется только внутренняя раскладка папок.

Новая структура внутри:

```
assets/static/elements/
├── templates/
├── chunks/
│   ├── layout/
│   ├── menu/
│   ├── blocks/
│   ├── forms/
│   ├── tpl/
│   └── common/
├── snippets/site/
└── manifest.json
```

`assets/static/` — техническая папка исходников; публичные ассеты (`css/`, `js/`, `images/`, `fonts/`) лежат рядом, в `assets/`. Это компромисс: sync-скрипт уже рассчитан на этот путь, но исходники находятся в web-root. Поэтому обязательно закрыть `assets/static/` от прямого HTTP-доступа через `assets/static/.htaccess` (`Require all denied`), иначе `*.snippet.php` можно запросить напрямую. Файл `assets/static/.htaccess` хранится в Git; корневой `.htaccess` генерируется и в Git не попадает. Правило нужно проверить в `tools/verify.sh`.

---

## 5. Хранение, первичная заливка и обновление MODX

Исходный стартер не содержит MODX. При первом запуске `fetch-modx.sh` скачивает и распаковывает advanced-архив, `first-run.sh` устанавливает MODX, после чего `start-local.sh` коммитит раскладку в проект (см. §4.1). Клон репозитория уже инициализированного проекта ядро не скачивает; установщик доставляется только когда нужно выполнить install/upgrade.

### 5.1. Переменные `.env`

```dotenv
## MODX distribution ##
# 3.2.4 | latest
MODX_VERSION=latest
# advanced | traditional (см. ТЗ §3)
MODX_DISTRIBUTION=advanced

# Имена служебных каталогов (без слешей и "..")
MODX_MANAGER_DIR=xf44GrsdzKvq
MODX_CONNECTORS_DIR=PS7YoOo80

# Префикс таблиц БД
MODX_TABLE_PREFIX=aR4huh_
# Имя config-файла (core/config/<key>.inc.php)
MODX_CONFIG_KEY=config-LicVSn

# Для offline-режима: путь к уже скачанному zip
# MODX_ZIP_PATH=/home/user/downloads/modx-3.2.4-pl-advanced.zip
# Базовый URL официальных сборок
MODX_DOWNLOAD_BASE=https://modx.s3.amazonaws.com/releases

## Окружение ##
APP_ENV=local
SITE_NAME=MODX Starter

## URL окружения (только для tools/set-site-url.php; рантайм MODX читает конфиг) ##
# Полный публичный URL с завершающим слешем. На первой установке можно не задавать.
SITE_URL=https://example.com/
# Хост без схемы — fallback, если SITE_URL не задан (локально — <папка>.localhost)
HTTP_HOST=
# Путь сайта, если он в подкаталоге; обычно /
BASE_URL=/
```

### 5.2. Как определяется «последняя версия»

Используется только `fetch-modx.sh` / `update-modx.sh` при первом запуске проекта или обновлении. В уже инициализированном проекте версия берётся из закоммиченного `core/` и `.env`.

1. Если `MODX_VERSION` — конкретная версия (например `3.2.4`), используем её.
2. Если `MODX_VERSION=latest`:
   - запрашиваем `https://api.github.com/repos/modxcms/revolution/tags?per_page=100`;
   - фильтруем теги вида `vX.Y.Z-pl`;
   - выбираем максимальную стабильную версию;
   - при недоступности API используем `MODX_VERSION_FALLBACK` (например `3.2.4`) и пишем предупреждение.
3. Формируем URL:

```text
Advanced:    ${MODX_DOWNLOAD_BASE}/${version}/modx-${version}-pl-advanced.zip
Traditional: ${MODX_DOWNLOAD_BASE}/${version}/modx-${version}-pl.zip
             (fallback, если MODX_DISTRIBUTION=traditional)
```

Пример: `https://modx.s3.amazonaws.com/releases/3.2.4/modx-3.2.4-pl-advanced.zip`.

> Проверено 2026-12-08: последний стабильный тег — `v3.2.4-pl` (2026-08-26), S3-URL отдаёт `200 OK`.

### 5.3. Скачивание, установка и обновление

`tools/fetch-modx.sh`:

1. Читает `.env`.
2. Режимы:
   - **по умолчанию** (`core/` отсутствует) — первый запуск: скачать архив, распаковать `core/` и runtime `setup/`;
   - **`--setup`** — доставить только установщик в runtime `setup/` (клон репозитория проекта без config-файла);
   - **`--force`** — заменить ядро (обновление версии или восстановление).
3. Определяет версию (`MODX_VERSION` или `latest`).
4. Скачивает zip в `.cache/modx/` (`curl -fL --retry 3`):
   - `advanced`: только advanced;
   - `traditional`: только traditional (fallback).
5. Проверяет целостность: `unzip -t`.
6. Распаковывает во временную папку.
7. Первый запуск:
   - копирует `core/` → `core/`;
   - копирует `setup/` → runtime `/setup/` (gitignored, удаляется после install);
   - manager/connectors и корневые файлы создаст установщик при `inplace=0`/`unpacked=0`;
   - **ничего не коммитит** — коммит делает `start-local.sh` после успешной установки.
8. `--setup`: копирует только `setup/` → runtime `/setup/`; ядро, manager/connectors и config не трогает.
9. `--force` (обновление):
   - заменяет `core/` и manager/connectors из нового архива/`core.transport.zip`;
   - при необходимости доставляет runtime `setup/` для upgrade;
   - патчит `MODX_CONFIG_KEY` в runtime `setup/includes/config.core.php` и корневом `config.core.php`;
   - коммит обновления — отдельный (`chore: update MODX to X.Y.Z`).
   Для `traditional`: копирует `core/`, `manager/`, `connectors/`, корневые файлы; `setup/` доставляется так же.
10. Проверяет `core/docs/version.inc.php` и пишет версию в `.modx-version` (gitignored).
11. Не трогает `core/config/${MODX_CONFIG_KEY}.inc.php`, `core/cache/`, `.env`, `assets/`.
12. Валидирует имена каталогов: только `[a-zA-Z0-9_-]`, без `/`, `..`, пустых значений.

**Критично:** при первой установке — `inplace=0`/`unpacked=0` (установщик создаёт manager/connectors/корневые файлы). В клоне репозитория уже инициализированного проекта, где эти файлы есть, а config-файла нет (он не в Git), — `inplace=1`/`unpacked=1`. Для traditional — `inplace=1`/`unpacked=1`.

**Важно:** все PHP/скрипты (`first-run.sh`, `install-extras.php`, `post-install.php`, sync, bootstrap) должны читать config-файл как `core/config/${MODX_CONFIG_KEY}.inc.php`, а не хардкодить `config.inc.php`.

**Требования к хосту:** `bash`, `git`, `docker`, `dl`; `curl`/`unzip` — только для `fetch-modx.sh`/`update-modx.sh`. Для Windows — WSL2/Git Bash.

### 5.4. Обновление MODX

В v1 — отдельный `tools/update-modx.sh` (или `fetch-modx.sh --force`), который:

- делает дамп БД и предупреждает;
- скачивает новую версию;
- заменяет `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, не трогая `core/config/${MODX_CONFIG_KEY}.inc.php` и `assets/components/`;
- доставляет `setup/` во временный runtime-каталог и запускает его в режиме upgrade;
- удаляет runtime `setup/` после обновления;
- прогоняет extras и bootstrap;
- коммитит обновление отдельным коммитом (`chore: update MODX to X.Y.Z`). Установщик в коммит не попадает.

Автоматическое обновление при каждом `start-local.sh` **не делаем**: это ломает воспроизводимость. Версия фиксируется в `.env` и в закоммиченном `core/`.

### 5.5. Переносимые конфиги (без абсолютных путей)

Все конфиги, которые попадают в Git, должны быть переносимы между машинами: никаких `/Users/...`, `/var/www/...`, `C:\...`. Пути считаются от расположения самого файла.

1. `config.core.php` в корне:

```php
define('MODX_CORE_PATH', __DIR__ . '/core/');
define('MODX_CONFIG_KEY', 'config-LicVSn');
```

2. `${MODX_MANAGER_DIR}/config.core.php` и `${MODX_CONNECTORS_DIR}/config.core.php` — на уровень выше:

```php
define('MODX_CORE_PATH', dirname(__DIR__) . '/core/');
define('MODX_CONFIG_KEY', 'config-LicVSn');
```

3. `core/config/${MODX_CONFIG_KEY}.inc.php` (в Git не хранится) установщик генерирует с абсолютными путями. `tools/post-install.php` переписывает блок путей на относительный:

```php
/* Пути считаются от расположения core/config/<key>.inc.php */
$modx_base_path = dirname(__DIR__, 2) . '/';
$modx_core_path = defined('MODX_CORE_PATH')
    ? rtrim(MODX_CORE_PATH, '/') . '/'
    : $modx_base_path . 'core/';

$modx_assets_path = $modx_base_path . 'assets/';
$modx_assets_url = '/assets/';
$modx_manager_path = $modx_base_path . '${MODX_MANAGER_DIR}/';
$modx_manager_url = '/${MODX_MANAGER_DIR}/';
$modx_connectors_path = $modx_base_path . '${MODX_CONNECTORS_DIR}/';
$modx_connectors_url = '/${MODX_CONNECTORS_DIR}/';
$modx_processors_path = $modx_core_path . 'src/Revolution/Processors/';
```

`MODX_BASE_PATH`/`MODX_BASE_URL`, `MODX_ASSETS_PATH`/`URL`, `MODX_MANAGER_PATH`/`URL`, `MODX_CONNECTORS_PATH`/`URL`, `MODX_CORE_PATH`, `MODX_PROCESSORS_PATH` определяются по тому же принципу и только если ещё не заданы (`if (!defined(...))`).

4. `MODX_CONFIG_KEY` одинаковый во всех трёх `config.core.php`; при смене ключа меняются все три файла и имя `core/config/<key>.inc.php`.
5. Установщик может перезаписать `config.core.php` абсолютными путями — после install/upgrade `post-install.php` заново применяет переносимые шаблоны.
6. `verify.sh` проверяет: в отслеживаемых конфигах нет абсолютных путей, `MODX_CORE_PATH` задан через `__DIR__`/`dirname`, ключ совпадает во всех файлах.
7. `site_url`, `http_host` и `base_url` — это данные окружения, а не пути: они живут в том же конфиге (`MODX_SITE_URL`/`MODX_HTTP_HOST`/`MODX_BASE_URL`), но после переноса обновляются `tools/set-site-url.php`, а не ручной правкой (§14.3). Блок путей конфига при этом не трогается.

---

## 6. Пайплайн установки

### 6.1. `./start-local.sh`

```text
1. Проверить dl, docker, git; curl/unzip — только если нужен fetch-modx.sh.
2. Создать .env из .env.example, если нет.
3. Подставить HTTP_HOST=<папка>.localhost, если пусто.
4. Если core/ нет — первый запуск: tools/fetch-modx.sh (скачает advanced-архив,
   распакует core/ и runtime setup/; curl/unzip или MODX_ZIP_PATH).
   Если core/ есть, но нет core/config/${MODX_CONFIG_KEY}.inc.php — доставить
   установщик: tools/fetch-modx.sh --setup → runtime setup/.
5. dl up.
6. dl exec "bash tools/first-run.sh".
7. Проверить core/config/${MODX_CONFIG_KEY}.inc.php.
8. Отвязать Git от стартера (если нужно).
9. Если MODX был установлен в этом запуске — закоммитить раскладку:
   core/, ${MODX_MANAGER_DIR}/, ${MODX_CONNECTORS_DIR}/, index.php, config.core.php, ht.access
   (commit: chore: add MODX ${MODX_VERSION} distribution). setup/ не коммитится.
10. Напечатать summary: URL, `/${MODX_MANAGER_DIR}/`, логин/пароль, версия MODX, следующие шаги.
```

### 6.2. `tools/first-run.sh` (внутри контейнера)

```text
1. Создать .htaccess из ht.access, core/.htaccess из core/ht.access (до установки; после успешной установки проверить повторно — идемпотентно).
2. Создать и проверить права на core/cache, core/cache/${MODX_CONFIG_KEY}/setup/,
   core/config, core/export, core/import, core/packages, assets/components, assets/uploads.
   Каталог core/cache/${MODX_CONFIG_KEY}/setup/ нужен setup при нестандартном
   MODX_CONFIG_KEY (иначе настройки установки не сохранятся).
3. Дождаться MySQL.
4. Если config-файла нет:
   a. убедиться, что установщик доставлен start-local в runtime setup/
      (иначе вызвать tools/fetch-modx.sh --setup: advanced-архив или MODX_ZIP_PATH);
      в Git setup/ не попадает;
   b. убедиться, что core/ на месте; определить режим:
      если ${MODX_MANAGER_DIR}/index.php уже есть — inplace=1, unpacked=1
      (клон репозитория инициализированного проекта: файлы в Git, не хватает только config);
      иначе — inplace=0, unpacked=0 (первая установка: установщик создаёт
      manager/connectors/корневые файлы из core.transport.zip);
   c. сгенерировать setup/config.xml с context_mgr_path/url,
      context_connectors_path/url, table_prefix и выбранными inplace/unpacked;
      для traditional — inplace=1, unpacked=1;
   d. выполнить php setup/index.php --installmode=new --config=setup/config.xml
      (advanced setup key @advanced@ включает advanced-тесты);
   e. проверить core/config/${MODX_CONFIG_KEY}.inc.php и наличие
      ${MODX_MANAGER_DIR}/index.php, ${MODX_CONNECTORS_DIR}/index.php,
      их config.core.php.
5. Удалить runtime setup/ (в Git его нет; при следующем install скачается заново);
   идемпотентно создать `.htaccess` из `ht.access` и `core/.htaccess` из
   `core/ht.access`, если их ещё нет (после установки).
6. Установить extras из packages/.
7. Импортировать static elements из assets/static/elements/.
8. Запустить tools/site-bootstrap.php.
9. Запустить tools/post-install.php: переписать пути в config.core.php и
   core/config/${MODX_CONFIG_KEY}.inc.php на переносимые (§5.5), настроить
   HTTP_HOST/HTTPS и default_template. Если задан `SITE_URL`/`HTTP_HOST` —
   прогнать `tools/set-site-url.php`, чтобы зафиксировать URL окружения.
10. Очистить кэш.
```

### 6.3. Идемпотентность

| Шаг | Поведение при повторе |
|-----|----------------------|
| fetch MODX | пропуск, если `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/` есть и версия совпадает |
| install | пропуск, если `core/config/${MODX_CONFIG_KEY}.inc.php` есть |
| extras | пропуск уже установленных пакетов |
| static sync | `--no-delete`, обновление по имени/static_file |
| settings | upsert по ключу, значения применяются всегда (технические настройки — источник правды) |
| ClientConfig | upsert по ключу; значение меняется только если новое/пустое/`--force` |
| resources | upsert по alias+parent; контент robots не перезаписывается без `--force` |
| content types | upsert по mime_type |
| bootstrap | `--dry-run`, `--force` |

### 6.4. Ошибки и логи

- Каждый шаг пишет `[step] ...`.
- При ошибке — понятное сообщение и `exit 1`.
- `setup/index.php` может вернуть 0 при ошибке — проверяем наличие `core/config/${MODX_CONFIG_KEY}.inc.php`.
- Логи MySQL/MODX — в `core/cache/logs/error.log`.
- `tools/verify.sh` — отдельная проверка после установки.

---

## 7. Базовые системные настройки

Список предварительный; финальный пользователь утвердит отдельно. Значения применяются в `tools/bootstrap/settings.php`.

### 7.1. URL и ЧПУ

| Ключ | Значение | Зачем |
|------|----------|-------|
| `friendly_urls` | `1` | ЧПУ |
| `use_alias_path` | `1` | Вложенные URL |
| `friendly_urls_strict` | `0` | Не ломать старые ссылки |
| `link_tag_scheme` | `full` | Абсолютные ссылки в `makeUrl` / pdoTools |
| `automatic_alias` | `1` | Авто-alias из заголовка |
| `friendly_alias_translit` | `ru` | Транслитерация |
| `friendly_alias_lowercase_only` | `1` | Нижний регистр |
| `container_suffix` | `/` | Папки с завершающим слешем |
| `use_weblink_target` | `1` | Weblink target blank |
| `Content type HTML → file_extensions` | `` (пусто) | Убрать `.html` из URL |

### 7.2. Сайт и локаль

| Ключ | Значение | Зачем |
|------|----------|-------|
| `site_name` | из `SITE_NAME` | Техническое имя сайта |
| `site_start` | `1` | Главная — ресурс id=1 |
| `default_template` | ID шаблона `Base` | Новые ресурсы сразу на Base |
| `cultureKey` | `ru` | Язык сайта |
| `manager_language` | `ru` | Язык manager |
| `date_timezone` | `Europe/Moscow` | Даты публикаций |
| `modx_charset` | `utf-8` | Кодировка |
| `auto_check_pkg_updates` | `0` | Не дёргать репозиторий extras |
| `send_powered_by_header` | `0` | Не светить CMS |

### 7.3. Fenom

| Ключ | local | prod | Зачем |
|------|-------|------|-------|
| `pdotools_fenom_parser` | `1` | `1` | Fenom для страниц и шаблонов |
| `pdotools_fenom_default` | `1` | `1` | Fenom для чанков pdoTools |
| `pdotools_fenom_php` | `0` | `0` | Запрет `{php}` |
| `pdotools_fenom_modx` | `0` | `0` | Нет `$modx` в шаблонах, только `$_modx` |
| `pdotools_fenom_cache` | `0` | `1` | Кэш компиляции |
| `pdotools_fenom_save_on_errors` | `1` | `0` | Удобство отладки |
| `pdotools_fenom_options` | `{"auto_escape":false}` | то же | HTML из TV/сниппетов не экранируется |

`APP_ENV=local|prod` переключает cache/save_on_errors.

### 7.4. Что не трогаем

- `site_url`, `http_host`, `base_url` — не системные настройки БД, а константы `MODX_SITE_URL`/`MODX_HTTP_HOST`/`MODX_BASE_URL` в `core/config/${MODX_CONFIG_KEY}.inc.php`. Установщик пишет их под `HTTP_HOST`; после переноса/смены хоста их обновляет `tools/set-site-url.php` (не ручная правка).
- `manager_url`, `connectors_url`, `manager_path`, `connectors_path` — определяются именами каталогов `MODX_MANAGER_DIR` / `MODX_CONNECTORS_DIR`; вручную не править.
- `core/config/${MODX_CONFIG_KEY}.inc.php` — генерируется установщиком, в Git не хранится (содержит доступы к БД).
- Само ядро (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`) — наоборот, в Git хранится; править его файлы руками нельзя, обновление — только через `fetch-modx.sh`/`update-modx.sh`. Установщик `setup/` в Git не хранится и удаляется после install/upgrade.
- `MODX_TABLE_PREFIX` — задаётся при установке, не системная настройка; менять после установки нельзя без миграции.
- Пароли, SMTP, API-ключи — только `.env` / окружение, не ClientConfig.

---

## 8. Fenom: правила и ограничения

### 8.1. Как включается

Fenom поставляется внутри **pdoTools 3** (vendor/fenom). Отдельный пакет Fenom не нужен и может конфликтовать.

Активация:

```php
pdotools_fenom_parser = 1;      // pdoParser обрабатывает страницы и шаблоны
pdotools_fenom_default = 1;     // pdoTools-сниппеты обрабатывают чанки
pdotools_fenom_modx = 0;        // в шаблонах доступен $_modx, не $modx
```

### 8.2. Синтаксис сайта

```fenom
{* комментарий *}

{set $tv = $_modx->getResource($_modx->resource.id, ['includeTVs' => 'hero_title,hero_text'])}
<h1>{$tv.hero_title ?: $_modx->resource.pagetitle}</h1>

<a href="{$_modx->config.contact_phone_link}">{$_modx->config.contact_phone}</a>

{include 'header'}
{include 'footer'}

{'menu_row' | chunk : ['label' => 'Позвонить', 'url' => $_modx->config.contact_phone_link]}

{'!getImageList' | snippet : ['tvname' => 'home_faq', 'tpl' => 'tpl_faq', 'docid' => $_modx->resource.id]}

{'!pdoMenu' | snippet : [
  'parents' => $_modx->config.menu_parent,
  'tplOuter' => 'menu_outer',
  'tpl' => 'menu_row'
]}

{if $tv.seo_noindex}...{/if}
```

### 8.3. Правила

1. В шаблонах и чанках сайта — только Fenom, кроме чанка формы (§8.4). Не смешивать `[[...]]` и `{...}` в одном файле.
2. ClientConfig и системные настройки — `{$_modx->config.key}`.
3. TV — через `getResource(..., ['includeTVs' => '...'])`; не рассчитывать, что TV уже в объекте ресурса.
4. `!` перед сниппетом — «не кэшировать»: `{'!pdoMenu' | snippet : [...]}`.
5. Row-tpl pdoTools/MIGX получают поля как переменные: `{$pagetitle}`, `{$link}`, `{$image}`.
6. FormIt — см. §8.4, это исключение.
7. `{ignore}...{/ignore}` — для inline-JS/CSS с фигурными скобками. Лучше держать JS/CSS внешними файлами.
8. `{php}` запрещён. Логика — в сниппетах `assets/static/elements/snippets/site/`.
9. `auto_escape=false` — экранирование в PHP-сниппетах делать вручную (`htmlspecialchars`).
10. Ошибки Fenom — `core/cache/logs/error.log`; при `save_on_errors=1` видно проблемный шаблон.

### 8.4. Исключение: FormIt / FetchIt

FormIt устанавливает плейсхолдеры `fi.*` в `$modx->placeholders`, а не передаёт их как переменные Fenom. Поэтому:

- **Разметка формы** в чанке — классические MODX-плейсхолдеры `[[!+fi.field]]` / `[[!+fi.error.field]]`. Это единственное разрешённое место MODX-синтаксиса в шаблонах и чанках сайта.
- Вариант `{$_modx->getPlaceholder('fi.field')}` не используем: форма остаётся на одном синтаксисе, как в документации FormIt/FetchIt.
- **emailTpl** обрабатывается FormIt через `pdoTools->getChunk($tpl, $fields)`, поэтому там работают обычные Fenom-переменные: `{$name}`, `{$phone}`, `{$message}`.
- Если FetchIt в конкретной версии не отдаёт `fi.*` в нужный момент — разбираемся в рамках того же исключения, не переписывая форму на Fenom. Это должно быть явно описано в `docs/fenom.md` и `.cursor/rules/fenom.mdc`.

**Правило для ИИ:** «Fenom везде, кроме чанка формы; форму не переписывать на Fenom ценой потери валидации/ошибок». Решено 2026-12-09.

### 8.5. Пример `head` (Fenom)

```fenom
{set $tv = $_modx->getResource($_modx->resource.id, ['includeTVs' => 'og_title,og_description,og_image,seo_noindex'])}
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{($_modx->resource.longtitle ?: $_modx->resource.pagetitle)} — {$_modx->config.brand_name}</title>
  <meta name="description" content="{$_modx->resource.description}">
  {'!site_robots_meta' | snippet : ['page' => $tv.seo_noindex]}
  <link rel="canonical" href="{'!site_canonical' | snippet}">
  <meta property="og:title" content="{$tv.og_title ?: $_modx->resource.longtitle}">
  <meta property="og:description" content="{$tv.og_description ?: $_modx->resource.description}">
  <meta property="og:image" content="{'!site_og_image' | snippet : ['value' => $tv.og_image]}">
  <link rel="stylesheet" href="{'site_asset' | snippet : ['file' => 'css/site.css']}">
</head>
<body>
```

---

## 9. ClientConfig: настройки клиента

### 9.1. Назначение

ClientConfig — единственное место для клиентских данных:

- контакты, соцсети, адрес, график;
- бренд, логотип, цвета, тексты кнопок;
- SEO-подтверждения, OG-картинка по-умолчанию, глобальный noindex;
- юридический текст подвала.

Данные форм (email получателя, тема письма и т. п.) в базовый набор не входят: если в макете есть формы, для них заводится отдельная группа после анализа макета перед интеграцией. Также после анализа могут появиться другие группы — базовые три не догма, но и не создаются «на всякий случай».

Ресурсы, ID, технические флаги — в системных настройках, не в ClientConfig.

### 9.2. Группы и ключи (базовый набор)

| № | Группа | Ключи (пример) | xtype |
|---|--------|----------------|-------|
| 1 | Контакты | `contact_phone`, `contact_phone_link`, `contact_email`, `contact_address`, `contact_schedule`, `social_telegram`, `social_whatsapp`, `social_vk`, `social_youtube`, `social_max` | textfield / textarea |
| 2 | SEO | `seo_title_suffix`, `seo_default_description`, `seo_og_image`, `seo_yandex_verification`, `seo_google_verification`, `seo_noindex_site` | textfield / textarea / image / checkbox |
| 3 | Шаблон | `brand_name`, `brand_tagline`, `brand_logo`, `brand_logo_alt`, `layout_theme_color`, `layout_header_cta_text`, `layout_header_cta_url`, `layout_footer_text`, `footer_copyright`, `footer_legal`, `footer_tagline` | textfield / textarea / image |

Базовые группы зафиксированы: «Контакты» (включая соцсети), «SEO», «Шаблон». Группа «Формы» (`form_email_to`, `form_subject`, …) и любые другие заранее не создаются — добавляются после анализа макета, если в нём есть формы или соответствующие данные. Ключи и группы легко добавить в `tools/bootstrap/clientconfig.php`.

### 9.3. Правила bootstrap

- `xtype` — `textfield`, не `text`.
- Всегда обновлять `group` (перенос между вкладками).
- Заполнять `value` и `default`.
- Значение менять только если новое/пустое/`--force`; иначе не затирать правки клиента.
- `checkbox` хранит `1`/`0`.
- `image` — путь от корня (`/assets/images/logo.svg`).
- `is_required=0`, `process_options=0`.
- `sortorder` для групп и ключей.
- `description` — подсказка редактору.
- После bootstrap очищать кэш ClientConfig:

```php
$modx->cacheManager->delete('clientconfig', [xPDO::OPT_CACHE_KEY => 'system_settings']);
$modx->cacheManager->refresh();
```

### 9.4. Использование в шаблонах

```fenom
<a href="{$_modx->config.contact_phone_link}">{$_modx->config.contact_phone}</a>
<img src="{$_modx->config.brand_logo}" alt="{$_modx->config.brand_logo_alt}">
<meta name="theme-color" content="{$_modx->config.layout_theme_color}">
```

В PHP-сниппетах:

```php
$phone = $modx->getOption('contact_phone');
```

### 9.5. Запреты

- Не хранить пароли, API-ключи, SMTP-пароли.
- Не дублировать контакты в TV/чанках.
- Не переименовывать ключи без миграции.
- Не создавать настройки только руками в manager: источник правды — bootstrap.

---

## 10. `robots.txt` и `sitemap.xml` как ресурсы

### 10.1. Content types

В MODX 3 уже есть:

| Тип | mime | file_extensions | Использование |
|-----|------|-----------------|---------------|
| HTML | `text/html` | `.html` → ставим пусто | Страницы сайта, ЧПУ |
| Text | `text/plain` | `.txt` | `robots.txt` |
| XML | `application/xml` | `.xml` | `sitemap.xml` |

MODX по умолчанию отдаёт для XML content type `text/xml`; стартер меняет `mime_type` на `application/xml` в `tools/bootstrap/content-types.php` (решение 2026-12-09).

MODX сам добавляет расширение к alias по content type (`modResource::getAliasPath()`). Поэтому:

- ресурс с alias `robots` и content type **Text** → `/robots.txt`;
- ресурс с alias `sitemap` и content type **XML** → `/sitemap.xml`.

Не создавать физические `robots.txt` / `sitemap.xml` в корне: Apache отдаст файл раньше MODX.

### 10.2. Ресурс `robots`

| Поле | Значение |
|------|----------|
| `pagetitle` | `robots.txt` |
| `alias` | `robots` |
| `content_type` | Text (`text/plain`) |
| `template` | `0` (без шаблона) |
| `parent` | `0` |
| `published` | `1` |
| `hidemenu` | `1` |
| `searchable` | `0` |
| `cacheable` | `0` |
| `richtext` | `0` |
| `content` | стандартный текст |

Содержимое генерируется bootstrap с учётом `MODX_MANAGER_DIR` / `MODX_CONNECTORS_DIR`. Пример для дефолтных `xf44GrsdzKvq`/`PS7YoOo80`:

```text
User-agent: *
Allow: /

Disallow: /xf44GrsdzKvq/
Disallow: /PS7YoOo80/
Disallow: /core/
Disallow: /assets/components/
Disallow: /setup/

Sitemap: [[++site_url]]sitemap.xml
```

Содержимое статическое: bootstrap создаёт и при необходимости обновляет текст; динамический `Disallow: /` при `seo_noindex_site` не делаем (решение 2026-12-09). При этом `seo_noindex_site` продолжает управлять meta robots через сниппет `site_robots_meta`, но на текст `robots.txt` не влияет.

Если имена каталогов изменены, bootstrap должен обновить `robots` (при `--force`), иначе в тексте останутся старые пути. `[[++site_url]]` обрабатывается MODX-парсером; `site_url` всегда с завершающим слешем. Если хочется полностью Fenom-подход — можно использовать `{$_modx->config.site_url}` (но контент ресурса — не шаблон, поэтому надёжнее MODX-тег).

### 10.3. Ресурс `sitemap`

| Поле | Значение |
|------|----------|
| `pagetitle` | `sitemap.xml` |
| `alias` | `sitemap` |
| `content_type` | XML (`application/xml`) |
| `template` | `0` |
| `parent` | `0` |
| `published` | `1` |
| `hidemenu` | `1` |
| `searchable` | `0` |
| `cacheable` | `0` |
| `richtext` | `0` |
| `content` | `[[!pdoSitemap? &scheme=`full` &cache=`0`]]` |

`pdoSitemap` входит в pdoTools 3. Он:

- строит абсолютные URL (`scheme=full`);
- добавляет `lastmod`, `changefreq`, `priority`;
- отдаёт XML с корректным declaration.

Рекомендуемые параметры:

```text
[[!pdoSitemap?
    &parents=`0`
    &showHidden=`1`
    &hideUnsearchable=`1`
    &resources=`-27,-28`
    &scheme=`full`
    &forceXML=`0`
]]
```

`&hideUnsearchable=`1`` — исключает ресурсы с `searchable=0`: pdoFetch добавляет условие `searchable=1`. При этом сами `robots`/`sitemap` тоже имеют `searchable=0` и уже не попадут в карту; `&resources=`-27,-28`` — дополнительная страховка, если у них изменят флаг. ID в примере зависят от проекта; в стартере их лучше брать из системных настроек, а не хардкодить. Параметр `&searchable` не использовать: pdoSitemap преобразует его в `showUnsearchable`, который pdoFetch не обрабатывает.

Если `pdoSitemap` не установлен/не найден — bootstrap должен упасть с понятной ошибкой, а не создавать пустой sitemap.

Решено (2026-12-09): используем штатный `pdoSitemap`; свой шаблон или сниппет для sitemap не делаем.

### 10.4. Проверка

```bash
curl -sI https://<host>/robots.txt | grep -i content-type
# text/plain

curl -s https://<host>/robots.txt
# User-agent: * ...

curl -sI https://<host>/sitemap.xml | grep -i content-type
# application/xml

curl -s https://<host>/sitemap.xml | head
# <?xml version="1.0" encoding="UTF-8"?>
# <urlset ...>
```

В sitemap не должно быть `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/robots.txt`, `/sitemap.xml`, а также ресурсов с `searchable=0` (проверить на тестовом скрытом ресурсе).

### 10.5. Решения

- **robots:** статический текст, динамика (например, `Disallow: /` при `seo_noindex_site`) не нужна. Решено 2026-12-09.
- **sitemap и `searchable=0`:** такие ресурсы исключаются. Реализация — `&hideUnsearchable=`1`` в `pdoSitemap`. Решено 2026-12-09.
- **sitemap-движок:** штатный `pdoSitemap`, без своего шаблона/сниппета. Решено 2026-12-09.
- **MIME для sitemap:** `application/xml`. Решено 2026-12-09. MODX по умолчанию ставит `text/xml`; меняем `mime_type` XML content type в bootstrap на `application/xml`. `&forceXML=`1`` не использовать: pdoSitemap в этом режиме жёстко отдаёт `text/xml`.

#### Почему `application/xml`

Оба типа зарегистрированы для XML (RFC 7303), оба принимаются браузерами и поисковиками; на индексацию sitemap разница не влияет.

| Критерий | `text/xml` | `application/xml` |
|---|---|---|
| Назначение | исторически XML «для чтения человеком» | общий тип для XML как данных |
| Кодировка при отсутствии `charset` | по legacy-правилам подразумевается US-ASCII | определяется XML-декларацией (`<?xml ... encoding="UTF-8"?>`) |
| Рекомендация RFC 7303 | для человекочитаемого XML | предпочтителен для общего XML |
| В MODX | дефолтный mime для content type XML | нужно поменять `mime_type` у XML content type |

Выбран `application/xml` как формально более корректный тип для машинных данных. XML-декларация с UTF-8 сохраняется, так что кодировка определяется однозначно.

---

## 11. Новая структура static elements

### 11.1. Дерево

```
assets/static/elements/
├── templates/        # по шаблону на тип страницы
│   ├── base.template.tpl
│   ├── home.template.tpl
│   └── contacts.template.tpl
├── chunks/
│   ├── layout/       # head, header, footer, scripts
│   ├── menu/         # menu_outer, menu_row, menu_parent (если меню на pdoMenu)
│   ├── blocks/       # секции страниц и переиспользуемые блоки: home_hero, home_faq, contacts_map, cta
│   ├── forms/        # form_callback, form_callback_email
│   ├── tpl/          # tpl_faq, tpl_card, tpl_menu_item
│   └── common/       # crumbs, disclaimer, pagination
├── snippets/
│   └── site/         # site_asset, site_canonical, site_robots_meta, site_year
└── manifest.json
```

Папки `chunks/pages/` нет. Секции страниц — обычные чанки в `chunks/blocks/`; тип страницы задаётся шаблоном в `templates/`, который собирает нужные чанки через `{include}`.

### 11.2. Категории в manager

| Папка | category |
|-------|----------|
| `templates/` | `Шаблоны` |
| `chunks/layout/` | `Каркас` |
| `chunks/menu/` | `Меню` |
| `chunks/blocks/` | `Блоки` |
| `chunks/forms/` | `Формы` |
| `chunks/tpl/` | `tpl` |
| `chunks/common/` | `Общие` |
| `snippets/site/` | `Сайт` |

Отдельных категорий «Главная»/«Контакты» нет: секции страниц лежат в `chunks/blocks/` с префиксом `home_*`, `contacts_*` и т. п. У каждого сайт-элемента в `manifest.json` обязателен `category`.

### 11.3. Именование

- Файлы: `name.chunk.tpl`, `name.snippet.php`, `name.template.tpl`.
- Lowercase, snake_case.
- Префиксы по смыслу: `home_*`, `contacts_*`, `menu_*`, `form_*`, `tpl_*`.
- Каноническое имя MODX — поле `name` в `manifest.json` при необходимости.
- TV — только bootstrap, в `tools/bootstrap/tvs.php` (или отдельный site-bootstrap проекта).

### 11.4. Sync

Путь остаётся стандартным (`assets/static/elements/`), поэтому `tools/sync-static.sh` работает как раньше:

```bash
./tools/sync-static.sh import
./tools/sync-static.sh export
```

Эквивалент вручную:

```bash
dl exec "php tools/modx-sync-static-elements.php --no-delete --clear-cache"
```

Флаг `--elements-path` не нужен; он остаётся для нестандартных случаев.

### 11.5. Что запрещено

- Плоский список чанков в корне `chunks/`.
- Папка `chunks/pages/` и любые чанки «по страницам»: секции страниц живут в `chunks/blocks/`, тип страницы задаётся шаблоном.
- Секционная разметка прямо в шаблоне вместо чанков.
- Элементы extras (pdoTools, FormIt, MIGX, Ace, pThumb) в static.
- Смешивание Fenom и MODX-тегов в одном файле (кроме формы).
- Ручные правки в manager как источник правды без `export`.
- Удаление файла из Git в надежде удалить элемент из БД (`--no-delete`).

---

## 12. Базовые шаблоны и чанки

### 12.1. Шаблоны типов страниц (Fenom)

`templates/` — по шаблону на **тип страницы** (`base`, `home`, `contacts`, `privacy`, …), а не на каждую отдельную страницу. Шаблон только собирает чанки; собственной разметки секций в нём нет.

`base.template.tpl` — каркас для простых страниц с редакторским контентом:

```fenom
{include 'head'}
{include 'header'}
<main id="main" class="site-main">
  {$_modx->resource.content}
</main>
{include 'footer'}
```

`home.template.tpl` — главная, собранная из чанков-секций:

```fenom
{include 'head'}
{include 'header'}
<main id="main" class="site-main">
  {include 'home_hero'}
  {include 'home_advantages'}
  {include 'home_faq'}
  {include 'home_cta'}
</main>
{include 'footer'}
```

`contacts.template.tpl` — контакты:

```fenom
{include 'head'}
{include 'header'}
<main id="main" class="site-main">
  {include 'contacts_hero'}
  {include 'contacts_map'}
</main>
{include 'footer'}
```

Правила:

- шаблон = тип страницы; новая страница того же типа — новый ресурс, шаблон не дублируется;
- секции страниц — чанки в `chunks/blocks/` с префиксом страницы (`home_*`, `contacts_*`);
- в шаблоне только `{include}` каркаса и секций, без «простыни» HTML;
- общий каркас (`head`, `header`, `footer`) подключается в каждом шаблоне;
- если блок повторяется на разных типах страниц, чанк делается без префикса страницы и переиспользуется.

### 12.2. `head`

- `title` из `longtitle ?: pagetitle` + бренд;
- `description`;
- canonical;
- OG-теги;
- meta robots (глобальный + страничный);
- favicon/theme-color;
- CSS через `site_asset`.

### 12.3. `header`

- логотип/бренд из ClientConfig;
- телефон/CTA из ClientConfig;
- меню — по решению ТЗ на интеграцию: `pdoMenu` от `menu_parent` для многостраничного дерева; для лендинга допустимы якорные ссылки/другой вариант;
- мобильное меню (если нужно).

### 12.4. `footer`

- контакты/соцсети/адрес из ClientConfig;
- юридический текст/год;
- `scripts`.

### 12.5. `scripts`

- JS через `site_asset`;
- без inline-скриптов с `{}` (Fenom);
- при необходимости — `{ignore}`.

### 12.6. Базовые сниппеты

| Сниппет | Назначение |
|---------|-----------|
| `site_asset` | URL ассета с `?v=filemtime` |
| `site_canonical` | Абсолютный canonical URL |
| `site_robots_meta` | `meta robots` с учётом `seo_noindex_site` и страничного TV |
| `site_og_image` | Абсолютный путь OG-картинки + fallback |
| `site_year` | Текущий год для подвала |

Это примеры для ИИ; расширять по мере необходимости.

---

## 13. Документация и правила для ИИ

### 13.1. Корневой `AGENTS.md` + `docs/agents.md`

Корневой `AGENTS.md` — короткий указатель (10–20 строк):

- стек: MODX 3.x, `dl`, Fenom, ClientConfig, static elements;
- 5–7 критичных правил;
- ссылка на `docs/agents.md` и `.cursor/rules/`.

Полная версия — `docs/agents.md`:

1. Цель и стек (MODX 3.x, `dl`, Fenom, ClientConfig, static elements).
2. Источник правды (таблица: `assets/static/elements/`, `tools/bootstrap/`, `packages/`, `assets/`).
3. Локальный контур (`start-local.sh`, `dl`, `sync-static.sh`).
4. Обязательная архитектура контента:
   - меню — по ТЗ на интеграцию: `pdoMenu` для многостраничного дерева, для лендинга — якоря/другой вариант; пункты не хардкодятся;
   - формы — FormIt/FetchIt;
   - повторяемые блоки — MIGX + `getImageList`;
   - простые поля — TV;
   - клиентские данные — ClientConfig.
5. Fenom-правила и исключение FormIt.
6. ClientConfig-правила.
7. SEO: title/description/OG/canonical/robots/sitemap.
8. Структура элементов и категории.
9. Пакеты и запреты.
10. Чеклист перед сдачей.

### 13.2. `docs/packages.md`

- Матрица MODX 3-совместимых версий; политика — последние совместимые, проверенные на стенде.
- Проверенные фактические версии, установленные в `packages/`.
- Пояснение: Fenom — внутри pdoTools 3, отдельно не ставить.
- `pdoSitemap` — часть pdoTools.
- ClientConfig — для клиентских настроек.
- SEO Suite — установлен, но базовые шаблоны используют штатные поля + собственные TV; не смешивать два подхода.
- Запрещённые версии (pdoTools 2, FormIt 4, phpThumbOf, AjaxForm, Collections 3, SimpleSearch 2).
- Как обновлять transport.zip.

### 13.3. `docs/static-elements.md`

- Новое дерево `assets/static/elements/`.
- Категории и manifest.
- Fenom-соглашения.
- FormIt-исключение.
- Sync-команды.
- Запрет extras в static.
- TV только через bootstrap.

### 13.4. `.cursor/rules/`

| Файл | Содержание |
|------|-----------|
| `modx-starter.mdc` | Общие правила, стек, источник правды; `alwaysApply: true`, ссылка на `docs/agents.md` |
| `static-elements.mdc` | Структура `assets/static/elements/`, категории, sync |
| `fenom.mdc` | Синтаксис, примеры, ловушки, FormIt-исключение |
| `clientconfig.mdc` | Группы/ключи, `{$_modx->config.*}`, запрет хардкода |
| `seo.mdc` | Title/description/OG/canonical/robots/sitemap |
| `verstka-integration.mdc` | Аудит макета → ТЗ на интеграцию → утверждение → реализация; ссылка на `docs/ai/layout-integration.md` |

### 13.5. `docs/ai/layout-integration.md`

Готовый промпт для агента:

```text
Это my-modx-starter: MODX 3 + Deploy Local + Fenom + ClientConfig.

Прочитай и следуй:
1. AGENTS.md (короткий указатель)
2. docs/agents.md
3. docs/packages.md
4. docs/static-elements.md
5. docs/fenom.md
6. docs/clientconfig.md
7. docs/seo.md
8. .cursor/rules/

Задача: интегрировать вёрстку из `verstka/` в сайт.

Работа в два этапа. Между ними — утверждение разработчиком (статус `approved` в шапке).

Этап A. Анализ и ТЗ (код не писать):
- проведи аудит макета по чек-листу §20.3 (файлы, страницы, секции,
  повторяемые блоки, формы, меню, JS-хуки, изображения, SEO);
- заполни `docs/ai/integration-tz-template.md` → `docs/tz-integration.md`;
- для каждого редактируемого поля укажи источник:
  ClientConfig / TV / MIGX / ресурс / системная настройка / статика;
- вынеси открытые вопросы в раздел «Решения»;
- статус документа — `draft`. Ждать, пока разработчик поставит `approved` и заполнит `Утвердил`/`Дата утверждения`.

Этап B. Реализация (только после статуса `approved`):
- шаблоны и чанки — в `assets/static/elements/`, Fenom-синтаксис;
- имена полей, чанков, ключей и ресурсов — строго из ТЗ;
- меню — по решению ТЗ на интеграцию: pdoMenu + `menu_parent` для многостраничника, для лендинга — якоря/другой вариант без отдельного ресурса-контейнера;
- формы — FormIt/FetchIt, emailTpl, privacy;
- повторяемые блоки — MIGX TV + getImageList;
- контакты/соцсети/SEO/логотип — ClientConfig, не хардкод;
- SEO — title/description/OG/canonical;
- поля и ресурсы — bootstrap-скриптами, не руками в manager;
- после правок: `./tools/sync-static.sh import` и `dl exec "php tools/site-bootstrap.php"`;
- проверить меню, форму, MIGX, robots.txt, sitemap.xml.

Отклонение от утверждённого ТЗ — повод вернуться к ТЗ (новая версия
и повторное утверждение), а не молчаливая правка кода.

Не сдавай «красивый HTML в чанках». В конце — чеклист из docs/agents.md
и критерии приёмки §20.8.
```

### 13.6. `docs/`

- `docs/README.md` — индекс документации и порядок чтения.
- `docs/agents.md` — полные правила для ИИ.
- `docs/architecture.md` — как устроен стартер, поток fetch → install → bootstrap.
- `docs/settings.md` — таблица системных настроек и почему они такие.
- `docs/fenom.md` — синтаксис, примеры, ловушки, FormIt.
- `docs/clientconfig.md` — группы/ключи, как добавить, кэш.
- `docs/seo.md` — title/description/OG/canonical/robots/sitemap, SEO Suite.
- `docs/deploy.md` — прод: перенос архивом вручную, ручной `core/config/<key>.inc.php` (БД), импорт дампа; без Git/CI.
- `docs/troubleshooting.md` — типовые ошибки.
- `docs/packages.md` — матрица extras (бывший `PACKAGES.md`).
- `docs/static-elements.md` — структура static elements (бывший `STATIC_ELEMENTS.md`).
- `docs/ai/layout-integration.md` — промпт и порядок интеграции вёрстки (бывший `PROMPT_LAYOUT.md`).
- `docs/ai/integration-tz-template.md` — шаблон ТЗ на интеграцию (Приложение G).
- `docs/tz-integration.md` — заполненное и утверждённое ТЗ конкретного проекта; создаётся после клона стартера, в самом стартере отсутствует.
- `docs/decisions/tz.md` — это ТЗ в итоговом стартере.

---

## 14. Git, переносимость, перенос на прод

### 14.1. Отвязка от стартера

Сохраняем логику `modx-starter`, но:

- имя стартера — `my-modx-starter` (или `STARTER_REPO_SLUG` в `.env`);
- маркер `.detached-from-starter`;
- режимы `DETACH_STARTER_GIT=auto|1|0`;
- после установки — `git init -b main`, начальный коммит, без remote;
- повторный запуск не отвязывает.

### 14.2. `.gitignore`

Ключевые правила:

```gitignore
# MODX runtime / generated (ядро и manager/connectors после первого запуска — коммитятся)
/setup/                  # runtime-установщик, удаляется после install
/core/config/*.inc.php
/core/cache/
/core/export/
/core/import/
/core/xpdo/cache/
/assets/cache_image/
/.htaccess               # генерируется first-run из ht.access
/core/.htaccess          # генерируется first-run из core/ht.access
/.modx-version
/.cache/

# распакованные extras; core/ нужен установщику
/core/packages/*/
!/core/packages/core/
!/core/packages/core/**

# env / docker
.env
.docker/

# extras runtime
/assets/components/*
!/assets/components/.gitkeep

# uploads
/uploads/

# dumps
/dumps/*
!/dumps/.gitkeep

# logs / IDE / OS
*.log
.idea/
.vscode/
.DS_Store
```

**Не игнорировать** ядро (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы), появившееся после первого запуска, и `assets/**/*.png|jpg|svg|webp` — иначе клон репозитория проекта останется без MODX и картинок (известная ловушка старого стартера). Игнорировать только runtime (`core/cache/`, `core/config/*.inc.php`, `/setup/`), `uploads/` и `assets/components/`.

`packages/*.transport.zip` и `core/packages/*.transport.zip` — коммитить.

### 14.3. Перенос офис ↔ дом

1. На текущей машине: `./tools/db-dump.sh` → `dumps/modx-YYYYMMDD-HHMMSS.sql`.
2. Забрать дамп (флешка/облако).
3. На другой машине: `./start-local.sh` (ядро уже в Git, `first-run.sh` установит его в БД и импортирует элементы).
4. `./tools/db-restore.sh dumps/modx-….sql`.
5. Если имя папки/хост отличается — выполнить `php tools/set-site-url.php` (значения из `.env` `SITE_URL`/`HTTP_HOST`/`BASE_URL` или аргументы). Пути в конфигах переносимые (§5.5), править их не нужно; `manager_url` / `connectors_url` считаются от имён каталогов.
6. `MODX_VERSION`, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX` в `.env` должны совпадать на обеих машинах.

### 14.4. Production (перенос архивом)

Деплоя через Git/CI нет: файлы на прод переносятся **архивом вручную**, конфиг с доступами к БД правится на месте, дамп импортируется вручную. Никакого deploy-пайплайна в проекте нет.

1. **Собрать архив на локальной машине из рабочей копии** (не `git archive` — иначе не попадут config и extras). Включить: `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы, `assets/` (включая `assets/static/elements/` и `assets/components/`), `core/components/`, `tools/`, `packages/`, документацию, `core/config/${MODX_CONFIG_KEY}.inc.php`. Исключить: `.git/`, `.env`, `core/cache/`, `core/export/`, `core/import/`, `core/xpdo/cache/`, `setup/`, `dumps/*.sql`, `.docker/`.
   - `core/components/` и `assets/components/` в Git не хранятся, но на локальной машине они есть; без них extras не заработают — в архив их включаем.
   - `uploads/` переносить отдельно (`rsync`/`scp`), если на проде нужны пользовательские файлы.
2. **Распаковать архив на проде** в каталог сайта.
3. **Настроить `core/config/${MODX_CONFIG_KEY}.inc.php`:** заменить только доступы к БД — `$database_server`, `$dbase`, `$database_user`, `$database_password`, `$database_dsn`, при необходимости `$database_type`/`$database_connection_charset`. Оставить `$table_prefix`, `$site_id`, `$site_sessionname`, `$uuid`; пути не трогать — они переносимые (§5.5). `MODX_CONFIG_KEY` во всех `config.core.php` должен совпадать с именем файла.
4. **Импортировать БД вручную:** полный дамп (structure + data) через `mysql`/phpMyAdmin. Проверить, что префикс таблиц совпадает с `$table_prefix`.
5. **Создать `.htaccess` и права:** `cp ht.access .htaccess`, `cp core/ht.access core/.htaccess`; проверить запись в `core/cache`, `core/config`, `core/export`, `core/import`, `core/packages`, `assets/components`, `assets/uploads`.
6. **Выставить URL окружения:** `php tools/set-site-url.php --site-url=https://example.com/ --http-host=example.com` (§14.5) или поправить `$http_host`/`$modx_base_url` в конфиге вручную. Это разовая утилита, не деплой-скрипт.
7. **Очистить кэш:** удалить `core/cache/*` (или manager → Clear Cache).
8. **Проверить:** сайт, `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`; `site_url` — с https и завершающим слешем; вход в manager.
9. **Безопасность:** сменить админский пароль, включить 2FA/ограничение доступа к manager; `setup/` на проде быть не должно.

Если static elements в архиве новее дампа — после импорта выполнить `php tools/modx-sync-static-elements.php --no-delete --clear-cache` (файлы → БД). Если дамп снят после sync, шаг не нужен.

**Не запускать на проде:** `start-local.sh`, `first-run.sh` (это локальный Docker и чистая установка), `post-install.php` (перезаписывает главную страницу), `site-bootstrap.php --force` (перезаписывает настройки/TV) — только осознанно.

**Обновление ядра MODX:** выполняется на локальном стенде (`update-modx.sh`), затем `core/` и manager/connectors переносятся на прод тем же архивом; конфиг и БД сохраняются. Если нужен upgrade БД — временный `setup/` доставляется и удаляется после (§5.4); после upgrade снова прогнать `tools/set-site-url.php`.

Компромисс: репозиторий тяжелее (ядро ~15–25 МБ + packages), зато локальный стенд и прод (перенос архивом) используют одну и ту же раскладку без отдельной установки ядра. Риск конфликтов при обновлении закрывается тем, что ядро меняется только `update-modx.sh` отдельно, а runtime/секреты исключены из Git.

### 14.5. `tools/set-site-url.php`

Назначение: после переноса проекта на другой хост (прод, другая машина) выставить URL окружения, не трогая БД и не редактируя конфиг руками.

Важно: `site_url`, `http_host`, `base_url` — **не** записи в `system_settings`, а константы `MODX_SITE_URL` / `MODX_HTTP_HOST` / `MODX_BASE_URL`, которые установщик генерирует в `core/config/${MODX_CONFIG_KEY}.inc.php`. Поэтому `db-restore` их не обновляет, а System Settings их не содержит.

```bash
# значения из .env (SITE_URL, HTTP_HOST, BASE_URL, SITE_SCHEME)
php tools/set-site-url.php

# явно
php tools/set-site-url.php --site-url=https://example.com/ --http-host=example.com
php tools/set-site-url.php --site-url=https://example.com/sub/ --base-url=/sub/
php tools/set-site-url.php --dry-run
```

Что делает:

1. Читает `config.core.php`, находит `core/config/${MODX_CONFIG_KEY}.inc.php` (БД не нужна).
2. Берёт значения: аргументы → `.env` (`SITE_URL`, `HTTP_HOST`, `BASE_URL`, `SITE_SCHEME`).
3. Нормализует: `site_url` — схема + хост + путь с завершающим слешем; `http_host` — без схемы и пути; `base_url` — путь с ведущим/завершающим слешем.
4. Идемпотентно заменяет managed-блок в начале конфига:

   ```php
   /* BEGIN set-site-url.php (managed) */
   if (!defined('MODX_URL_SCHEME')) { define('MODX_URL_SCHEME', 'https://'); }
   $http_host = 'example.com';
   if (!defined('MODX_HTTP_HOST')) { define('MODX_HTTP_HOST', 'example.com'); }
   if (!defined('MODX_SITE_URL')) { define('MODX_SITE_URL', 'https://example.com/'); }
   /* END set-site-url.php (managed) */
   ```

   и синхронизирует `$http_host` / `$modx_base_url`.
5. Чистит `core/cache/system_settings/` (в системных настройках могут быть `{site_url}`-плейсхолдеры).
6. Пишет файл атомарно (tmp + rename); `--dry-run` только показывает старые/новые значения и ничего не меняет.

Повторный запуск безопасен. После `fetch-modx.sh --force` / upgrade установщик может перезаписать конфиг — прогнать скрипт снова. `site_url` — с завершающим слешем; если сайт в подкаталоге, задать путь в `SITE_URL` или `--base-url`.

Это утилита, а не деплой-процесс: файлы на прод всё равно переносятся архивом вручную, дамп импортируется вручную (§14.4).

---

## 15. Extras и `packages/`

### 15.1. Базовый набор

Политика: берём **последние версии, совместимые с MODX 3**, на момент сборки стартера/проекта. Версии в таблице — ориентир из `modx-starter`, а не жёсткий пин; фактические версии проверяются при реализации и фиксируются в `docs/packages.md`.

| Пакет | Версия-ориентир | Зачем |
|-------|-------------------|-------|
| pdoTools | 3.1.0-pl | pdoMenu, pdoResources, pdoPage, pdoSitemap, Fenom |
| FormIt | 5.2.4-pl | Формы |
| FetchIt | 4.0.0-pl | AJAX-формы |
| MIGX | 3.0.2-beta1 | Повторяемые блоки |
| Ace | 1.9.14-pl | Редактор кода |
| TinyMCE RTE | 3.1.6-pl | RTE |
| pThumb | 2.3.3-pl | Превью |
| Translit | 1.0.0-beta | Алиасы |
| ClientConfig | 2.5.0-pl | Настройки клиента |
| Collections | 4.1.1-pl | Коллекции |
| SEO Suite | 3.2.3-pl | SEO-инструменты |
| SimpleSearch | 3.1.0-pl | Поиск |
| BackupMODX | 3.1.3-pl | Бэкапы |

### 15.2. Установка

`tools/install-extras.php`:

- читает `packages/*.transport.zip` (а не `core/packages/`);
- при необходимости копирует zip в `core/packages/`;
- создаёт/находит `modTransportPackage`;
- ставит по signature;
- идемпотентен;
- `--dry-run`.

### 15.3. Обновление

- Проверить, что новая версия совместима с MODX 3 и не является мажорным несовместимым апдейтом.
- Скачать новый zip, положить в `packages/`, удалить старый.
- Прогнать `install-extras.php` на чистом стенде или reinstall в manager.
- Прогнать регресс: меню, формы, MIGX, Fenom, sitemap.
- После проверки обновить `docs/packages.md`, зафиксировав фактические версии.
- Не коммитить распакованные `core/packages/<signature>/`.

Обновляем до последних MODX 3-совместимых версий осознанно, а не вслепую: совместимость и регресс проверяются до коммита `packages/`.

---

## 16. Безопасность

- `core/` защищён `core/.htaccess` (deny).
- `assets/static/` защищён собственным `.htaccess` (deny): исходники элементов не должны отдаваться по HTTP.
- `setup/` удаляется после установки.
- `core/config/${MODX_CONFIG_KEY}.inc.php`, `.env`, дампы — не в Git; ядро (`core/`, manager/connectors) появляется после первого запуска и коммитится, а установщик `setup/` — нет (решения 2026-12-09).
- `manager/` и `connectors/` переименованы в `${MODX_MANAGER_DIR}` / `${MODX_CONNECTORS_DIR}`; старые `/manager/` и `/connectors/` не существуют.
- Админ по умолчанию — только локально; в проде сменить пароль, включить 2FA/ограничение доступа.
- ClientConfig — не для секретов.
- `robots.txt` закрывает `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/assets/components/`, `/setup/`.
- Скачивание MODX — только HTTPS, проверка zip.
- `packages/` — только доверенные официальные transport.zip.
- Не выполнять код из `verstka/` или скачанных архивов.
- Переименование служебных каталогов — дополнительный барьер (security through obscurity), но не замена сильному паролю, 2FA и ограничению доступа.

---

## 17. Проверка и критерии приёмки

### 17.1. Автоматические проверки

`tools/verify.sh` + `tools/verify.php`:

```bash
./tools/verify.sh
```

Проверяет:

- MODX установлен, версия совпадает с `.modx-version`;
- Fenom-настройки включены;
- `friendly_urls`, `use_alias_path`, `link_tag_scheme`;
- HTML content type без `.html`;
- ресурсы `robots`, `sitemap` и `privacy` существуют; `robots`/`sitemap` опубликованы и имеют правильный content type;
- `robots.txt` отдаёт 200 `text/plain`;
- `sitemap.xml` отдаёт 200, `Content-Type: application/xml` и валидный XML;
- в sitemap нет `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/robots.txt`, `/sitemap.xml` и ресурсов с `searchable=0`;
- ClientConfig группы «Контакты», «SEO», «Шаблон» и их ключи существуют; группа «Формы» проверяется только если она есть в ТЗ на интеграцию;
- шаблон `Base` существует и назначен default;
- `site_start=1`;
- конфиги переносимые: в `config.core.php`, `${MODX_MANAGER_DIR}/config.core.php`, `${MODX_CONNECTORS_DIR}/config.core.php` и `core/config/${MODX_CONFIG_KEY}.inc.php` нет абсолютных путей; `MODX_CORE_PATH` задан через `__DIR__`/`dirname`; `MODX_CONFIG_KEY` совпадает во всех файлах;
- static elements импортированы (выборочно);
- `${MODX_MANAGER_DIR}/` открывается, `${MODX_CONNECTORS_DIR}/` отвечает, старые `/manager/` и `/connectors/` дают 404;
- в `robots.txt` закрыты `/${MODX_MANAGER_DIR}/` и `/${MODX_CONNECTORS_DIR}/`;
- в Git есть ядро (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`), но нет установщика `setup/`, `core/config/*.inc.php`, `core/cache/`, `.env` и дампов.

### 17.2. Ручные проверки

- `https://<host>/` открывается, тема/шаблон применяется.
- `https://<host>/${MODX_MANAGER_DIR}/` открывается, логин из `.env` работает; `https://<host>/manager/` — 404.
- В manager → Elements: шаблоны/чанки в категориях, нет плоской свалки.
- В manager → ClientConfig: группы «Контакты» (телефоны, почта, соцсети), «SEO», «Шаблон»; группа «Формы» появляется только если она предусмотрена ТЗ на интеграцию.
- Изменение телефона в ClientConfig меняет его на сайте после сброса кэша.
- `robots.txt` и `sitemap.xml` открываются в браузере.
- `./tools/sync-static.sh export` / `import` работают.
- Повторный `./start-local.sh` не создаёт дубликаты и не ломает настройки.
- `./tools/db-dump.sh` создаёт дамп; `db-restore.sh` его восстанавливает.

### 17.3. Критерии приёмки стартера

1. Исходный стартер не содержит MODX; первый `./start-local.sh` скачивает, ставит и коммитит раскладку, после чего сайт и manager работают без ручных шагов.
2. Версия MODX фиксируется в `.env` и в закоммиченном `core/`; клон репозитория инициализированного проекта не скачивает ядро; `${MODX_MANAGER_DIR}`/`${MODX_CONNECTORS_DIR}` работают, старые `/manager/`/`/connectors/` — 404.
3. Fenom работает в шаблонах и чанках.
4. ClientConfig создаётся и выводится в шаблоне.
5. `robots.txt` и `sitemap.xml` работают как ресурсы.
6. Новая структура `assets/static/elements/` работает с sync.
7. Документация для ИИ полная и непротиворечивая.
8. `docs/packages.md` актуален.
9. После первого запуска в Git есть ядро (`core/`, manager/connectors, корневые файлы), но нет установщика `setup/`, `core/config/*.inc.php`, `core/cache/`, `.env` и дампов.
10. Повторные запуски идемпотентны.

---

## 18. Этапы реализации

| Этап | Что делаем | Результат |
|------|------------|-----------|
| 0 | Утвердить ТЗ, ответить на открытые вопросы | Согласованная спецификация |
| 1 | Скелет репозитория без MODX, `.gitignore`, `.env.example`, README | Каркас репозитория |
| 2 | `fetch-modx.sh` (первый запуск скачивает advanced; `--setup` доставляет установщик; `--force` обновляет), `first-run.sh` (`inplace=0`/`unpacked=0` при первой установке), `post-install.php` (переносимые пути), коммит раскладки в проект | MODX скачан, установлен и лежит в Git проекта; конфиги без абсолютных путей; установщик не коммитится; повторный клон репозитория проекта поднимается |
| 3 | `settings.php`, `fenom.php`, content types | Базовые настройки и Fenom |
| 4 | `clientconfig.php`, `resources.php` | ClientConfig + robots/sitemap |
| 5 | `assets/static/elements/`, шаблоны типов страниц и чанки, sync | Рабочие `Base`/`Home`-шаблоны, собранные из чанков |
| 6 | `docs/agents.md`, `docs/packages.md`, `docs/static-elements.md`, `.cursor/rules/`, `docs/ai/layout-integration.md`, `docs/ai/integration-tz-template.md`, тонкие `README.md`/`AGENTS.md` | Документация для ИИ и шаблон ТЗ на интеграцию |
| 7 | `verify.sh` / `verify.php`, тесты, отладка | Приёмка |
| 8 | Перенос/адаптация наработок из `newskiywrap.ru` (Fenom, ClientConfig, SEO) | Проверенные паттерны |

---

## 19. Риски и меры

| Риск | Мера |
|------|------|
| manager/connectors отсутствуют в закоммиченной раскладке | Проверить наличие в Git; восстановить `fetch-modx.sh` с `inplace=0`/`unpacked=0`; проверка в `verify.sh` |
| Переименование каталогов ломает ссылки/доки | Все URL брать из `MODX_MANAGER_DIR`/`MODX_CONNECTORS_DIR`, проверка в `verify.sh` |
| `inplace=1` при отсутствующих manager/connectors оставит сайт без админки | `first-run.sh` проверяет наличие каталогов; при отсутствии — `fetch-modx.sh` с `inplace=0`/`unpacked=0` |
| Нет сети при первой установке: установщик не доставлен | `MODX_ZIP_PATH` с заранее скачанным advanced-архивом, кэш `.cache/modx/`, понятная ошибка `fetch-modx.sh --setup` |
| Установщик попал в Git | `.gitignore` (`/setup/`) и проверка в `verify.sh` |
| Нестандартный `MODX_CONFIG_KEY` ломает путь кэша setup | `first-run.sh` создаёт `core/cache/${MODX_CONFIG_KEY}/setup/` до запуска setup |
| CLI advanced-установка может не принять `context_*` из `config.xml` | Проверить на этапе 2; fallback — web-установка или traditional-режим |
| Fenom ломает inline-JS/CSS | Внешние ассеты, `{ignore}`, документация |
| FormIt не отдаёт `fi.*` как Fenom-переменные | Документированное исключение: `[[!+fi.*]]` только в чанке формы |
| Content type/URI для robots/sitemap | Проверка в `verify.sh`, fallback на `uri_override` |
| ClientConfig кэширует старые значения | Явный сброс кэша в bootstrap |
| pdoSitemap кэширует sitemap | `&cache=`0`` |
| Ядро в Git раздувает репозиторий и риск конфликтов при обновлении | Обновление только `update-modx.sh` отдельным коммитом; runtime и секреты в `.gitignore`; `verify.sh` проверяет чистоту |
| Секреты или кэш ядра попали в Git | `.gitignore` и `verify.sh`: нет `core/config/*.inc.php`, `core/cache/`, `/setup/`, `.env`, дампов |
| `.gitignore` игнорирует картинки | Не игнорировать `assets/**`, только uploads/components |
| Исходники в `assets/static/` доступны по HTTP | `assets/static/.htaccess` с `Require all denied`, проверка в `verify.sh` |
| Разные версии MODX на машинах | `MODX_VERSION` в `.env`, `.modx-version` |
| Абсолютные пути в конфигах ломают перенос между машинами | `post-install.php` переписывает `config.core.php` и `core/config/<key>.inc.php` на `__DIR__`/`dirname`; `verify.sh` проверяет отсутствие абсолютных путей |
| Ручной `core/config/<key>.inc.php` на проде расходится с БД | Чек-лист §14.4: host, db, user, password, DSN, table_prefix; после переноса проверить подключение и очистить кэш |
| Смена `MODX_TABLE_PREFIX` после установки | Задавать до install; после — только миграция БД |
| Обновление extras ломает MODX 3 | Перед обновлением проверять совместимость, прогонять регресс (меню, формы, MIGX, Fenom, sitemap); проверенные версии фиксировать в `docs/packages.md` |
| Интеграция начата без утверждённого ТЗ | Gate в `.cursor/rules/verstka-integration.mdc` и `docs/agents.md`; статус в шапке ТЗ; ревью коммитов |
| Код разошёлся с утверждённым ТЗ | Изменения только через новую версию ТЗ и повторное утверждение; отчёт об отклонениях |
| Аудит макета пропустил JS-рендер, дубли или фиксированные количества | Чек-лист §20.3, проверка страницы без JS, поиск повторяющихся значений |
| Нет `unzip` на Windows | WSL2/Git Bash, документация |

---

## 20. Пайплайн интеграции вёрстки: анализ → ТЗ → реализация

### 20.1. Зачем отдельное ТЗ на интеграцию

Стартер даёт исполнительную среду: развёрнутый MODX с преднастройками (§6–§7), Fenom, ClientConfig, static elements, bootstrap. Но решения о том, **что** из макета станет TV, что — MIGX, что — ClientConfig, а что — отдельным ресурсом, принимаются при интеграции и задним числом меняются дорого: переименование поля ломает шаблоны, неверный источник порождает дубли контактов, а «HTML, разложенный по чанкам» проходит как готовый сайт.

Поэтому интеграция делится на две фазы с явным gate:

1. **Анализ и ТЗ.** Агент разбирает `verstka/` и пишет отдельный документ — ТЗ на интеграцию: страницы, секции, поля, источники данных, повторяемые блоки, формы, меню, SEO, шаблоны и чанки.
2. **Утверждение и реализация.** Разработчик утверждает ТЗ, меняя статус в шапке документа на `approved`; только после этого создаются чанки, поля, TV/MIGX, ресурсы и формы — строго по ТЗ.

ТЗ на интеграцию — это контракт между анализом и кодом. Оно версионируется в Git вместе с проектом.

### 20.2. Этапы и роли

| № | Этап | Кто | Вход | Выход | Gate |
|---|------|-----|------|-------|------|
| 0 | Развёртывание стартера | разработчик/агент | `.env`, `verstka/` | рабочий MODX, пустой `Base`, manager | сайт и manager открываются |
| 1 | Аудит макета | агент | `verstka/` | инвентаризация (§20.3) в черновике ТЗ | проект не меняется |
| 2 | Проектирование ТЗ | агент | аудит + правила стартера | `docs/tz-integration.md`, статус `draft` | все поля и источники описаны, вопросы вынесены |
| 3 | Утверждение | разработчик | draft ТЗ | статус `approved`, заполнены `Утвердил` и дата утверждения | **без `approved` код интеграции не пишется** |
| 4 | Реализация | агент | approved ТЗ | элементы, поля, ресурсы, формы, меню | sync + bootstrap + чеклист |
| 5 | Приёмка | разработчик/агент | реализация | отчёт, статус `implemented`; `verstka/` можно удалить | критерии §20.8 |

Этап 0 — это уже описанный `./start-local.sh` (§6). Пайплайн начинается, когда стартер поднят, а `verstka/` лежит в проекте.

### 20.3. Этап 1: аудит макета

Агент работает **только на чтение**: не правит `verstka/`, не создаёт элементы, не запускает код из макета. Результат — таблицы в ТЗ.

Обязательный инвентарь:

1. **Файлы.** `index.html` и другие страницы, внешние и инлайн CSS/JS, шрифты, изображения, favicon, `robots.txt`/`sitemap.xml`, `.htaccess`. Отметить дубли (например, CSS и в `<head>`, и в `style.css`) и версии вида `?v=`.
2. **Страницы и секции.** Для каждой страницы: заголовок, назначение, шаблон, якоря, родитель. Для одностраничника — таблица секций с `id`.
3. **Статично/динамично.** Что уже редактируется, что сейчас рисует JS, что жёстко зашито в HTML.
4. **Повторяемые блоки.** Карточки, пункты, шаги, отзывы, галереи, прайс-строки. Сколько элементов, фиксировано ли количество, есть ли вложенность; если блок собирается JS — какие массивы и поля он использует.
5. **Формы.** Поля, типы, обязательность, валидация, куда уходит заявка, согласие на ПДн, сообщения об успехе и ошибке. Если форм нет — зафиксировать явно.
6. **Меню и ссылки.** Пункты, якоря/URL, внешние ссылки, `target`, мобильное меню.
7. **JS-хуки.** `id`, классы, `data-*`, которые нельзя менять; что JS собирает сам и что должно приходить с сервера.
8. **Изображения.** Количество, имена, форматы, `alt`, размеры, соотношения сторон; что и когда оптимизируется.
9. **SEO.** `title`, `description`, canonical, OG, JSON-LD, robots, sitemap, язык.
10. **Жёсткие параметры.** Фиксированные количества (4 шага, 4 колонки), порядок, анимации, ограничения длины, якоря.
11. **Риски.** Инлайн-CSS, JS-рендер без серверного HTML, дубли контактов, неиспользуемые стили, тяжёлые изображения, сторонние скрипты.

### 20.4. Этап 2: структура ТЗ на интеграцию

Файл — `docs/tz-integration.md` **проекта** (не стартера). В шапке:

```markdown
**Статус:** draft | approved | implemented
**Версия:** 1
**Дата:** YYYY-MM-DD
**Автор:** агент
**Утвердил:** — (разработчик)
**Дата утверждения:** —
**Макет:** `verstka/`
```

Факт утверждения — это статус `approved` в шапке плюс заполненные `Утвердил` и `Дата утверждения`; отдельная подпись не нужна.

Формат — Markdown. Отдельный машиночитаемый JSON-план полей/чанков не требуется: полнота проверяется по таблицам разделов 4–12 и критериям §20.8.

Структура (шаблон — `docs/ai/integration-tz-template.md`, Приложение G):

| № | Раздел | Что фиксирует |
|---|--------|---------------|
| 1 | Исходные данные | файлы, версии, что в макете, что вне его |
| 2 | Карта страниц и секций | таблица из §20.3 |
| 3 | Динамика | что редактируется, что статично, почему |
| 4 | Поля по блокам | имя, тип, где выводится, источник, обязательность, дефолт, поведение при пустом |
| 5 | Повторяемые блоки | схема полей, вложенность, количество, сортировка, публикация |
| 6 | ClientConfig | группы, ключи, значения по умолчанию, где используются |
| 7 | Ресурсы и меню | дерево, alias, шаблон, parent, `hidemenu`, системные настройки |
| 8 | Шаблоны, чанки, сниппеты | файл → имя в MODX → category → назначение |
| 9 | Формы | поля, валидация, hooks, emailTpl, privacy, success/error |
| 10 | Ассеты | что переносится, что генерируется, шрифты, изображения, версионирование |
| 11 | SEO и поведение | title/description/OG/canonical/JSON-LD, JS-хуки, неизменяемые id/классы |
| 12 | Статичные элементы | что сознательно не редактируется и почему |
| 13 | План реализации | порядок шагов и зависимости |
| 14 | Критерии приёмки | проверяемые пункты |
| 15 | Открытые вопросы и решения | вопрос → варианты → решение → кто и когда утвердил |

Правила для полей раздела 4:

- имя поля — `snake_case`, стабильное; оно попадает в TV/ключи/шаблоны;
- тип — в терминах админки: текст, многострочный, изображение, список, флаг, ссылка;
- источник — один из §20.5;
- для необязательного поля описано поведение при пустом значении (не выводить тег, подставить общее значение, скрыть блок);
- поля, которые нельзя редактировать (якоря, id секций, классы-хуки), перечислены в разделе 12 с причиной.

### 20.5. Правила выбора источника данных

| Что | Источник | Почему |
|-----|----------|--------|
| Контакты, соцсети, бренд, логотип, общие тексты; email форм — если формы есть в макете | ClientConfig | одно значение на весь сайт, меняется без правки шаблонов |
| Заголовки, тексты, картинки одной страницы | TV | привязано к странице/шаблону |
| Повторяемый блок внутри страницы (FAQ, преимущества, шаги, прайс-строки) | MIGX TV + row-tpl + `getImageList` | список редактируется без дублирования HTML |
| Сущности с отдельными страницами и связями (работы → авто → фото) | ресурсы + Collections (или компонент) | нужны URL, дерево и связи |
| Меню | по ТЗ на интеграцию: `menu_parent` + `pdoMenu` для многостраничника; якоря/иной вариант для лендинга | не хардкодить пункты; для лендинга дерево ресурсов может быть избыточным |
| SEO страницы | поля ресурса + TV-fallback | `longtitle`, `description`, OG |
| Технические значения (id ресурсов, лимиты, флаги) | системные настройки | это не клиентские данные |
| Разметка, CSS, JS, иконки | static elements / `assets/` | это код, а не контент |

Запрещено:

- дублировать телефон, адрес или соцсети одновременно в TV и ClientConfig;
- отдавать редактору один HTML-блок вместо набора полей;
- оставлять повторяемый блок статичным HTML «пока так»;
- выбирать MIGX для сущностей, которым нужны собственные URL (это ресурсы/Collections);
- придумывать поля, которых нет в макете, без явного решения в ТЗ.

### 20.6. Этап 3: утверждение

1. Агент показывает краткое резюме: страницы, повторяемые блоки, формы, список полей и ключей ClientConfig, открытые вопросы.
2. Разработчик отвечает по каждому вопросу; ответы фиксируются в разделе «Решения» с датой.
3. Разработчик утверждает ТЗ: ставит в шапке статус `approved`, заполняет `Утвердил` и `Дата утверждения`. Коммит `docs: approve integration TZ` делается для истории, но источник истины — статус в шапке.
4. Пока статус не `approved`, запрещены изменения в `assets/static/elements/`, bootstrap-скриптах, ассетах и ресурсах, относящиеся к интеграции. Разрешены только развёртывание стартера и аудит.
5. Изменение макета после утверждения — новая версия ТЗ (`Версия: 2`) и повторное утверждение затронутых разделов. Молчаливое расхождение кода и ТЗ запрещено.

### 20.7. Этап 4: реализация по ТЗ

Порядок:

1. Ассеты: `verstka/` → `assets/css|js|fonts|images`.
2. Каркас: `head`, `header`, `footer`, `scripts`.
3. Секции страниц — чанки в `chunks/blocks/` по разделу 8 ТЗ на интеграцию.
4. Шаблоны типов страниц в `templates/`, собирающие нужные секции через `{include}`.
5. Поля: bootstrap (`upsertTv`, ClientConfig, MIGX) — не руками в manager.
6. Ресурсы и privacy: bootstrap; меню — по ТЗ на интеграцию (`pdoMenu` или иной вариант).
7. Формы: FormIt/FetchIt, emailTpl, privacy.
8. SEO: meta, OG, canonical, JSON-LD.
9. `./tools/sync-static.sh import`, bootstrap, очистка кэша.
10. Проверка по критериям §20.8 и чеклисту `docs/agents.md`.

Правила:

- каждый элемент и поле — из ТЗ; отклонение оформляется правкой ТЗ, а не «так удобнее»;
- имена полей, чанков, ключей и ресурсов — как в ТЗ, без самовольного переименования;
- контент не дублируется между ClientConfig, TV и чанками;
- JS-хуки и `id` секций сохраняются, если ТЗ не разрешает иное;
- после реализации — отчёт: что сделано, отклонения, что осталось, статус `implemented`;
- после приёмки `verstka/` больше не нужна: удалить отдельным коммитом (`chore: remove verstka after integration`). До приёмки она остаётся эталоном и не удаляется.

### 20.8. Критерии приёмки интеграции

1. ТЗ утверждено до первого коммита интеграции.
2. Все поля из ТЗ существуют и редактируются; пустое необязательное поле не оставляет пустых тегов.
3. Все повторяемые блоки — MIGX/Collections, а не статичный HTML; количество и сортировка соответствуют ТЗ.
4. Меню реализовано по утверждённому ТЗ; при `pdoMenu` — от `menu_parent`, пункты не хардкодятся; для лендинга допускается якорное меню без отдельного ресурса-контейнера.
5. Формы — FormIt/FetchIt с emailTpl и согласием на ПДн; success/error работают.
6. Контакты, соцсети и бренд — только ClientConfig; дублей в чанках нет.
7. Шаблоны/чанки/сниппеты — в `assets/static/elements/` с `category`; плоского списка нет.
8. SEO: title/description/OG/canonical на каждой странице, JSON-LD из общих данных.
9. `sync-static.sh import` и bootstrap идемпотентны; повторный запуск не создаёт дублей.
10. `tools/verify.sh` проходит; ручные проверки §17.2 — тоже.
11. `verstka/` сохраняется до приёмки и не переписывается под MODX; после статуса `implemented` её можно удалить — история остаётся в Git.

### 20.9. Пример уровня детализации

В проекте `newskiywrap.ru` (вне стартера) лежит `docs/tz-modx-admin.html` — ТЗ на интеграцию, сделанное по этому принципу для одностраничника: 15 блоков, 2 блока рисуются из JS-массивов, форм нет, контакты продублированы 8 раз, есть таблица «поле → место в вёрстке» и схема данных «работы → авто → фото». Это ориентир по глубине: не «список чанков», а разбор макета и решение по каждому полю.

---

## 21. Открытые вопросы для обсуждения

Решено: имена каталогов, префикс таблиц и `MODX_CONFIG_KEY` — см. §3.6.

Решено (2026-12-09): ТЗ на интеграцию хранится в `docs/tz-integration.md` проекта; формат — Markdown; отдельный машиночитаемый JSON-план не нужен, полнота проверяется по таблицам разделов 4–12 и критериям §20.8.

Решено (2026-12-09): стартер поставляется без MODX. При первом запуске проекта ядро скачивается, устанавливается и коммитится в Git проекта (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы); установщик `setup/` и runtime/секреты (`core/config/*.inc.php`, `core/cache/`, `.env`, дампы) не хранятся (§2.1, §4.1, §5).

Решено (2026-12-09): структура чанков — `layout/menu/blocks/forms/tpl/common`, без `chunks/pages/`. Шаблоны типов страниц лежат в `templates/` и собираются из чанков; секции страниц — чанки в `chunks/blocks/` с префиксами `home_*`, `contacts_*` (§11–§12).

Решено (2026-12-09): `robots.txt` — статический текст без динамики; `sitemap.xml` — `application/xml`, исключает `searchable=0`, строится штатным `pdoSitemap` без своего шаблона/сниппета (§10.5).

Решено (2026-12-09): базовые группы ClientConfig — «Контакты» (включая соцсети), «SEO», «Шаблон». Группа «Формы» и другие группы не создаются заранее, а добавляются после анализа макета перед интеграцией (§9.2).

Решено (2026-12-09): ресурс `privacy` создаётся bootstrap-скриптом; отдельный ресурс-контейнер `menu` и настройка `menu_parent` в базовый набор не входят. Реализация меню определяется после анализа макета в ТЗ на интеграцию: `pdoMenu` для многостраничного дерева, для лендинга — якорные ссылки или другой вариант.

Решено (2026-12-09): MODX-плейсхолдеры `[[!+fi.*]]` остаются только в чанке формы; все остальные шаблоны и чанки — Fenom (§8.4).

Решено (2026-12-09): extras обновляем до последних версий, совместимых с MODX 3; совместимость и регресс проверяются до коммита, проверенные версии фиксируются в `docs/packages.md` (§15).

Решено (2026-12-09): ТЗ на интеграцию утверждает разработчик, меняя статус в шапке на `approved` и заполняя `Утвердил` и `Дата утверждения`; отдельная подпись не нужна, коммит — для истории (§20.6).

Решено (2026-12-09): деплоя через Git/CI нет. Файлы на прод переносятся архивом вручную; `core/config/<key>.inc.php` правится на месте (доступы к БД), дамп импортируется вручную. Пути не правятся (переносимые), `site_url`/`http_host`/`base_url` — константы этого конфига, при необходимости обновляются `tools/set-site-url.php` (§14.4–14.5).

1. **Список системных настроек:** какой финальный набор? (ТЗ даёт базовый.)

---

## Приложение A. Что сохраняем/меняем в `modx-starter`

| Компонент | Решение |
|-----------|---------|
| `start-local.sh` | Сохранить, добавить fetch MODX и новые проверки |
| `tools/first-run.sh` | Сохранить, добавить bootstrap; проверять `${MODX_MANAGER_DIR}`, `${MODX_CONNECTORS_DIR}`, `${MODX_CONFIG_KEY}` |
| `tools/generate-setup-config.php` | Сохранить, добавить `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_CONFIG_KEY`, `MODX_TABLE_PREFIX` |
| `tools/install-extras.php` | Изменить: читать `packages/` |
| `tools/modx-sync-static-elements.php` | Сохранить, использовать `assets/static/elements/` |
| `tools/sync-static.sh` | Путь не меняется; убрать необходимость `--elements-path` |
| `tools/post-install.php` | Сохранить, использовать `${MODX_CONFIG_KEY}`, дополнить/влить в bootstrap |
| `tools/set-site-url.php` | Новый: идемпотентно выставляет `MODX_SITE_URL`/`MODX_HTTP_HOST`/`MODX_BASE_URL` в `core/config/<key>.inc.php` после переноса |
| `tools/db-dump.sh` / `db-restore.sh` | Сохранить для локального переноса офис ↔ дом (Docker); на проде импорт дампа вручную |
| `.gitlab-ci.yml` / GitLab-деплой | Не переносить: на прод файлы попадают архивом вручную, CI-деплой не используется |
| `README.md` | Сделать коротким входом; детали — в `docs/README.md` |
| `AGENTS.md` | Короткий указатель; полные правила — `docs/agents.md` |
| `PACKAGES.md` | Перенести в `docs/packages.md`, обновить пояснения |
| `STATIC_ELEMENTS.md` | Перенести в `docs/static-elements.md`, переписать под `assets/static/elements/` |
| `PROMPT_LAYOUT.md` | Перенести в `docs/ai/layout-integration.md` |
| `TZ.md` | Перенести в `docs/decisions/tz.md` |
| `.cursor/rules/` | Переписать + добавить `fenom.mdc`, `clientconfig.mdc`, `seo.mdc`; `modx-starter.mdc` ссылается на `docs/agents.md` |
| `assets/static/elements/` | Оставить путь, переструктурировать папки внутри |
| `modx-setup/` / `setup/` | Старый `modx-setup/` не нужен. Установщик скачивается по требованию в runtime `/setup/` и удаляется после install/upgrade; в стартере и проекте не хранится |
| `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/` | Хранить в Git (распакованная advanced-раскладка); исключаются `core/config/*.inc.php`, `core/cache/`, `core/export/`, `core/import/` |
| `config.core.php`, `index.php`, `ht.access` | Хранить в Git вместе с раскладкой; `config.core.php` — с переносимыми путями (`__DIR__`/`dirname`) |
| `.gitignore` | Переписать: не игнорировать ядро и картинки сайта; игнорировать runtime и секреты |
| `verstka/` | Сохранить как эталон на время интеграции; после приёмки можно удалить (история в Git) |
| `dumps/` | Сохранить |

---

## Приложение B. Пример массива настроек

```php
// tools/bootstrap/settings.php (фрагмент)
return [
    'friendly_urls' => '1',
    'use_alias_path' => '1',
    'friendly_urls_strict' => '0',
    'link_tag_scheme' => 'full',
    'automatic_alias' => '1',
    'friendly_alias_translit' => 'ru',
    'friendly_alias_lowercase_only' => '1',
    'container_suffix' => '/',
    'use_weblink_target' => '1',

    'cultureKey' => 'ru',
    'manager_language' => 'ru',
    'date_timezone' => 'Europe/Moscow',
    'modx_charset' => 'utf-8',
    'auto_check_pkg_updates' => '0',
    'send_powered_by_header' => '0',

    'pdotools_fenom_parser' => '1',
    'pdotools_fenom_default' => '1',
    'pdotools_fenom_php' => '0',
    'pdotools_fenom_modx' => '0',
    'pdotools_fenom_cache' => getenv('APP_ENV') === 'prod' ? '1' : '0',
    'pdotools_fenom_save_on_errors' => getenv('APP_ENV') === 'prod' ? '0' : '1',
    'pdotools_fenom_options' => '{"auto_escape":false}',
];
```

---

## Приложение C. Пример ключей ClientConfig

```php
// tools/bootstrap/clientconfig.php (фрагмент)
$groups = [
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
    'SEO' => [
        'seo_title_suffix' => ['Суффикс title', 'textfield', ''],
        'seo_default_description' => ['Description по умолчанию', 'textarea', ''],
        'seo_og_image' => ['OG-картинка', 'image', '/assets/images/og.jpg'],
        'seo_yandex_verification' => ['Яндекс: подтверждение', 'textfield', ''],
        'seo_google_verification' => ['Google: подтверждение', 'textfield', ''],
        'seo_noindex_site' => ['Запретить индексацию', 'checkbox', '0'],
    ],
    'Шаблон' => [
        'brand_name' => ['Название бренда', 'textfield', 'MODX Starter'],
        'brand_tagline' => ['Слоган', 'textfield', ''],
        'brand_logo' => ['Логотип', 'image', '/assets/images/logo.svg'],
        'layout_theme_color' => ['theme-color', 'textfield', '#ffffff'],
        'layout_header_cta_text' => ['Текст CTA в шапке', 'textfield', 'Связаться'],
        'layout_header_cta_url' => ['Ссылка CTA в шапке', 'textfield', '#'],
        'footer_legal' => ['Юридический текст', 'textarea', ''],
    ],
    // «Формы» и другие группы добавляются после анализа макета
    // перед интеграцией, если в нём есть формы/соответствующие данные.
];
```

---

## Приложение D. Пример содержимого ресурсов

### `robots`

```text
User-agent: *
Allow: /

Disallow: /xf44GrsdzKvq/
Disallow: /PS7YoOo80/
Disallow: /core/
Disallow: /assets/components/
Disallow: /setup/

Sitemap: [[++site_url]]sitemap.xml
```

> Пример для дефолтных `MODX_MANAGER_DIR=xf44GrsdzKvq` и `MODX_CONNECTORS_DIR=PS7YoOo80`. Bootstrap подставляет актуальные имена.

### `sitemap`

```text
[[!pdoSitemap?
  &scheme=`full`
  &context=`web`
  &cache=`0`
  &showHidden=`0`
  &hideUnsearchable=`1`
]]
```

---

## Приложение E. Пример `manifest.json`

```json
{
  "templates": {
    "assets/static/elements/templates/base.template.tpl": {
      "name": "Base",
      "category": "Шаблоны"
    },
    "assets/static/elements/templates/home.template.tpl": {
      "name": "Home",
      "category": "Шаблоны"
    }
  },
  "chunks": {
    "head": { "category": "Каркас" },
    "header": { "category": "Каркас" },
    "footer": { "category": "Каркас" },
    "scripts": { "category": "Каркас" },
    "menu_outer": { "category": "Меню" },
    "menu_row": { "category": "Меню" },
    "menu_parent": { "category": "Меню" },
    "home_hero": { "category": "Блоки" },
    "home_faq": { "category": "Блоки" },
    "home_cta": { "category": "Блоки" },
    "form_callback": { "category": "Формы" },
    "form_callback_email": { "category": "Формы" },
    "tpl_faq": { "category": "tpl" }
  },
  "snippets": {
    "site_asset": { "category": "Сайт" },
    "site_canonical": { "category": "Сайт" },
    "site_robots_meta": { "category": "Сайт" },
    "site_og_image": { "category": "Сайт" },
    "site_year": { "category": "Сайт" }
  }
}
```

---

## Приложение F. Чек-лист обсуждения

- [x] Выбран Advanced; `manager/`/`connectors/` создаются установщиком из `core.transport.zip` при первичной заливке (`inplace=0`) и коммитятся; `first-run.sh` работает с `inplace=1`.
- [x] Стартер без MODX; при первом запуске ядро скачивается, ставится и коммитится в проект (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы); установщик `setup/` не хранится, runtime и секреты — нет (решение 2026-12-09).
- [x] Конфиги переносимые: `MODX_CORE_PATH` через `__DIR__`/`dirname`, в `core/config/<key>.inc.php` пути считаются от `dirname(__DIR__, 2)`, абсолютных путей нет (решение 2026-12-09).
- [x] Согласовать имена каталогов по умолчанию: `xf44GrsdzKvq` (manager) и `PS7YoOo80` (connectors).
- [x] Согласовать `MODX_TABLE_PREFIX`: `aR4huh_`.
- [x] Согласовать `MODX_CONFIG_KEY`: `config-LicVSn`.
- [x] Подтвердить путь `assets/static/elements/` и структуру папок. Решено: путь остаётся, меняется внутренняя структура.
- [x] Структура чанков: `layout/menu/blocks/forms/tpl/common`, без `chunks/pages/`; шаблоны типов страниц в `templates/`, собираются из чанков (решение 2026-12-09).
- [x] Перенести документацию в `docs/`; в корне — тонкие `README.md` и `AGENTS.md`.
- [ ] Утвердить список системных настроек.
- [x] Утвердить базовые группы ClientConfig: «Контакты» (включая соцсети), «SEO», «Шаблон»; «Формы» и другие — после анализа макета перед интеграцией (решение 2026-12-09).
- [x] Базовые ресурсы: `privacy` создаётся автоматически; отдельный ресурс-контейнер `menu` не создаётся, реализация меню — после анализа макета (решение 2026-12-09).
- [x] MODX-плейсхолдеры `[[!+fi.*]]` — только в чанке формы, остальное на Fenom (решение 2026-12-09).
- [x] `robots.txt` — статический текст без динамики; `sitemap.xml` исключает ресурсы с `searchable=0` через `&hideUnsearchable=`1`` (решение 2026-12-09).
- [x] MIME для `sitemap.xml` — `application/xml` (решение 2026-12-09); XML content type переопределяется в bootstrap, `&forceXML` не использовать.
- [x] Sitemap строится штатным `pdoSitemap`, без своего шаблона/сниппета (решение 2026-12-09).
- [x] Прод: перенос архивом вручную (без Git/CI); `core/config/<key>.inc.php` правится на месте (доступы к БД), дамп импортируется вручную; пути переносимые, `site_url`/`http_host`/`base_url` — константы конфига, при необходимости `tools/set-site-url.php` (решение 2026-12-09; §14.4–14.5).
- [x] Extras: обновляем до последних MODX 3-совместимых версий, проверяем совместимость и регресс, фиксируем проверенные версии в `docs/packages.md` (решение 2026-12-09).
- [ ] Определить, нужен ли `tools/update-modx.sh` в v1.
- [x] Утвердить место ТЗ на интеграцию: `docs/tz-integration.md` (решение 2026-12-09); статусы `draft/approved/implemented`; интеграция без `approved` запрещена.
- [x] Утверждение ТЗ на интеграцию — разработчик через статус `approved` в шапке + `Утвердил` и `Дата утверждения` (решение 2026-12-09).
- [x] Утвердить формат ТЗ на интеграцию: Markdown по шаблону Приложения G; отдельный JSON-план не нужен (решение 2026-12-09).

---

## Приложение G. Шаблон ТЗ на интеграцию

Файл `docs/ai/integration-tz-template.md` в стартере; при работе над проектом копируется в `docs/tz-integration.md`.

````markdown
# ТЗ на интеграцию: <название проекта>

**Статус:** draft
**Версия:** 1
**Дата:** YYYY-MM-DD
**Автор:** <агент>
**Утвердил:** — (разработчик)
**Дата утверждения:** —
**Макет:** `verstka/`

## 1. Исходные данные

| Файл / папка | Что это | Важно для интеграции |
|--------------|---------|----------------------|
| `index.html` | ... | ... |
| `style.css` | ... | ... |
| `script.js` | ... | ... |
| `fonts/`, `images/` | ... | ... |
| `robots.txt`, `sitemap.xml` | ... | ... |

## 2. Карта страниц и секций

| № | Страница / секция | Якорь / id | Содержимое | Сейчас | Источник после интеграции |
|---|-------------------|------------|------------|--------|---------------------------|
| — | ... | ... | ... | HTML / JS | TV / MIGX / ClientConfig / ресурс / статика |

## 3. Динамика

| Блок | Статично | Редактируется | Почему |
|------|----------|---------------|--------|
| ... | ... | ... | ... |

## 4. Редактируемые поля по блокам

### 4.1. <Блок>

| Поле | Тип | Где выводится | Источник | Обяз. | По умолчанию | При пустом |
|------|-----|---------------|----------|-------|--------------|------------|
| `field_name` | текст / многострочный / изображение / список / флаг / ссылка | ... | TV / MIGX / ClientConfig | да/нет | ... | не выводить / fallback / скрыть блок |

## 5. Повторяемые блоки

### 5.1. <Блок>

| Поле | Тип | Описание | Обяз. |
|------|-----|----------|-------|
| ... | ... | ... | ... |

- Количество: фиксировано (N) / произвольное.
- Сортировка: поле `sort` / порядок создания.
- Публикация: флаг `published`.
- Вложенность: ... (например, работа → авто → фото).

## 6. ClientConfig

| Группа | Ключ | Тип | Значение по умолчанию | Где используется |
|--------|------|-----|----------------------|------------------|
| Контакты | `contact_phone` | textfield | ... | header, footer, booking |

## 7. Ресурсы, меню, системные настройки

| Ресурс | Alias | Шаблон | Parent | Hidemenu | Назначение |
|--------|-------|--------|--------|----------|------------|
| ... | ... | ... | ... | ... | ... |

| Настройка | Значение | Зачем |
|-----------|----------|-------|
| `menu_parent` | ... | только если меню реализуется на pdoMenu; для лендинга настройка не нужна |

## 8. Шаблоны, чанки, сниппеты

| Файл | Имя в MODX | Category | Назначение |
|------|------------|----------|------------|
| `templates/base.template.tpl` | `Base` | Шаблоны | каркас простой страницы |
| `templates/home.template.tpl` | `Home` | Шаблоны | главная, собирает `home_*` чанки |
| `chunks/layout/header.chunk.tpl` | `header` | Каркас | шапка |
| `chunks/blocks/home_hero.chunk.tpl` | `home_hero` | Блоки | секция главной |
| ... | ... | ... | ... |

## 9. Формы

| Форма | Поля | Валидация | Hooks | EmailTpl | Privacy | Success / Error |
|-------|------|-----------|-------|----------|---------|----------------|
| ... | ... | ... | spam, email | ... | `privacy` | ... |

## 10. Ассеты

| Что | Откуда | Куда | Примечание |
|-----|--------|------|------------|
| CSS | `verstka/style.css` | `assets/css/site.css` | убрать дубль с инлайном |
| JS | `verstka/script.js` | `assets/js/site.js` | ... |
| Шрифты | `verstka/fonts/` | `assets/fonts/` | ... |
| Изображения | `verstka/images/` | `assets/images/` | ... |

## 11. SEO и поведение

| Страница | Title | Description | OG | Canonical | JSON-LD |
|----------|-------|-------------|----|-----------|---------|
| ... | ... | ... | ... | ... | ... |

Неизменяемые JS-хуки: `#works-grid`, `.nav-toggle`, `data-...`.

## 12. Статичные элементы и жёсткие параметры

| Что | Почему не редактируется |
|-----|-------------------------|
| Якоря секций | ломают навигацию |
| Количество колонок таблицы | завязано на CSS |
| ... | ... |

## 13. План реализации

1. Ассеты → `assets/`.
2. Каркас: `head`, `header`, `footer`, `scripts`.
3. Секции страниц — чанки в `blocks/`.
4. Шаблоны типов страниц, собирающие секции.
5. Поля: bootstrap (TV, ClientConfig, MIGX).
6. Ресурсы и `privacy`; меню — по решению ТЗ (pdoMenu или иной вариант).
7. Формы.
8. SEO.
9. Sync, bootstrap, проверка.

## 14. Критерии приёмки

- [ ] Все поля из раздела 4 существуют и редактируются.
- [ ] Повторяемые блоки — MIGX/Collections, количество и сортировка по ТЗ.
- [ ] Меню реализовано по ТЗ (pdoMenu для многостраничника или якоря для лендинга), формы — FormIt/FetchIt.
- [ ] Контакты и бренд — только ClientConfig.
- [ ] SEO заполнено, `verify.sh` проходит.

## 15. Открытые вопросы и решения

| № | Вопрос | Варианты | Решение | Кто / когда |
|---|--------|----------|---------|-------------|
| 1 | ... | ... | ... | ... |

## Журнал версий

| Версия | Дата | Что изменилось | Кто утвердил |
|--------|------|----------------|--------------|
| 1 | YYYY-MM-DD | первая версия | — |
````


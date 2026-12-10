# Техническое задание: `my-modx-starter`

**Статус:** approved  
**Дата:** 2026-12-08 (обновлено 2026-12-10)  
**Основа:** [`modx-starter`](../modx-starter/) (MODX Revolution 3.2.4, Deploy Local, Docker)  
**Цель:** новый стартовый набор для быстрого развёртывания проектов на MODX 3 с преднастройками, Fenom, ClientConfig, готовыми `robots.txt` / `sitemap.xml` и инструкциями для ИИ-агентов по интеграции вёрстки.

---

## 0. Краткое резюме

Стартер должен делать «из коробки»:

1. Стартер поставляется **без MODX**. При первом запуске проекта скачивать официальную **Advanced**-сборку MODX Revolution 3, устанавливать её локально через Deploy Local (`dl`) + Docker с переименованными служебными каталогами и своим префиксом таблиц, а после установки коммитить полученную раскладку (`core/`, `manager`/`connectors`, корневые файлы) в Git проекта. Установщик в Git не попадает.
2. Применять согласованный набор системных настроек (§7.1–§7.5): ЧПУ и локаль, загрузки файлов, настройки manager, Fenom, кэш, SEO-базис, схема URL — full.
3. Включать **Fenom** для шаблонов и чанков (через pdoTools 3) и использовать его как основной синтаксис сайта.
4. Создавать **ClientConfig** с группами «Контакты» (все, что относится к контактам - телефоны, почта, соцсети), «SEO» (должно быть поле с галочкой для запрета индексации всего сайта), «Шаблон» (поля для редактирования чего-то типа копирайта) и выводить значения в шаблоне через `{$_modx->config.*}`. Точный список полей для ClientConfig будет согласован после анализа макета с помощью ИИ перед интеграцией.
5. Создавать ресурсы **`robots.txt`** (content-type `text/plain`) и **`sitemap.xml`** (content-type `XML`, на базе `pdoSitemap` из pdoTools).
6. Хранить шаблоны, чанки и сниппеты в Git как static elements.
7. Содержать тонкие `README.md` и `AGENTS.md` в корне, полные правила и справочники в `docs/`, отдельное практическое руководство `docs/quickstart.md` («как пользоваться стартером», без лишнего), правила `.cursor/rules/` и отдельный промпт для ИИ-агента по интеграции вёрстки из `verstka/`.
8. Сохранять подходы `modx-starter`: Docker/`dl`, отвязка Git от стартера, дампы БД для переноса офис ↔ дом, идемпотентные bootstrap-скрипты.
9. Формализовать интеграцию вёрстки как двухфазный процесс: агент анализирует `verstka/` и готовит отдельное **ТЗ на интеграцию**, разработчик утверждает его статусом в шапке, и только после этого создаются чанки, поля и пр. (§20).
10. Создавать источник файлов **`ResourceMediaPath`**, который складывает загрузки из TV в папку ресурса по `RESOURCE_MEDIA_PATH` через обёртку `site_resource_media_path` над `migxResourceMediaPath`; без определённого `docid` загрузка блокируется. Файловые, изображенческие и MIGX-TV используют источник для загрузок.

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
| `tools/*` | Сохраняем `db-dump.sh`, `db-restore.sh`, `sync-static.sh`, добавляем `fetch-modx.sh` (первичная заливка ядра), `verify.sh` и `verify.php` |
| Идемпотентные bootstrap-скрипты | Развиваем в модульный `tools/site-bootstrap.php` |
| Перенос БД офис ↔ дом | Сохраняем через `dumps/` |
| `.env.example` | Расширяем: версия/сборка MODX, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX`, `MODX_CONFIG_KEY`, `APP_ENV`, имя сайта |

---

## 2. Что меняем принципиально

1. **Стартер без MODX, проект — с MODX в Git (решение 2026-12-09).** Исходный стартер содержит только проект: элементы, ассеты, настройки, bootstrap, документацию, transport.zip extras. При первом запуске `fetch-modx.sh` скачивает advanced-архив, `first-run.sh` устанавливает MODX, после чего `start-local.sh` коммитит полученную раскладку: `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые `index.php`/`config.core.php`/`ht.access`. Установщик `setup/` в Git не хранится и удаляется после установки. Не коммитятся runtime и секреты: `core/config/${MODX_CONFIG_KEY}.inc.php`, `core/cache/`, `setup/`, `.env`, дампы. Клон уже инициализированного проекта содержит ядро и не скачивает его; установщик доставляется только чтобы выполнить install.
2. **Новая структура внутри `assets/static/elements/`.** Путь остаётся как в `modx-starter`; меняется внутренняя раскладка папок (см. §11).
3. **Fenom как основной синтаксис.** Шаблоны и чанки сайта пишутся на Fenom; MODX-теги `[[...]]` в них не используются (кроме документированных исключений вроде FormIt).
4. **ClientConfig — единый источник клиентских настроек.** Телефоны, соцсети, SEO, логотип, тексты подвала — не хардкодятся в чанках. Email/тема форм добавляются отдельной группой только если формы есть в макете.
5. **`robots.txt` и `sitemap.xml` — ресурсы MODX,** а не физические файлы. Это позволяет редактировать их из manager и строить sitemap динамически.
6. **Появляется слой документации для ИИ:** `docs/agents.md`, `docs/fenom.md`, `docs/clientconfig.md`, `docs/seo.md`, `docs/ai/layout-integration.md`, обновлённые `.cursor/rules/`.
7. **Меняется `.gitignore`:** ядро MODX, появившееся после первого запуска проекта, и изображения сайта коммитятся; установщик (`setup/`) не коммитится — скачивается по требованию и удаляется; исключаются runtime и секреты (`core/config/*.inc.php`, `core/cache/`, `.env`, дампы). Это исправляет известную ловушку старого стартера с картинками.
8. **Источник файлов на ресурс.** Создаётся media source `ResourceMediaPath` с `basePath`/`baseUrl` = ``[[!site_resource_media_path? &createFolder=`1`]]``; путь и fallback берутся из настроек `resource_media_*`. Файловые, изображенческие и MIGX-TV получают этот источник; папка ресурса создаётся при сохранении ресурса, а до первого сохранения загрузка блокируется (fallback не используется). MIGX обязателен; источник создаётся bootstrap после static elements и до TV.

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
   - абсолютными `context_mgr_path` / `context_mgr_url` (из `MODX_MANAGER_DIR` и `DOCUMENT_ROOT`);
   - абсолютными `context_connectors_path` / `context_connectors_url` (из `MODX_CONNECTORS_DIR` и `DOCUMENT_ROOT`);
   - `core_path`, `context_web_path` / `context_web_url` и остальными путями;
   - `http_host` из `HTTP_HOST`, `https_port=443`;
   - `table_prefix` из `MODX_TABLE_PREFIX`;
   - `cmsadmin` / `cmspassword` / `cmsadminemail` из `ADMIN_USER` / `ADMIN_PASSWORD` / `ADMIN_EMAIL`;
   - `language` из `MODX_LANGUAGE`;
   - **`inplace` / `unpacked`** динамически: `0`/`0` при первой установке advanced (установщик создаёт manager/connectors/корневые файлы и распаковывает `core.transport.zip`); `1`/`1` в клоне инициализированного проекта или для traditional.
4. Запускает advanced-установщик (`@advanced@`) в CLI: `php setup/index.php --installmode=new --config=setup/config.xml`.
5. Удаляет runtime `/setup/` и проверяет: `${MODX_MANAGER_DIR}/` открывается, `${MODX_CONNECTORS_DIR}/system/phpthumb.php` существует, `${MODX_CONNECTORS_DIR}/config.core.php` существует; если имена не `manager`/`connectors`, старые `/manager/` и `/connectors/` отсутствуют.

> В клоне уже инициализированного проекта (`core/` и manager/connectors есть, а config-файл — нет, он не в Git) first-run использует `inplace=1`/`unpacked=1`; `inplace=0`/`unpacked=0` — только при первой установке или восстановлении manager/connectors из `core.transport.zip`.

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
│   ├── resourcefiles/            # загрузки TV по ресурсам: {id}/ (см. §7.6)
│   │   ├── .gitkeep
│   │   └── .htaccess             # запрет исполнения PHP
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
│           ├── plugins/          # плагины сайта и их события (manifest.json)
│           │   └── resource_media_cleanup.plugin.php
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
│   │   ├── media-sources.php     # ResourceMediaPath: папка загрузок на ресурс
│   │   ├── fenom.php             # pdotools_fenom_*
│   │   ├── clientconfig.php      # группы и ключи ClientConfig
│   │   ├── content-types.php     # HTML/Text/XML расширения
│   │   ├── resources.php         # robots, sitemap, privacy (ресурс menu не создаётся)
│   │   └── tvs.php               # опционально: базовые TV
│   ├── post-install.php          # home, default_template, HTTPS proxy
│   ├── db-dump.sh
│   ├── db-restore.sh
│   ├── verify.php                # MODX-проверки: настройки, элементы, ресурсы, TV
│   └── verify.sh                 # точка входа: окружение, Git, HTTP + вызов verify.php
│
├── docs/
│   ├── README.md
│   ├── quickstart.md
│   ├── agents.md
│   ├── architecture.md
│   ├── settings.md
│   ├── media-sources.md
│   ├── fenom.md
│   ├── clientconfig.md
│   ├── seo.md
│   ├── deploy.md
│   ├── troubleshooting.md
│   ├── packages.md
│   ├── static-elements.md
│   ├── ai/
│   │   ├── layout-integration.md
│   │   └── integration-tz-template.md
│   └── decisions/
│       └── tz.md
│
├── .cursor/rules/
│   ├── modx-starter.mdc
│   ├── static-elements.mdc
│   ├── fenom.mdc
│   ├── clientconfig.mdc
│   ├── media-sources.mdc
│   ├── seo.mdc
│   └── verstka-integration.mdc
│
├── verstka/.gitkeep              # эталон вёрстки; удаляется после приёмки интеграции
└── dumps/.gitkeep                # SQL-дампы, в Git не коммитятся
```

Назначение файлов `docs/` — §13.6; здесь только состав.

В корне остаются только два `.md`:

- `README.md` — короткий вход: что это, требования, ссылки на `docs/` и `docs/quickstart.md`;
- `AGENTS.md` — короткий указатель для ИИ: 10–20 строк + ссылка на `docs/agents.md`.

`docs/quickstart.md` — отдельное практическое руководство «как пользоваться стартером»: только шаги, команды, адреса и ссылки, без теории и дублирования других документов.

Полные правила и справочники — в `docs/`. `.cursor/rules/modx-starter.mdc` с `alwaysApply: true` явно отправляет агента в `docs/agents.md`. ТЗ лежит в `docs/decisions/tz.md`.

### 4.1. Что хранится и что не хранится в Git (проект после первого запуска)

После первого запуска проекта в Git коммитится раскладка MODX: `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые `index.php`/`config.core.php`/`ht.access`. В исходном стартере этих каталогов нет. Установщик в Git не хранится: `fetch-modx.sh` доставляет `setup/` во временный runtime `/setup/`, который удаляется после install. Исключаются runtime и секреты:

```
setup/                              # runtime-установщик, удаляется после install
core/config/${MODX_CONFIG_KEY}.inc.php
core/cache/
core/export/
core/import/
core/xpdo/cache/
assets/cache_image/
assets/components/*
uploads/
.env
.docker/
dumps/*.sql
```

`.env` и `.modx-version` остаются в `.gitignore`. В клоне без них версия читается из закоммиченного `core/docs/version.inc.php`.

`core/packages/*.transport.zip` — хранятся вместе с ядром. Это осознанный компромисс: ~13 МБ бинарников, зато extras воспроизводимы и доступны offline. Распакованные `core/packages/<signature>/` не коммитятся (кроме `core/packages/core/`, нужного установщику).

`RESOURCE_MEDIA_ROOT` (по умолчанию `assets/resourcefiles/`) — коммитится вместе с `assets/` (загрузки TV по ресурсам). Обязательны `.gitkeep` и `.htaccess` в нём; при большом объёме файлов папку можно исключить отдельным решением и синхронизировать uploads.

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
├── plugins/
└── manifest.json
```

`assets/static/` — техническая папка исходников; публичные ассеты (`css/`, `js/`, `images/`, `fonts/`) лежат рядом, в `assets/`. Это компромисс: sync-скрипт уже рассчитан на этот путь, но исходники находятся в web-root. Поэтому обязательно закрыть `assets/static/` от прямого HTTP-доступа через `assets/static/.htaccess` (`Require all denied`), иначе `*.snippet.php` можно запросить напрямую. Файл `assets/static/.htaccess` хранится в Git; корневой `.htaccess` генерируется и в Git не попадает. Правило нужно проверить в `tools/verify.sh`.

---

## 5. Хранение и первичная заливка MODX

Исходный стартер не содержит MODX. При первом запуске `fetch-modx.sh` скачивает и распаковывает advanced-архив, `first-run.sh` устанавливает MODX, после чего `start-local.sh` коммитит раскладку в проект (см. §4.1). Клон уже инициализированного проекта ядро не скачивает; установщик доставляется только когда нужно выполнить install.

### 5.1. Переменные `.env`

```dotenv
## MODX distribution ##
# latest | конкретная версия, например 3.2.4
MODX_VERSION=latest
# Если API GitHub недоступен при MODX_VERSION=latest
MODX_VERSION_FALLBACK=3.2.4
# Версия, выбранная при первом запуске (записывает fetch-modx.sh)
# MODX_VERSION_RESOLVED=3.2.4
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

## Deploy Local / Docker ##
# Каталог проекта внутри контейнера (нужен установщику и инструментам)
DOCUMENT_ROOT=/var/www/html
MYSQL_VERSION=8.0
# Доступы к БД: dl и MODX используют одни и те же переменные
MYSQL_HOST=db
MYSQL_DATABASE=modx_starter
MYSQL_USER=modx_starter
MYSQL_PASSWORD=modx_starter_local
MYSQL_ROOT_PASSWORD=modx_starter_root_local

## Окружение ##
APP_ENV=local
SITE_NAME="MODX Starter"
# Язык установки MODX и manager
MODX_LANGUAGE=ru
# Домен Deploy Local; пусто — start-local подставит <папка>.localhost
HTTP_HOST=

# Локальный администратор: только для local, на проде сменить
ADMIN_USER=admin
ADMIN_PASSWORD=admin123
ADMIN_EMAIL=admin@example.com

## Git после установки ##
# Имя стартер-репозитория; в auto-режиме по нему определяется отвязка
STARTER_REPO_SLUG=my-modx-starter
# auto | 1 | 0
DETACH_STARTER_GIT=auto

## Источник файлов ресурса ##
RESOURCE_MEDIA_SOURCE_NAME=ResourceMediaPath
RESOURCE_MEDIA_ROOT=assets/resourcefiles/
RESOURCE_MEDIA_PATH=assets/resourcefiles/{id}/
RESOURCE_MEDIA_FALLBACK=assets/resourcefiles/_no-docid/
```

### 5.2. Как определяется «последняя версия»

По умолчанию `MODX_VERSION=latest`: при первом запуске стартер сам определяет последнюю стабильную версию MODX и фиксирует её. В уже инициализированном проекте версия берётся из закоммиченного `core/` и `.env`/`.modx-version` и не меняется. Если `MODX_VERSION_RESOLVED`/`.modx-version` отсутствуют (клон), версия читается из `core/docs/version.inc.php`.

1. Если `MODX_VERSION` — конкретная версия (например `3.2.4`), используем её.
2. Если `MODX_VERSION=latest`:
   - запрашиваем `https://api.github.com/repos/modxcms/revolution/tags?per_page=100`;
   - фильтруем теги вида `vX.Y.Z-pl`;
   - выбираем максимальную стабильную версию;
   - записываем выбранную версию в `MODX_VERSION_RESOLVED` (`.env`) и `.modx-version` (gitignored), чтобы повторный запуск и `--force` использовали именно её, а не новый latest;
   - при недоступности API используем `MODX_VERSION_FALLBACK` (например `3.2.4`) и пишем предупреждение.
3. Формируем URL:

```text
Advanced:    ${MODX_DOWNLOAD_BASE}/${version}/modx-${version}-pl-advanced.zip
Traditional: ${MODX_DOWNLOAD_BASE}/${version}/modx-${version}-pl.zip
             (fallback, если MODX_DISTRIBUTION=traditional)
```

Пример: `https://modx.s3.amazonaws.com/releases/3.2.4/modx-3.2.4-pl-advanced.zip`.

> Проверено 2026-12-08: последний стабильный тег — `v3.2.4-pl` (2026-08-26), S3-URL отдаёт `200 OK`.

### 5.3. Скачивание и установка

`tools/fetch-modx.sh`:

1. Читает `.env`.
2. Режимы:
   - **по умолчанию** (`core/` отсутствует) — первый запуск: скачать архив, распаковать `core/` и runtime `setup/`;
   - **`--setup`** — доставить только установщик в runtime `setup/` (клон проекта без config-файла);
   - **`--force`** — восстановить/заменить ядро из архива той же версии (например, после повреждения).
3. Определяет версию: для первого запуска — `MODX_VERSION` (`latest` или конкретная), для `--force` — `MODX_VERSION_RESOLVED`/текущую из `core/docs/version.inc.php`.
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
9. `--force` (восстановление ядра):
   - повторно распаковывает `core/` и manager/connectors из архива `MODX_VERSION_RESOLVED` (не `latest`);
   - доставляет runtime `setup/` только если нужно повторить установку или восстановить раскладку;
   - патчит `MODX_CONFIG_KEY` в runtime `setup/includes/config.core.php` и корневом `config.core.php`;
   - версия MODX не меняется.
   Для `traditional`: копирует `core/`, `manager/`, `connectors/`, корневые файлы; `setup/` доставляется так же.
10. Проверяет `core/docs/version.inc.php`, пишет версию в `.modx-version` (gitignored) и `MODX_VERSION_RESOLVED` в `.env`. Если этих файлов нет (клон), инструменты используют `core/docs/version.inc.php`.
11. Не трогает `core/config/${MODX_CONFIG_KEY}.inc.php`, `core/cache/`, `.env`, `assets/`.
12. Валидирует имена каталогов: только `[a-zA-Z0-9_-]`, без `/`, `..`, пустых значений.

**Критично:** при первой установке — `inplace=0`/`unpacked=0` (установщик создаёт manager/connectors/корневые файлы). В клоне уже инициализированного проекта, где эти файлы есть, а config-файла нет (он не в Git), — `inplace=1`/`unpacked=1`. Для traditional — `inplace=1`/`unpacked=1`.

**Важно:** все PHP/скрипты (`first-run.sh`, `install-extras.php`, `post-install.php`, sync, bootstrap) должны читать config-файл как `core/config/${MODX_CONFIG_KEY}.inc.php`, а не хардкодить `config.inc.php`.

**Требования к хосту:** `bash`, `git`, `docker`, `dl`; `curl`/`unzip` — только для `fetch-modx.sh`. Для Windows — WSL2/Git Bash.

### 5.4. Обновление MODX не входит в задачи стартера

Стартер запускает проект на зафиксированной версии MODX и не предоставляет `tools/update-modx.sh` или отдельный режим обновления ядра. Версия выбирается при первом запуске, фиксируется в `.env` и в закоммиченном `core/` и далее инструментами стартера не меняется.

Если конкретному проекту всё же нужно перейти на другую версию MODX, это делается вручную вне стартера: скачать дистрибутив, заменить `core/` и manager/connectors, выполнить upgrade штатным установщиком, проверить сайт. Такое решение оформляется отдельно по проекту. Автоматическое обновление при `start-local.sh` не предусмотрено — оно ломает воспроизводимость.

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
$modx_processors_path = MODX_CORE_PATH . 'src/Revolution/Processors/';
```

`MODX_BASE_PATH`/`MODX_BASE_URL`, `MODX_ASSETS_PATH`/`URL`, `MODX_MANAGER_PATH`/`URL`, `MODX_CONNECTORS_PATH`/`URL`, `MODX_CORE_PATH`, `MODX_PROCESSORS_PATH` определяются по тому же принципу и только если ещё не заданы (`if (!defined(...))`).

4. `MODX_CONFIG_KEY` одинаковый во всех трёх `config.core.php`; при смене ключа меняются все три файла и имя `core/config/<key>.inc.php`.
5. Установщик может перезаписать `config.core.php` абсолютными путями — после install `post-install.php` заново применяет переносимые шаблоны.
6. `verify.sh` проверяет: в отслеживаемых конфигах нет абсолютных путей, `MODX_CORE_PATH` задан через `__DIR__`/`dirname`, ключ совпадает во всех файлах.
7. `site_url` и `http_host` — это данные окружения, а не пути: при переносе их по-прежнему проверяем (§14.3), но конфиги править не нужно.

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
   (commit: chore: add MODX ${MODX_VERSION_RESOLVED} distribution). setup/ не коммитится.
10. Напечатать summary: URL, `/${MODX_MANAGER_DIR}/`, логин/пароль из `ADMIN_USER`/`ADMIN_PASSWORD`, версия MODX (`MODX_VERSION_RESOLVED` или `core/docs/version.inc.php`), следующие шаги.
```

### 6.2. `tools/first-run.sh` (внутри контейнера)

```text
1. Создать .htaccess из ht.access, core/.htaccess из core/ht.access.
2. Создать и проверить права на core/cache, core/cache/${MODX_CONFIG_KEY}/setup/,
   core/config, core/export, core/import, core/packages, assets/components.
   Каталог core/cache/${MODX_CONFIG_KEY}/setup/ нужен setup при нестандартном
   MODX_CONFIG_KEY (иначе настройки установки не сохранятся).
3. Дождаться MySQL.
4. Если config-файла нет:
   a. убедиться, что установщик доставлен start-local в runtime setup/
      (иначе вызвать tools/fetch-modx.sh --setup: advanced-архив или MODX_ZIP_PATH);
      в Git setup/ не попадает;
   b. убедиться, что core/ на месте; определить режим:
      если ${MODX_MANAGER_DIR}/index.php уже есть — inplace=1, unpacked=1
      (клон инициализированного проекта: файлы в Git, не хватает только config);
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
5. Удалить runtime setup/ (в Git его нет; при следующем install скачается заново).
6. Установить extras из packages/.
7. Импортировать static elements из assets/static/elements/.
8. Запустить tools/site-bootstrap.php: media-sources.php создаёт ResourceMediaPath
   (имя/путь из .env) после импорта static elements и до tvs.php; TV ссылаются
   на источник по имени.
9. Запустить tools/post-install.php: переписать пути в config.core.php и
   core/config/${MODX_CONFIG_KEY}.inc.php на переносимые (§5.5), настроить
   HTTP_HOST/HTTPS, создать/обновить локального админа из ADMIN_USER/ADMIN_PASSWORD/ADMIN_EMAIL,
   назначить ресурсу 1 шаблон Home, default_template — Base. Перед назначением
   проверить, что шаблон Home импортирован; если нет — exit 1 с понятной ошибкой,
   ресурс без шаблона не оставлять.
10. Очистить кэш.
```

### 6.3. Идемпотентность

| Шаг | Поведение при повторе |
|-----|----------------------|
| fetch MODX | пропуск, если `core/` уже есть; версия фиксируется при первом запуске и не обновляется |
| install | пропуск, если `core/config/${MODX_CONFIG_KEY}.inc.php` есть |
| extras | пропуск уже установленных пакетов |
| static sync | `--no-delete`, обновление по имени/static_file |
| settings | upsert по ключу, значения применяются всегда (технические настройки — источник правды) |
| resource media settings | upsert `resource_media_*`; значения применяются всегда |
| media sources | upsert по имени из `RESOURCE_MEDIA_SOURCE_NAME`; `basePath`/`baseUrl` применяются всегда |
| TV | upsert по имени; `source` файловых полей разрешается по имени источника |
| ClientConfig | upsert по ключу; значение меняется только если новое/пустое/`--force` |
| resources | upsert по alias+parent; контент robots не перезаписывается без `--force` |
| content types | upsert по name (fallback по mime_type) |
| bootstrap | `--dry-run`, `--force` |

### 6.4. Ошибки и логи

- Каждый шаг пишет `[step] ...`.
- При ошибке — понятное сообщение и `exit 1`.
- `setup/index.php` может вернуть 0 при ошибке — проверяем наличие `core/config/${MODX_CONFIG_KEY}.inc.php`.
- Логи MySQL/MODX — в `core/cache/logs/error.log`.
- `tools/verify.sh` — отдельная проверка после установки.

---

## 7. Базовые настройки

Набор согласован 2026-12-10 (взят из рабочей копии `ahof.ru` и адаптирован для стартера). Значения применяются в `tools/bootstrap/settings.php`; Приложение B — только ссылка на этот раздел.

### 7.1. URL и ЧПУ

| Ключ | Значение | Зачем |
|------|----------|-------|
| `friendly_urls` | `1` | ЧПУ |
| `use_alias_path` | `1` | Вложенные URL |
| `friendly_urls_strict` | `1` | Канонические URL и 301 при отклонении |
| `request_method_strict` | `1` | Строгий выбор ресурса по URL |
| `link_tag_scheme` | `full` | Абсолютные ссылки в `makeUrl` / pdoTools |
| `automatic_alias` | `1` | Авто-alias из заголовка |
| `friendly_alias_realtime` | `1` | Alias генерируется сразу при вводе заголовка |
| `friendly_alias_restrict_chars` | `alphanumeric` | Только буквы и цифры в alias |
| `global_duplicate_uri_check` | `1` | Запрет дублей URI между документами |
| `friendly_alias_translit` | `russian` | Транслитерация (пакет Translit) |
| `friendly_alias_translit_class` | `modx.translit.modTransliterate` | Класс транслитерации (пакет Translit) |
| `friendly_alias_translit_class_path` | `{core_path}components/translit/model/` | Путь к классу (пакет Translit) |
| `friendly_alias_lowercase_only` | `1` | Нижний регистр |
| `container_suffix` | `/` | Папки с завершающим слешем |
| `use_weblink_target` | `1` | Weblink target blank |
| `Content type HTML → file_extensions` | `` (пусто) | Убрать `.html` из URL |

Публичные URL сайта заканчиваются `/`; `.html` и `.php` в них не используются. `container_suffix="/"` применяется MODX только к ресурсам-контейнерам, поэтому HTML-страницы, у которых URL должен заканчиваться слешем, создаются с `isfolder=1` (включая дочерние страницы). `container_suffix="/"` и `friendly_urls_strict=1` дают 301 с `/alias` и `/alias.html` на `/alias/`, а `?id=` — на канонический URL (плагин `site_redirect_canonical`, `OnWebPageInit`). Исключения: `robots.txt`, `sitemap.xml`, manager/connectors и файлы в `assets/` (у них `isfolder=0` и расширение из content type). Если MODX не делает 301 сам, правило добавляется в корневой `.htaccess`/vhost и проверяется `verify.sh`.

Три настройки `friendly_alias_translit*` задаёт пакет **Translit**; он обязателен в базовом наборе (§15.1). Без него алиасы не транслитерируются.

### 7.2. Сайт, локаль, manager

| Ключ | Значение | Зачем |
|------|----------|-------|
| `site_name` | из `SITE_NAME` | Техническое имя сайта |
| `site_start` | `1` | Главная — ресурс id=1, шаблон `Home` |
| `default_template` | ID шаблона `Base` | Новые ресурсы сразу на Base |
| `default_media_source` | `1` | Filesystem по умолчанию |
| `cultureKey` | `ru` | Язык сайта |
| `manager_language` | `ru` | Язык manager |
| `locale` | `ru_RU.utf8` | Системная локаль (должна быть в ОС) |
| `date_timezone` | `Europe/Moscow` | Даты публикаций |
| `modx_charset` | `utf-8` | Кодировка |
| `manager_date_format` | `d-m-Y` | Формат дат в manager |
| `manager_week_start` | `1` | Неделя с понедельника |
| `allow_multiple_emails` | `0` | Email уникален для пользователя |
| `which_editor` | `TinyMCE` | Визуальный редактор |
| `which_element_editor` | `Ace` | Редактор элементов |
| `auto_check_pkg_updates` | `0` | Не дёргать репозиторий extras |
| `send_powered_by_header` | `0` | Не светить CMS |

Ресурс id=1 (`site_start`) использует шаблон `Home`; `default_template` — `Base`.

### 7.3. Загрузка файлов

| Ключ | Значение | Зачем |
|------|----------|-------|
| `upload_maxsize` | `6291456` (6 МБ) | Ограничение размера загрузки |
| `upload_files` | значение MODX по умолчанию (не переопределяем; без `php`, `tpl`) | Разрешённые расширения |
| `upload_translit` | `1` | Транслитерировать имена файлов |

`upload_files` не переопределяем — остаётся штатный список MODX, в котором нет `php` и `tpl`: это исключает загрузку исполняемых файлов через manager. `upload_translit=1` транслитерирует имена, чтобы URL не зависели от кириллицы.

### 7.4. Manager, публикация, уведомления

| Ключ | Значение | Зачем |
|------|----------|-------|
| `hidemenu_default` | `1` | Новые ресурсы скрыты из меню по умолчанию |
| `publish_default` | `1` | Новые ресурсы сразу опубликованы |
| `resource_tree_node_tooltip` | `alias` | В дереве ресурсов показывать alias |
| `tvs_below_content` | `1` | TV под контентом в форме ресурса |
| `welcome_screen` | `0` | Не показывать welcome-панель |
| `feed_modx_news_enabled` | `0` | Отключить новостной фид MODX |
| `feed_modx_security_enabled` | `0` | Отключить security-фид MODX |
| `log_deprecated` | `0` | Не логировать deprecated-вызовы |

### 7.5. Fenom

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

### 7.6. Источники файлов (media sources)

Единый resolver: `.env` — только вход для bootstrap; во время работы все компоненты читают системные настройки `resource_media_*`. Так путь, удаление файлов, защита и проверки не расходятся.

| Переменная `.env` | Системная настройка | По умолчанию |
|-------------------|---------------------|--------------|
| `RESOURCE_MEDIA_SOURCE_NAME` | `resource_media_source_name` | `ResourceMediaPath` |
| `RESOURCE_MEDIA_ROOT` | `resource_media_root` | `assets/resourcefiles/` |
| `RESOURCE_MEDIA_PATH` | `resource_media_path` | `assets/resourcefiles/{id}/` |
| `RESOURCE_MEDIA_FALLBACK` | `resource_media_fallback` | `assets/resourcefiles/_no-docid/` |

| Параметр источника | Значение |
|--------------------|----------|
| `name` | `resource_media_source_name` |
| `class_key` | `MODX\Revolution\Sources\modFileMediaSource` |
| `basePath` | ``[[!site_resource_media_path? &createFolder=`1`]]`` |
| `baseUrl` | то же |
| `description` | Загрузки TV в папку ресурса |

Правила:

- `tools/bootstrap/media-sources.php` читает `.env`, валидирует пути и upsert-ит четыре системные настройки `resource_media_*`, затем создаёт источник. Все остальные компоненты читают только настройки, а не `.env` и не хардкод.
- Валидация: `RESOURCE_MEDIA_ROOT` — внутри `assets/`; `RESOURCE_MEDIA_PATH` и `RESOURCE_MEDIA_FALLBACK` — внутри `RESOURCE_MEDIA_ROOT`; иначе bootstrap падает. Bootstrap создаёт корень и проверяет `.htaccess`; если его нет — создаёт стандартный запрет `php/phtml/phar` или падает с понятной ошибкой.
- `site_resource_media_path` (static snippet) читает `resource_media_path`/`resource_media_fallback`, определяет `docid` (текущий ресурс, `$_REQUEST['id']`, referer `a=resource/update&id=...`, плейсхолдер) и:
  - при найденном `docid` получает путь через `migxResourceMediaPath` с явным `docid`, проверяет, что результат совпадает с ожидаемым `resource_media_path` для этого `docid`, создаёт папку при `createFolder=1` и возвращает путь; если MIGX вернул пусто или свой fallback — возвращает `resource_media_fallback` и папку не создаёт;
  - при отсутствии `docid` возвращает `resource_media_fallback` и **не создаёт** эту папку — загрузка падает, файл не уходит в общий fallback. `assets/migxfallback/` не используется.
- Папка ресурса — `RESOURCE_MEDIA_PATH` (по умолчанию `assets/resourcefiles/{id}/`). Сниппет поддерживает также `{pagetitle}`, `{alias}`, `{parent}`, `{context_key}`, `{templatename}`, `{breadcrumb}`, но для удаления/дублирования путь должен содержать `{id}`: иначе переименование ресурса оставит старую папку.
- У нового ресурса до первого сохранения `docid` ещё нет: загрузка блокируется, а не уходит в fallback. После сохранения папка создаётся, и файлы грузятся в неё.
- У каждого TV с источником `ResourceMediaPath` в `description` обязательно предупреждение: «Перед загрузкой файлов сохраните ресурс хотя бы один раз — папка ресурса создаётся при сохранении». `tvs.php` выставляет его по умолчанию для файловых, изображенческих и MIGX-TV; ТЗ на интеграцию может дополнить описание, но не удалять предупреждение.
- Значение TV/MIGX хранится относительно источника — обычно только имя файла. В шаблоне URL собирается как `RESOURCE_MEDIA_PATH` с подставленным `docid` и `/{$file}` (для текущего ресурса — `{$_modx->resource.id}`).
- Формат значения обычных `image` TV (имя файла или путь относительно source) проверяется на MODX 3.2.4 и фиксируется в `docs/media-sources.md`; для MIGX подтверждено имя файла.
- Источник назначается TV типа `image`, `file` и MIGX-TV, которые хранят загрузки: `source` = ID источника. Глобальный `default_media_source` остаётся `1` (Filesystem).
- Требуется пакет **MIGX** (`migxResourceMediaPath`). Версия фиксируется в `packages/` и `docs/packages.md`; на MODX 3.2.4 проверяется работа сниппета (legacy `getObject('modResource')`). Если сниппет недоступен или несовместим, bootstrap падает с понятной ошибкой.
- `RESOURCE_MEDIA_ROOT` коммитится в Git (`.gitkeep`, `.htaccess`), загруженные файлы — контент сайта. При большом объёме папку можно исключить отдельным решением и синхронизировать uploads.
- `resource_media_fallback` — зарезервированный несуществующий путь; bootstrap и плагины не создают его, `verify` проверяет отсутствие.
- `.htaccess` в `RESOURCE_MEDIA_ROOT` запрещает исполнение `php/phtml/phar` — дополнительная защита, даже если `upload_files` не разрешает `php`.
- Жизненный цикл файлов: плагин `resource_media_cleanup` читает `resource_media_path`/`resource_media_root` и на `OnResourceDelete` удаляет папку ресурса; на `OnResourceDuplicate` файлы не копируются, а файловые TV дубликата очищаются. Плагин проверяет, что путь находится внутри `resource_media_root`, и не следует symlink.
- Плагин `resource_media_cleanup` также слушает `OnFileManagerBeforeUpload`: если источник — `ResourceMediaPath` и `directory` равен fallback или `docid` не определён, загрузка отклоняется с понятной ошибкой. Блокировка не зависит от существования папки fallback — даже если её создадут, upload не пройдёт. Дополнительно `OnFileManagerUpload` удаляет файлы, если они всё же были записаны в fallback.
- Связи `media_sources_contexts` не требуются: источник глобальный. В мультиконтекстном проекте проверить доступность источника в нужных контекстах.

Пример bootstrap:

```php
// tools/bootstrap/media-sources.php (фрагмент)
$values = [
    'resource_media_source_name' => getenv('RESOURCE_MEDIA_SOURCE_NAME') ?: 'ResourceMediaPath',
    'resource_media_root' => getenv('RESOURCE_MEDIA_ROOT') ?: 'assets/resourcefiles/',
    'resource_media_path' => getenv('RESOURCE_MEDIA_PATH') ?: 'assets/resourcefiles/{id}/',
    'resource_media_fallback' => getenv('RESOURCE_MEDIA_FALLBACK') ?: 'assets/resourcefiles/_no-docid/',
];
// validate: root under assets/, path/fallback inside root, path contains {id}
foreach ($values as $key => $value) {
    $setting = $modx->getObject(\MODX\Revolution\modSystemSetting::class, $key)
        ?: $modx->newObject(\MODX\Revolution\modSystemSetting::class);
    $setting->fromArray(['key' => $key, 'value' => $value, 'namespace' => 'core', 'area' => 'system']);
    $setting->save();
}

$pathTpl = '[[!site_resource_media_path? &createFolder=`1`]]';
$source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, ['name' => $values['resource_media_source_name']])
    ?: $modx->newObject(\MODX\Revolution\Sources\modFileMediaSource::class);
$source->fromArray([
    'name' => $values['resource_media_source_name'],
    'description' => 'Загрузки TV в папку ресурса',
    'class_key' => \MODX\Revolution\Sources\modFileMediaSource::class,
    'is_stream' => 1,
]);
$source->set('properties', [
    'basePath' => ['name' => 'basePath', 'desc' => 'prop_file.basePath_desc', 'type' => 'textfield', 'options' => [], 'value' => $pathTpl, 'lexicon' => 'core:source'],
    'baseUrl' => ['name' => 'baseUrl', 'desc' => 'prop_file.baseUrl_desc', 'type' => 'textfield', 'options' => [], 'value' => $pathTpl, 'lexicon' => 'core:source'],
]);
$source->save();
```

### 7.7. Что не трогаем

- `site_url`, `http_host`, `base_url` — их выставляет установщик под `HTTP_HOST` (и патч `X-Forwarded-Proto`).
- `manager_url`, `connectors_url`, `manager_path`, `connectors_path` — определяются именами каталогов `MODX_MANAGER_DIR` / `MODX_CONNECTORS_DIR`; вручную не править.
- `core/config/${MODX_CONFIG_KEY}.inc.php` — генерируется установщиком, в Git не хранится (содержит доступы к БД).
- Само ядро (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`) — наоборот, в Git хранится; править его файлы руками нельзя, обновление ядра в задачи стартера не входит (§5.4). Установщик `setup/` в Git не хранится и удаляется после install.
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

Базовые группы зафиксированы: «Контакты» (включая соцсети), «SEO», «Шаблон». Точный список ключей (особенно группы «Шаблон» и соцсетей) утверждается в ТЗ на интеграцию после анализа макета. Группа «Формы» (`form_email_to`, `form_subject`, …) и любые другие заранее не создаются — добавляются после анализа макета, если в нём есть формы или соответствующие данные. Ключи и группы легко добавить в `tools/bootstrap/clientconfig.php`.

### 9.3. Правила bootstrap

- `xtype` — `textfield`, не `text`.
- Всегда обновлять `group` (перенос между вкладками).
- Заполнять `value` и `default`.
- Значение менять только если новое/пустое/`--force`; иначе не затирать правки клиента.
- `checkbox` хранит `1`/`0`.
- `image`/`file` — путь относительно media source (`default_media_source`, обычно Filesystem): `assets/images/logo.svg` даёт `/assets/images/logo.svg` (Filesystem basePath = корень проекта; ClientConfig префиксует URL сам).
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
<img src="{$_modx->config.brand_logo}" alt="{$_modx->config.brand_name}">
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
    &scheme=`full`
    &forceXML=`0`
]]
```

`&hideUnsearchable=`1`` — исключает ресурсы с `searchable=0`: pdoFetch добавляет условие `searchable=1`. `robots`, `sitemap` и `privacy` создаются с `searchable=0`, поэтому в карту не попадают; хардкодить их ID в `&resources` не нужно — ID зависят от установки. Параметр `&searchable` не использовать: pdoSitemap преобразует его в `showUnsearchable`, который pdoFetch не обрабатывает.

**Важно:** у pdoSitemap свойство `forceXML` по умолчанию `true`. Без явного `&forceXML=`0`` сниппет ставит `Content-Type: text/xml` и делает `exit`, из-за чего MODX не успевает отдать `application/xml`. Поэтому `&forceXML=`0`` обязателен.

Если `pdoSitemap` не установлен/не найден — bootstrap должен упасть с понятной ошибкой, а не создавать пустой sitemap.

Решено (2026-12-09): используем штатный `pdoSitemap`; свой шаблон или сниппет для sitemap не делаем.

### 10.4. Ресурс `privacy`

| Поле | Значение |
|------|----------|
| `pagetitle` | `Политика конфиденциальности` |
| `alias` | `privacy` |
| `content_type` | HTML (`text/html`) |
| `template` | `0` |
| `parent` | `0` |
| `isfolder` | `1` (контейнер, чтобы URL был `/privacy/`) |
| `published` | `1` |
| `hidemenu` | `1` |
| `searchable` | `0` |
| `cacheable` | `0` |
| `richtext` | `0` |
| `content` | Текст политики (заглушка в bootstrap) + ссылка из форм |

Ресурс создаётся `tools/bootstrap/resources.php`. В формах чекбокс согласия ссылается на `/privacy/`. `searchable=0` исключает ресурс из `pdoSitemap`.

### 10.5. Проверка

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

curl -sI https://<host>/privacy/ | grep -i content-type
# text/html
```

В sitemap не должно быть `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/robots.txt`, `/sitemap.xml`, `/privacy/`, а также ресурсов с `searchable=0` (проверить на тестовом скрытом ресурсе).

### 10.6. Решения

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
│   └── site/         # site_asset, site_canonical, site_robots_meta, site_resource_media_path, site_year
├── plugins/
│   └── resource_media_cleanup.plugin.php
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
| `plugins/` | `Плагины` |

Отдельных категорий «Главная»/«Контакты» нет: секции страниц лежат в `chunks/blocks/` с префиксом `home_*`, `contacts_*` и т. п. У каждого сайт-элемента в `manifest.json` обязателен `category`.

### 11.3. Именование

- Файлы: `name.chunk.tpl`, `name.snippet.php`, `name.template.tpl`, `name.plugin.php`.
- Lowercase, snake_case.
- Префиксы по смыслу: `home_*`, `contacts_*`, `menu_*`, `form_*`, `tpl_*`.
- Каноническое имя MODX — поле `name` в `manifest.json` при необходимости.
- TV — только bootstrap, в `tools/bootstrap/tvs.php` (или отдельный site-bootstrap проекта).
- Файловые и изображенческие TV с источником `ResourceMediaPath` получают `description` с предупреждением о сохранении ресурса до загрузки файлов.

### 11.4. Sync

Путь остаётся стандартным (`assets/static/elements/`), поэтому `tools/sync-static.sh` работает как раньше. Sync импортирует templates, chunks, snippets и plugins; для плагинов события берутся из `manifest.json` (`events`). Если текущий `modx-sync-static-elements.php` не умеет plugins, его нужно расширить до реализации плагина.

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
- canonical и `og:url`;
- OG-теги (`og:type`, `og:locale`, `og:site_name`, title/description/image);
- Twitter `summary_large_image`;
- meta robots (глобальный + страничный);
- favicon/theme-color и meta подтверждения Яндекс/Google из ClientConfig;
- CSS через `site_asset`.

### 12.3. `header`

- логотип/бренд из ClientConfig;
- телефон/CTA из ClientConfig;
- меню — по решению ТЗ на интеграцию: `pdoMenu` от `menu_parent` для многостраничного дерева; для лендинга допустимы якорные ссылки/другой вариант;
- мобильное меню (если нужно).

### 12.4. `footer`

- контакты/соцсети/адрес из ClientConfig (соцсети выводятся только при заполненном значении);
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
| `site_resource_media_path` | Читает `resource_media_path`/`resource_media_fallback`; путь к папке ресурса, блокирует загрузку без `docid` |
| `site_year` | Текущий год для подвала |

Файлы из папки ресурса (`ResourceMediaPath`) в шаблонах собираются по `RESOURCE_MEDIA_PATH` с подставленным `docid` и `{$file}` (для текущего ресурса — `{$_modx->resource.id}`); для MIGX — `{$row.file}`. Если файл необязательный, проверять пустое значение.

Это примеры для ИИ; расширять по мере необходимости.

### 12.7. Плагины

| Плагин | События | Назначение |
|--------|---------|-----------|
| `resource_media_cleanup` | `OnResourceDelete`, `OnResourceDuplicate`, `OnFileManagerBeforeUpload`, `OnFileManagerUpload` | Читает `resource_media_path`/`resource_media_root`; удаляет папку ресурса при удалении; при дублировании файлы не копирует и очищает файловые TV дубликата; отклоняет загрузку в fallback и удаляет уже записанные туда файлы. Работает только внутри `resource_media_root`, не следует symlink. Импортируется sync по `manifest.json`. |
| `site_redirect_canonical` | `OnWebPageInit` | 301 с `/?id=N` на канонический friendly URL (`makeUrl`, scheme `full`); работает только в контексте `web`. Импортируется sync по `manifest.json`. |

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
   - файловые и изображенческие поля — TV с источником `ResourceMediaPath` (папка ресурса; в `description` — предупреждение о сохранении ресурса до загрузки; удаление файлов при удалении ресурса, без копирования при дублировании);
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
- Плагины сайта и события — в `manifest.json`; sync импортирует их вместе с templates/chunks/snippets.

### 13.4. `.cursor/rules/`

| Файл | Содержание |
|------|-----------|
| `modx-starter.mdc` | Общие правила, стек, источник правды; `alwaysApply: true`, ссылка на `docs/agents.md` |
| `static-elements.mdc` | Структура `assets/static/elements/`, категории, sync |
| `fenom.mdc` | Синтаксис, примеры, ловушки, FormIt-исключение |
| `clientconfig.mdc` | Группы/ключи, `{$_modx->config.*}`, запрет хардкода |
| `media-sources.mdc` | Источник `ResourceMediaPath`, папка ресурса, привязка TV, предупреждение в `description`, lifecycle файлов, вывод |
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
7. docs/media-sources.md
8. docs/seo.md
9. .cursor/rules/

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

- `docs/README.md` — индекс документации и явный порядок чтения: quickstart → agents → architecture → settings + media-sources → fenom/clientconfig/seo → deploy/troubleshooting → packages/static-elements/ai.
- `docs/quickstart.md` — пошаговое руководство: как пользоваться стартером (только действия, команды и ссылки).
- `docs/agents.md` — полные правила для ИИ.
- `docs/architecture.md` — как устроен стартер, поток fetch → install → bootstrap.
- `docs/settings.md` — таблица системных настроек и почему они такие.
- `docs/media-sources.md` — источник `ResourceMediaPath`: папка ресурса, привязка TV, предупреждение в `description`, блокировка fallback, lifecycle файлов, безопасность (см. §13.8).
- `docs/fenom.md` — синтаксис, примеры, ловушки, FormIt.
- `docs/clientconfig.md` — группы/ключи, как добавить, кэш.
- `docs/seo.md` — title/description/OG/canonical/robots/sitemap, SEO Suite.
- `docs/deploy.md` — прод: файлы из Git, ручной `core/config/<key>.inc.php` (БД), CI, БД.
- `docs/troubleshooting.md` — типовые ошибки.
- `docs/packages.md` — матрица extras (бывший `PACKAGES.md`).
- `docs/static-elements.md` — структура static elements (бывший `STATIC_ELEMENTS.md`).
- `docs/ai/layout-integration.md` — промпт и порядок интеграции вёрстки (бывший `PROMPT_LAYOUT.md`).
- `docs/ai/integration-tz-template.md` — шаблон ТЗ на интеграцию (Приложение G).
- `docs/tz-integration.md` — заполненное и утверждённое ТЗ конкретного проекта; создаётся после клона стартера, в самом стартере отсутствует.
- `docs/decisions/tz.md` — это ТЗ в итоговом стартере.

Порядок чтения в `docs/README.md` обязателен и обновляется при добавлении нового документа; он же служит навигацией для нового разработчика или агента.

### 13.7. `docs/quickstart.md`

Отдельное практическое руководство «как пользоваться стартером» — не теория и не дубль других документов. Цель: новый разработчик или агент проходит путь от клона до рабочего сайта и manager, не читая остальные документы.

Обязательные разделы (только действие, команды и ссылки):

1. Требования: `bash`, `git`, `docker`, `dl`; при необходимости `curl`/`unzip`.
2. Клонирование и `.env`: `cp .env.example .env`, ключевые переменные (`SITE_NAME`, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX`, `MODX_CONFIG_KEY`, `ADMIN_USER`, `ADMIN_PASSWORD`, `RESOURCE_MEDIA_*`).
3. Запуск: `./start-local.sh`; что произойдёт (fetch → install → extras → static → bootstrap).
4. Адреса и вход: сайт, manager, локальный логин `admin` / пароль `admin123`, где сменить (manager → Пользователи; только local; на проде доступы меняются).
5. Куда класть вёрстку: `verstka/`; ссылка на `docs/ai/layout-integration.md` и правило утверждения ТЗ.
6. Где править шаблоны/чанки: `assets/static/elements/`; `./tools/sync-static.sh import|export`.
7. Клиентские данные: ClientConfig; файлы ресурсов: источник `ResourceMediaPath`, предупреждение о сохранении ресурса, блокировка загрузки без `docid`, удаление файлов при удалении ресурса и отсутствие копирования при дублировании.
8. Проверка: `./tools/verify.sh` (вызывает `verify.php`), ручные проверки.
9. Перенос БД и деплой: `tools/db-dump.sh` / `db-restore.sh`, кратко — что уходит в Git, что вручную.
10. Типовые ошибки: ссылка на `docs/troubleshooting.md`, без пересказа.

Правила:

- только пошаговые действия и команды; без архитектурных объяснений, истории решений и дублирования `docs/agents.md`;
- каждый шаг заканчивается проверяемым результатом;
- ссылки на подробные документы вместо копирования их содержимого;
- документ обновляется вместе с изменением пайплайна/команд;
- проверка при приёмке: по нему можно поднять проект с нуля, не открывая другие файлы.

### 13.8. `docs/media-sources.md`

Документ описывает работу с файлами ресурса — без пересказа общего пайплайна:

- переменные `.env`: `RESOURCE_MEDIA_SOURCE_NAME`, `RESOURCE_MEDIA_ROOT`, `RESOURCE_MEDIA_PATH`, `RESOURCE_MEDIA_FALLBACK`;
- системные настройки `resource_media_*` как runtime-источник правды; `.env` только для bootstrap;
- media source `ResourceMediaPath`: класс, `basePath`/`baseUrl`, `site_resource_media_path`;
- `resource_media_cleanup` читает те же настройки, что и сниппет;
- как определяется `docid` и почему загрузка блокируется до первого сохранения ресурса;
- почему `assets/migxfallback/` не используется и что такое `_no-docid`;
- привязка TV: типы `image`, `file`, MIGX, `source` по имени, предупреждение в `description`;
- формат значения: имя файла для MIGX; проверить и зафиксировать для обычных `image` TV;
- вывод в шаблонах: `RESOURCE_MEDIA_PATH` + `{$file}`;
- lifecycle: удаление папки при удалении ресурса, очистка файловых TV при дублировании, запрет symlink;
- upload-guard: `OnFileManagerBeforeUpload` отклоняет загрузку в fallback/docid-unknown независимо от существования папки; `OnFileManagerUpload` удаляет файлы, попавшие в fallback;
- sync: плагин и события импортируются из `manifest.json`;
- безопасность: `.htaccess` с запретом `php/phtml/phar`, `upload_files` без `php`/`tpl`;
- типовые ошибки: пустой `docid`, нет папки, неверный source у TV, MIGX не установлен.

---

## 14. Git, переносимость, деплой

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

**Не игнорировать** ядро (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы), появившееся после первого запуска, и `assets/**/*.png|jpg|svg|webp` — иначе клон останется без MODX и картинок (известная ловушка старого стартера). Игнорировать только runtime (`core/cache/`, `core/config/*.inc.php`, `/setup/`), `uploads/` и `assets/components/`.

`.env` и `.modx-version` не коммитятся; в клоне версия читается из `core/docs/version.inc.php`.

`packages/*.transport.zip` и `core/packages/*.transport.zip` — коммитить.

### 14.3. Перенос офис ↔ дом

1. На текущей машине: `./tools/db-dump.sh` → `dumps/modx-YYYYMMDD-HHMMSS.sql`.
2. Забрать дамп (флешка/облако).
3. На другой машине: `./start-local.sh` (ядро уже в Git, `first-run.sh` установит его в БД и импортирует элементы).
4. `./tools/db-restore.sh dumps/modx-….sql`.
5. Если имя папки/хост отличается — проверить `site_url` / `http_host` в System Settings. Пути в конфигах переносимые (§5.5), править их не нужно; `manager_url` / `connectors_url` считаются от имён каталогов.
6. `MODX_VERSION`, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX` в `.env` должны совпадать на обеих машинах.

### 14.4. Production

Деплой:

1. **Основные файлы — из Git:** `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы, `assets/` (включая `assets/static/elements/` и `RESOURCE_MEDIA_ROOT`), `tools/`, `packages/`, документация. Отдельная установка ядра на сервере не нужна.
2. **`core/config/${MODX_CONFIG_KEY}.inc.php` переносится вручную** (в Git не хранится — содержит доступы). В нём настраивается подключение к БД:
   - `$database_type`, `$database_server`, `$database_connection_charset`;
   - `$dbase`, `$database_user`, `$database_password`, `$database_dsn`;
   - `$table_prefix` — должен совпадать с фактическим префиксом таблиц на сервере;
   - `$site_id`, `$site_sessionname`, `$uuid` — из перенесённого конфига/дампа либо сгенерированные при чистой установке.
3. **Пути в конфиге менять не нужно** — они переносимые (§5.5). `MODX_CONFIG_KEY` в корневом/manager/connectors `config.core.php` должен совпадать с именем файла конфига.
4. **`site_url` и `http_host` — это настройки в БД (System Settings), а не в конфиге.** Если БД развёрнута из локального дампа, выставить прод-домен и протокол.
5. **`.env` на проде — только для инструментов** (`tools/*`), не для рантайма MODX; секреты не коммитить.
6. **После деплоя:** очистить кэш, `tools/modx-sync-static-elements.php --no-delete --clear-cache`, bootstrap с `--force` только осознанно. CI `POST_DEPLOY_SCRIPT` проверить: путь static elements не изменился.
7. **Обновление ядра MODX не предусмотрено** стартером: версия фиксируется при первом запуске и приходит в Git вместе с проектом. Если проект всё же переводят на другую версию, это делается вручную вне инструментов стартера (§5.4).

Компромисс: репозиторий тяжелее (ядро ~15–25 МБ + packages), зато клон, локальный стенд и прод используют одну и ту же раскладку без отдельной установки ядра. Обновление ядра в стартере не предусмотрено: версия фиксируется один раз при первом запуске, а runtime и секреты исключены из Git.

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

MIGX должен содержать сниппет `migxResourceMediaPath` (namespace `migx`). Фактическая версия пакета фиксируется в `docs/packages.md`, совместимость с MODX 3.2.4 проверяется на этапе 3.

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
- `RESOURCE_MEDIA_ROOT` защищён `.htaccess` от исполнения `php/phtml/phar` — дополнительная защита; `upload_files` не разрешает `php` и `tpl`.
- `setup/` удаляется после установки.
- `core/config/${MODX_CONFIG_KEY}.inc.php`, `.env`, дампы — не в Git; ядро (`core/`, manager/connectors) появляется после первого запуска и коммитится, а установщик `setup/` — нет (решения 2026-12-09).
- `manager/` и `connectors/` переименованы в `${MODX_MANAGER_DIR}` / `${MODX_CONNECTORS_DIR}`; старые `/manager/` и `/connectors/` не существуют.
- Локальный админ `admin` / `admin123` — только local (см. `docs/quickstart.md`); в проде сменить пароль, включить 2FA/ограничение доступа.
- ClientConfig — не для секретов.
- `robots.txt` закрывает `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/assets/components/`, `/setup/`.
- Скачивание MODX — только HTTPS, проверка zip.
- `packages/` — только доверенные официальные transport.zip.
- Не выполнять код из `verstka/` или скачанных архивов.
- Переименование служебных каталогов — дополнительный барьер (security through obscurity), но не замена сильному паролю, 2FA и ограничению доступа.

---

## 17. Проверка и критерии приёмки

### 17.1. Автоматические проверки

Точка входа — `tools/verify.sh`. Он проверяет окружение, файлы, Git и HTTP, затем вызывает MODX-проверки:

```bash
./tools/verify.sh
# внутри:
dl exec "php tools/verify.php"
```

`tools/verify.php` работает в режиме MODX API/CLI, только читает данные и возвращает ненулевой код при ошибке. `verify.sh` агрегирует результат и падает, если хотя бы одна проверка не прошла.

**`tools/verify.sh` — окружение, файлы, Git, HTTP:**

- MODX установлен, версия совпадает с `MODX_VERSION_RESOLVED`/`.modx-version`; если их нет — с `core/docs/version.inc.php`;
- конфиги переносимые: в `config.core.php`, `${MODX_MANAGER_DIR}/config.core.php`, `${MODX_CONNECTORS_DIR}/config.core.php` и `core/config/${MODX_CONFIG_KEY}.inc.php` нет абсолютных путей; `MODX_CORE_PATH` задан через `__DIR__`/`dirname`; `MODX_CONFIG_KEY` совпадает во всех файлах;
- `${MODX_MANAGER_DIR}/` открывается, `${MODX_CONNECTORS_DIR}/` отвечает, старые `/manager/` и `/connectors/` дают 404;
- публичные URL: `/` — 200; `/alias/` — 200; `/alias` — 301 на `/alias/`; `/alias.html` и `/alias.php` — 301 на `/alias/` или 404; `?id=` — 301 на канонический URL; циклов редиректов нет;
- `robots.txt` отдаёт 200 `text/plain`; в нём закрыты `/${MODX_MANAGER_DIR}/` и `/${MODX_CONNECTORS_DIR}/`;
- `sitemap.xml` отдаёт 200, `Content-Type: application/xml` и валидный XML; в sitemap нет `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/robots.txt`, `/sitemap.xml` и ресурсов с `searchable=0`;
- `core/.htaccess`, `assets/static/.htaccess` и `RESOURCE_MEDIA_ROOT/.htaccess` (значение из `.env`/настройки) существуют и содержат нужные deny-правила; `RESOURCE_MEDIA_ROOT` существует и доступен на запись; HTTP-проверка запрета — в §17.2;
- в Git есть ядро (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`), но нет установщика `setup/`, `core/config/*.inc.php`, `core/cache/`, `.env` и дампов.

**`tools/verify.php` — MODX API/БД:**

- Fenom-настройки включены;
- `friendly_urls`, `use_alias_path`, `friendly_urls_strict`, `request_method_strict`, `link_tag_scheme`;
- системные настройки §7.1–§7.5: `upload_maxsize`, `upload_files` (значение MODX по умолчанию, без `php`/`tpl`), `upload_translit`, `locale`, `manager_date_format`, `manager_week_start`, `which_editor`, `which_element_editor`, `default_media_source` и остальные значения;
- системные настройки `resource_media_source_name`, `resource_media_root`, `resource_media_path`, `resource_media_fallback` заданы; `resource_media_root` внутри `assets/`, path/fallback внутри root, `resource_media_path` содержит `{id}`;
- HTML content type без `.html`, XML — `application/xml`, Text — `text/plain`;
- ресурсы `robots`, `sitemap` и `privacy` существуют; `robots`/`sitemap` опубликованы и имеют правильный content type; `privacy` опубликован, имеет HTML content type и `searchable=0`;
- шаблоны `Base` и `Home` существуют; `Base` назначен default; ресурс `site_start=1` использует шаблон `Home`;
- пользователь `ADMIN_USER` существует, активен и имеет `sudo=1`;
- ClientConfig группы «Контакты», «SEO», «Шаблон» и их ключи существуют; группа «Формы» проверяется только если она есть в ТЗ на интеграцию;
- источник `ResourceMediaPath` существует, класс `modFileMediaSource`, `basePath`/`baseUrl` содержат `site_resource_media_path`; `resource_media_path`/`resource_media_fallback` совпадают с `.env`;
- сниппеты `site_resource_media_path` и `migxResourceMediaPath` установлены (MIGX), файловые и изображенческие TV имеют `source` = ID источника;
- у TV с источником `ResourceMediaPath` в `description` есть предупреждение о сохранении ресурса до загрузки файлов;
- плагин `resource_media_cleanup` существует, включён, подписан на `OnResourceDelete`, `OnResourceDuplicate`, `OnFileManagerBeforeUpload` и `OnFileManagerUpload`, читает `resource_media_path`/`resource_media_root`;
- плагин `site_redirect_canonical` существует, включён и подписан на `OnWebPageInit`; `?id=` отдаёт 301 на канонический URL;
- `resource_media_fallback` не существует, `assets/migxfallback/` отсутствует;
- static elements импортированы (выборочно).

### 17.2. Ручные проверки

- `https://<host>/` открывается, тема/шаблон применяется.
- `https://<host>/${MODX_MANAGER_DIR}/` открывается, локальный логин `admin` / `admin123` из `docs/quickstart.md` работает; `https://<host>/manager/` — 404. На проде доступы меняются.
- В manager → Elements: шаблоны/чанки в категориях, нет плоской свалки.
- В manager → ClientConfig: группы «Контакты» (телефоны, почта, соцсети), «SEO», «Шаблон»; группа «Формы» появляется только если она предусмотрена ТЗ на интеграцию.
- В manager открыть ресурс: у файлового/изображенческого TV и MIGX видно предупреждение о сохранении ресурса до загрузки файлов.
- В manager открыть ресурс и загрузить файл в файловое/изображенческое TV или MIGX: файл появился по `RESOURCE_MEDIA_PATH`, папка создалась, значение TV — имя файла; на сайте URL собирается корректно.
- Изменить `RESOURCE_MEDIA_ROOT`/`RESOURCE_MEDIA_PATH` в `.env`, перезапустить bootstrap: настройки `resource_media_*`, источник, `.htaccess` и плагин используют новый путь; вернуть значения обратно.
- Проверить формат значения обычного `image` TV: имя файла или путь относительно source; результат зафиксировать в `docs/media-sources.md`.
- Проверить на MODX 3.2.4, что `migxResourceMediaPath` возвращает путь и папка создаётся; при ошибке — обновить MIGX или обёртку.
- Новый ресурс без сохранения: загрузка в файловое TV блокируется, в `resource_media_fallback` и `assets/migxfallback/` ничего не появляется.
- Создать `resource_media_fallback` вручную и попробовать загрузку на новом ресурсе: плагин отклоняет загрузку через `OnFileManagerBeforeUpload`, файл не появляется; тестовую папку удалить.
- Удалить тестовый ресурс: папка по `RESOURCE_MEDIA_PATH` удалена плагином. Дублировать ресурс: файлы не копируются, файловые TV дубликата очищены.
- После `./tools/sync-static.sh import` плагин `resource_media_cleanup` и его события на месте.
- `https://<host>/privacy/` открывается, отдаёт политику, отсутствует в `sitemap.xml`.
- HTTP-запреты: `/core/`, `/assets/static/` и тестовый `RESOURCE_MEDIA_ROOT/check.php` не отдают содержимое и не исполняют PHP (403/404); тестовый файл после проверки удалить.
- Изменение телефона в ClientConfig меняет его на сайте после сброса кэша.
- `robots.txt` и `sitemap.xml` открываются в браузере.
- `./tools/sync-static.sh export` / `import` работают.
- Повторный `./start-local.sh` не создаёт дубликаты и не ломает настройки.
- `./tools/db-dump.sh` создаёт дамп; `db-restore.sh` его восстанавливает.

### 17.3. Критерии приёмки стартера

1. Исходный стартер не содержит MODX; первый `./start-local.sh` скачивает, ставит и коммитит раскладку, после чего сайт и manager работают без ручных шагов.
2. Версия MODX фиксируется в `.env` и в закоммиченном `core/`; клон инициализированного проекта не скачивает ядро; `${MODX_MANAGER_DIR}`/`${MODX_CONNECTORS_DIR}` работают, старые `/manager/`/`/connectors/` — 404.
3. Fenom работает в шаблонах и чанках.
4. ClientConfig создаётся и выводится в шаблоне.
5. `robots.txt` и `sitemap.xml` работают как ресурсы.
6. Новая структура `assets/static/elements/` работает с sync.
7. Документация для ИИ полная и непротиворечивая.
8. `docs/packages.md` актуален.
9. После первого запуска в Git есть ядро (`core/`, manager/connectors, корневые файлы), но нет установщика `setup/`, `core/config/*.inc.php`, `core/cache/`, `.env` и дампов.
10. Повторные запуски идемпотентны.
11. Источник `ResourceMediaPath` работает: загрузка из TV создаёт папку по `RESOURCE_MEDIA_PATH`, файл доступен на сайте.
12. `docs/quickstart.md` позволяет пройти путь от клона до рабочего сайта и manager, не открывая другие документы.
13. Публичные URL заканчиваются `/`, не содержат `.html`/`.php`; с адресов без слеша и с `.html` стоят 301 на URL со слешем, циклов нет.
14. Локальный админ `admin` / `admin123` создаётся при первом запуске; в quickstart указано, что на проде доступы меняются.
15. Загрузка без `docid` блокируется (fallback не используется); удаление ресурса удаляет его папку внутри `resource_media_root`, дублирование не копирует файлы и очищает файловые TV.
16. `privacy` создан, доступен по `/privacy/`, исключён из sitemap; `latest` при первом запуске фиксируется в `MODX_VERSION_RESOLVED`/`.modx-version`.
17. `docs/README.md` содержит явный порядок чтения, включая `quickstart.md` и `media-sources.md`.
18. Upload-guard отклоняет загрузку в fallback даже при существующей папке; sync импортирует плагин и события; `post-install` падает, если шаблон `Home` не импортирован.

---

## 18. Этапы реализации

| Этап | Что делаем | Результат |
|------|------------|-----------|
| 0 | Утвердить ТЗ, ответить на открытые вопросы | Согласованная спецификация |
| 1 | Скелет репозитория без MODX, `.gitignore`, `.env.example`, README | Каркас репозитория |
| 2 | `fetch-modx.sh` (первый запуск скачивает advanced; `--setup` доставляет установщик; `--force` восстанавливает ядро), `generate-setup-config.php` (абсолютные пути, `http_host`, динамические `inplace`/`unpacked`), `first-run.sh` (`inplace=0`/`unpacked=0` при первой установке), `post-install.php` (переносимые пути), коммит раскладки в проект | MODX скачан, установлен и лежит в Git проекта; конфиги без абсолютных путей; установщик не коммитится; повторный клон поднимается |
| 3 | `settings.php`, `media-sources.php`, `fenom.php`, content types | Базовые настройки, источник файлов и Fenom |
| 4 | `clientconfig.php`, `resources.php` | ClientConfig + robots/sitemap |
| 5 | `assets/static/elements/` (включая `site_resource_media_path` и `resource_media_cleanup`), шаблоны типов страниц и чанки, sync | Рабочие `Base`/`Home`-шаблоны, обёртка media source и плагин очистки файлов |
| 6 | `docs/quickstart.md`, `docs/agents.md`, `docs/packages.md`, `docs/static-elements.md`, `.cursor/rules/`, `docs/ai/layout-integration.md`, `docs/ai/integration-tz-template.md`, тонкие `README.md`/`AGENTS.md` | Практическое руководство, документация для ИИ и шаблон ТЗ на интеграцию |
| 7 | `verify.sh` + `verify.php`, тесты, отладка | Приёмка |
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
| Ядро в Git раздувает репозиторий | Ядро фиксируется при первом запуске, обновление в стартере не предусмотрено; runtime и секреты в `.gitignore`; `verify.sh` проверяет чистоту |
| Секреты или кэш ядра попали в Git | `.gitignore` и `verify.sh`: нет `core/config/*.inc.php`, `core/cache/`, `/setup/`, `.env`, дампов |
| `.gitignore` игнорирует картинки | Не игнорировать `assets/**`, только uploads/components |
| Исходники в `assets/static/` доступны по HTTP | `assets/static/.htaccess` с `Require all denied`, проверка в `verify.sh` |
| `site_resource_media_path` не определяет `docid` (нет referer/request) | загрузка блокируется; fallback `_no-docid` не создаётся; TV `description` предупреждает о сохранении ресурса; проверить вручную |
| Сниппет несовместим с MODX 3.2.4 (legacy `getObject('modResource')`) | проверить на этапе 3; при ошибке обновить MIGX или заменить вызов на namespaced-класс в обёртке |
| Исполняемый PHP в `RESOURCE_MEDIA_ROOT` | `upload_files` не разрешает `php`/`tpl`; `.htaccess` с запретом `php/phtml/phar` — дополнительная защита |
| Путь media source, плагина и verify расходится | единый resolver: `.env` → `resource_media_*` настройки; все компоненты читают только настройки, `verify` сверяет их |
| Путь без `{id}` при переименовании ресурса | lifecycle-плагин не найдёт старую папку; использовать `{id}` в `RESOURCE_MEDIA_PATH` |
| Папку `resource_media_fallback` создали вручную | `OnFileManagerBeforeUpload` отклоняет загрузку независимо от существования папки |
| Sync не импортирует plugins/events | расширить `modx-sync-static-elements.php` или создавать плагин через bootstrap; `verify.php` проверяет события |
| Шаблон `Home` не импортирован | `post-install.php` проверяет наличие `Home` и падает с понятной ошибкой, не оставляя ресурс без шаблона |
| Удаление папки ресурса необратимо | плагин удаляет только путь внутри `resource_media_root`, проверяет `realpath`, не следует symlink; перед удалением ресурса — бэкап |
| Дублирование ресурса ссылается на чужие файлы | плагин очищает файловые TV дубликата; файлы не копируются |
| `latest` принёс несовместимую версию MODX | `MODX_VERSION_FALLBACK`, фиксация `MODX_VERSION_RESOLVED`, проверка совместимости extras до коммита |
| Загруженные файлы не попали на прод | `RESOURCE_MEDIA_ROOT` коммитится вместе с `assets/`; проверка в деплое |
| Локальные `admin`/`admin123` попали в Git | только для local; в quickstart явно указано сменить доступы на проде |
| Трейлинг-слеш и `.html` дают циклы редиректов | `verify.sh` проверяет `/alias`, `/alias/`, `/alias.html`, `?id=` и отсутствие циклов |
| Разные версии MODX на машинах | `MODX_VERSION_RESOLVED` в `.env`, `.modx-version`; fallback — `core/docs/version.inc.php` |
| Абсолютные пути в конфигах ломают перенос между машинами | `post-install.php` переписывает `config.core.php` и `core/config/<key>.inc.php` на `__DIR__`/`dirname`; `verify.sh` проверяет отсутствие абсолютных путей |
| Ручной `core/config/<key>.inc.php` на проде расходится с БД | Чек-лист §14.4: host, db, user, password, DSN, table_prefix; после деплоя проверить подключение и очистить кэш |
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
9. **SEO.** `title`, `description`, canonical, OG, robots, sitemap, язык.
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
| 11 | SEO и поведение | title/description/OG/canonical, JS-хуки, неизменяемые id/классы |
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
8. SEO: meta, OG, canonical.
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
8. SEO: title/description/OG/canonical на каждой странице.
9. `sync-static.sh import` и bootstrap идемпотентны; повторный запуск не создаёт дублей.
10. `tools/verify.sh` проходит; ручные проверки §17.2 — тоже.
11. `verstka/` сохраняется до приёмки и не переписывается под MODX; после статуса `implemented` её можно удалить — история остаётся в Git.

### 20.9. Пример уровня детализации

В проекте `newskiywrap.ru` (вне стартера) лежит `docs/tz-modx-admin.html` — ТЗ на интеграцию, сделанное по этому принципу для одностраничника: 15 блоков, 2 блока рисуются из JS-массивов, форм нет, контакты продублированы 8 раз, есть таблица «поле → место в вёрстке» и схема данных «работы → авто → фото». Это ориентир по глубине: не «список чанков», а разбор макета и решение по каждому полю.

---

## 21. Открытые вопросы и решения

Открытых вопросов не осталось; ниже — зафиксированные решения.

Решено: имена каталогов, префикс таблиц и `MODX_CONFIG_KEY` — см. §3.6.

Решено (2026-12-09): ТЗ на интеграцию хранится в `docs/tz-integration.md` проекта; формат — Markdown; отдельный машиночитаемый JSON-план не нужен, полнота проверяется по таблицам разделов 4–12 и критериям §20.8.

Решено (2026-12-09): стартер поставляется без MODX. При первом запуске проекта ядро скачивается, устанавливается и коммитится в Git проекта (`core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, корневые файлы); установщик `setup/` и runtime/секреты (`core/config/*.inc.php`, `core/cache/`, `.env`, дампы) не хранятся (§2.1, §4.1, §5).

Решено (2026-12-09): структура чанков — `layout/menu/blocks/forms/tpl/common`, без `chunks/pages/`. Шаблоны типов страниц лежат в `templates/` и собираются из чанков; секции страниц — чанки в `chunks/blocks/` с префиксами `home_*`, `contacts_*` (§11–§12).

Решено (2026-12-09): `robots.txt` — статический текст без динамики; `sitemap.xml` — `application/xml`, исключает `searchable=0`, строится штатным `pdoSitemap` без своего шаблона/сниппета (§10.6).

Решено (2026-12-09): базовые группы ClientConfig — «Контакты» (включая соцсети), «SEO», «Шаблон». Группа «Формы» и другие группы не создаются заранее, а добавляются после анализа макета перед интеграцией (§9.2).

Решено (2026-12-09): ресурс `privacy` создаётся bootstrap-скриптом; отдельный ресурс-контейнер `menu` и настройка `menu_parent` в базовый набор не входят. Реализация меню определяется после анализа макета в ТЗ на интеграцию: `pdoMenu` для многостраничного дерева, для лендинга — якорные ссылки или другой вариант.

Решено (2026-12-09): MODX-плейсхолдеры `[[!+fi.*]]` остаются только в чанке формы; все остальные шаблоны и чанки — Fenom (§8.4).

Решено (2026-12-09): extras обновляем до последних версий, совместимых с MODX 3; совместимость и регресс проверяются до коммита, проверенные версии фиксируются в `docs/packages.md` (§15).

Решено (2026-12-09): ТЗ на интеграцию утверждает разработчик, меняя статус в шапке на `approved` и заполняя `Утвердил` и `Дата утверждения`; отдельная подпись не нужна, коммит — для истории (§20.6).

Решено (2026-12-09): прод-деплой — основные файлы из Git, `core/config/<key>.inc.php` переносится вручную и в нём настраивается подключение к БД; пути не правятся (переносимые), `site_url`/`http_host` — в System Settings (§14.4).

Решено (2026-12-10): финальный список системных настроек зафиксирован в §7.1–§7.5 (Приложение B — только ссылка). `upload_maxsize` — 6 МБ (`6291456`), `upload_translit=1`; `upload_files` не переопределяем — остаётся значение MODX по умолчанию (без `php`/`tpl`), `verify.php` проверяет именно это; настройки транслитерации задаёт пакет Translit.

Решено (2026-12-10): обновление MODX в стартере не предусмотрено. Ядро фиксируется при первом запуске и коммитится в проект; `tools/update-modx.sh` не создаётся, отдельного режима обновления в `fetch-modx.sh` нет (§5.4).

Решено (2026-12-10): создаётся источник `ResourceMediaPath` с `basePath`/`baseUrl` на `site_resource_media_path` (обёртка над `migxResourceMediaPath`); имя, путь и fallback берутся из `.env`. При отсутствии `docid` загрузка блокируется, fallback не создаётся. При удалении ресурса папка удаляется плагином, при дублировании файлы не копируются и файловые TV очищаются (§7.6).

Решено (2026-12-10): в `docs/` добавляется `docs/quickstart.md` — практическое руководство по использованию стартера: только шаги, команды и ссылки, без теории и дублирования других документов. Проверяется критерием приёмки (§17.3).

Решено (2026-12-10): `which_editor=TinyMCE`, `default_media_source=1` (Filesystem); ресурс `site_start=1` использует шаблон `Home`, `default_template=Base`.

Решено (2026-12-10): `MODX_VERSION=latest` по умолчанию. При первом запуске выбирается последняя стабильная версия и фиксируется в `MODX_VERSION_RESOLVED`/`.modx-version`; `--force` использует зафиксированную версию, а не новый latest. `.env` и `.modx-version` остаются gitignored; в клоне версия читается из `core/docs/version.inc.php`.

Решено (2026-12-10): публичные URL только со слешем, без `.html`/`.php`; `/alias` и `/alias.html` → 301 на `/alias/`; `?id=` → 301 на канонический URL; проверка в `verify.sh`.

Решено (2026-12-10): ресурс `privacy` создаётся с `searchable=0`, `template=0`, ссылкой из форм; исключён из sitemap (§10.4).

Решено (2026-12-10): локальные доступы `admin` / `admin123` фиксируются в `docs/quickstart.md` и создаются при первом запуске; на проде меняются.

Решено (2026-12-10): единый resolver медиа-пути. `.env` — только вход для bootstrap; `media-sources.php` пишет `resource_media_*` настройки; сниппет `site_resource_media_path`, плагин `resource_media_cleanup`, `verify.php`, `.htaccess` и docs используют только эти настройки.

Решено (2026-12-10): fallback-загрузка блокируется надёжно: обёртка проверяет, что MIGX вернул путь ресурса, а не fallback; плагин на `OnFileManagerBeforeUpload` отклоняет загрузку в fallback/docid-unknown даже при существующей папке.

Решено (2026-12-10): `modx-sync-static-elements.php` импортирует plugins и их события из `manifest.json`; если текущая версия этого не умеет — расширить её. `post-install.php` проверяет наличие шаблона `Home` и падает с понятной ошибкой, если он не импортирован.

Решено (2026-12-10): `docs/README.md` — единый индекс с явным порядком чтения; `quickstart.md` и `media-sources.md` включены в него.

Решено (2026-12-10): дублирование в ТЗ сокращаем. §7 — источник правды по настройкам, Приложение B — ссылка на него; §13.6 — описания документов, §4 — только состав `docs/`.

Решено (2026-12-10): доступы к БД не дублируются. Deploy Local задаёт `MYSQL_HOST`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`; `generate-setup-config.php` использует эти же переменные для установщика MODX. Отдельные `DB_*` не вводим. `.env.example` содержит эти переменные вместе с `DOCUMENT_ROOT`, `HTTP_HOST`, `STARTER_REPO_SLUG`, `DETACH_STARTER_GIT`.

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
| `tools/db-dump.sh` / `db-restore.sh` | Сохранить |
| `README.md` | Сделать коротким входом; быстрый старт — `docs/quickstart.md`, детали — `docs/README.md` |
| `AGENTS.md` | Короткий указатель; полные правила — `docs/agents.md` |
| `PACKAGES.md` | Перенести в `docs/packages.md`, обновить пояснения |
| `STATIC_ELEMENTS.md` | Перенести в `docs/static-elements.md`, переписать под `assets/static/elements/` |
| `PROMPT_LAYOUT.md` | Перенести в `docs/ai/layout-integration.md` |
| `TZ.md` | Перенесён в `docs/decisions/tz.md` |
| `.cursor/rules/` | Переписать + добавить `fenom.mdc`, `clientconfig.mdc`, `seo.mdc`; `modx-starter.mdc` ссылается на `docs/agents.md` |
| `assets/static/elements/` | Оставить путь, переструктурировать папки внутри |
| `modx-setup/` / `setup/` | Старый `modx-setup/` не нужен. Установщик скачивается по требованию в runtime `/setup/` и удаляется после install; в стартере и проекте не хранится |
| `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/` | Хранить в Git (распакованная advanced-раскладка); исключаются `core/config/*.inc.php`, `core/cache/`, `core/export/`, `core/import/` |
| `config.core.php`, `index.php`, `ht.access` | Хранить в Git вместе с раскладкой; `config.core.php` — с переносимыми путями (`__DIR__`/`dirname`) |
| `.gitignore` | Переписать: не игнорировать ядро и картинки сайта; игнорировать runtime и секреты |
| `verstka/` | Сохранить как эталон на время интеграции; после приёмки можно удалить (история в Git) |
| `dumps/` | Сохранить |

---

## Приложение B. Настройки (источник правды — §7)

Полный перечень и значения — §7.1–§7.5; это единственный источник правды. В `tools/bootstrap/settings.php` они задаются одним массивом. Чтобы не дублировать значения и не допустить расхождений, отдельный пример здесь не приводится: реализация сверяется с §7.1–§7.5 и `verify.php`.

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
        'seo_og_image' => ['OG-картинка', 'image', 'assets/images/og.jpg'],
        'seo_yandex_verification' => ['Яндекс: подтверждение', 'textfield', ''],
        'seo_google_verification' => ['Google: подтверждение', 'textfield', ''],
        'seo_noindex_site' => ['Запретить индексацию', 'checkbox', '0'],
    ],
    'Шаблон' => [
        'brand_name' => ['Название бренда', 'textfield', 'MODX Starter'],
        'brand_tagline' => ['Слоган', 'textfield', ''],
        'brand_logo' => ['Логотип', 'image', 'assets/images/logo.svg'],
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
  &showHidden=`1`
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
    "site_resource_media_path": { "category": "Сайт" },
    "site_year": { "category": "Сайт" }
  },
  "plugins": {
    "resource_media_cleanup": {
      "category": "Плагины",
      "events": ["OnResourceDelete", "OnResourceDuplicate", "OnFileManagerBeforeUpload", "OnFileManagerUpload"]
    },
    "site_redirect_canonical": {
      "category": "Плагины",
      "events": ["OnWebPageInit"]
    }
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
- [x] Утвердить список системных настроек (решение 2026-12-10; §7.1–§7.5).
- [x] Утвердить базовые группы ClientConfig: «Контакты» (включая соцсети), «SEO», «Шаблон»; «Формы» и другие — после анализа макета перед интеграцией (решение 2026-12-09).
- [x] Базовые ресурсы: `privacy` создаётся автоматически; отдельный ресурс-контейнер `menu` не создаётся, реализация меню — после анализа макета (решение 2026-12-09).
- [x] MODX-плейсхолдеры `[[!+fi.*]]` — только в чанке формы, остальное на Fenom (решение 2026-12-09).
- [x] `robots.txt` — статический текст без динамики; `sitemap.xml` исключает ресурсы с `searchable=0` через `&hideUnsearchable=`1`` (решение 2026-12-09).
- [x] MIME для `sitemap.xml` — `application/xml` (решение 2026-12-09); XML content type переопределяется в bootstrap, в ресурсе обязателен `&forceXML=`0`` (дефолт pdoSitemap — `true`).
- [x] Sitemap строится штатным `pdoSitemap`, без своего шаблона/сниппета (решение 2026-12-09).
- [x] Прод-деплой: основные файлы из Git; `core/config/<key>.inc.php` переносится вручную и настраивается подключение к БД; пути переносимые, `site_url`/`http_host` — в System Settings (решение 2026-12-09; §14.4).
- [x] Extras: обновляем до последних MODX 3-совместимых версий, проверяем совместимость и регресс, фиксируем проверенные версии в `docs/packages.md` (решение 2026-12-09).
- [x] Обновление MODX в стартере не нужно: ядро фиксируется при первом запуске, `tools/update-modx.sh` не создаётся, режим обновления в `fetch-modx.sh` отсутствует (решение 2026-12-10).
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

HTML-страницы с URL, заканчивающимся `/`, создаются с `isfolder=1`; `robots`/`sitemap` — `isfolder=0` (URL с расширением).

| Настройка | Значение | Зачем |
|-----------|----------|-------|
| `menu_parent` | ... | только если меню реализуется на pdoMenu; для лендинга настройка не нужна |

Файловые и изображенческие TV используют источник `ResourceMediaPath`: файл попадает по `RESOURCE_MEDIA_PATH`, значение TV — имя файла, URL в шаблоне — `RESOURCE_MEDIA_PATH` + `{$file}`. В `description` таких TV обязательно предупреждение: «Перед загрузкой файлов сохраните ресурс хотя бы один раз — папка ресурса создаётся при сохранении».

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

| Страница | Title | Description | OG | Canonical |
|----------|-------|-------------|----|-----------|
| ... | ... | ... | ... | ... |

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


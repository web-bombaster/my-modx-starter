# Техническое задание: `my-modx-starter`

**Статус:** черновик для обсуждения  
**Дата:** 2026-12-08  
**Основа:** [`modx-starter`](../modx-starter/) (MODX Revolution 3.2.4, Deploy Local, Docker)  
**Цель:** новый стартовый набор для быстрого развёртывания проектов на MODX 3 с преднастройками, Fenom, ClientConfig, готовыми `robots.txt` / `sitemap.xml` и инструкциями для ИИ-агентов по интеграции вёрстки.

---

## 0. Краткое резюме

Стартер должен делать «из коробки»:

1. Скачивать актуальную официальную **Advanced**-сборку MODX Revolution 3 и устанавливать её локально через Deploy Local (`dl`) + Docker, с переименованными служебными каталогами и своим префиксом таблиц.
2. Применять набор системных настроек: ЧПУ, шаблон по умолчанию, часовой пояс, Fenom, кэш, SEO-базис.
3. Включать **Fenom** для шаблонов и чанков (через pdoTools 3) и использовать его как основной синтаксис сайта.
4. Создавать **ClientConfig** с группами «Контакты» (все, что относится к контактам - телефоны, почта, соцсети), «SEO», «Шаблон» и выводить значения в шаблоне через `{$_modx->config.*}`.
5. Создавать ресурсы **`robots.txt`** (content-type `text/plain`) и **`sitemap.xml`** (content-type `XML`, на базе `pdoSitemap` из pdoTools).
6. Хранить шаблоны, чанки и сниппеты в Git как static elements.
7. Содержать тонкие `README.md` и `AGENTS.md` в корне, полные правила и справочники в `docs/`, правила `.cursor/rules/` и отдельный промпт для ИИ-агента по интеграции вёрстки из `verstka/`.
8. Сохранять подходы `modx-starter`: Docker/`dl`, отвязка Git от стартера, дампы БД для переноса офис ↔ дом, идемпотентные bootstrap-скрипты.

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
| `tools/*.sh` | Сохраняем `db-dump.sh`, `db-restore.sh`, `sync-static.sh`, добавляем `fetch-modx.sh`, `verify.sh` |
| Идемпотентные bootstrap-скрипты | Развиваем в модульный `tools/site-bootstrap.php` |
| Перенос БД офис ↔ дом | Сохраняем через `dumps/` |
| `.env.example` | Расширяем: версия/сборка MODX, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX`, `MODX_CONFIG_KEY`, `APP_ENV`, имя сайта |

---

## 2. Что меняем принципиально

1. **MODX больше не хранится в Git.** Ядро и setup скачиваются advanced-архивом; `manager/`/`connectors/`/корневые файлы установщик создаёт из `core.transport.zip` под именами `${MODX_MANAGER_DIR}`/`${MODX_CONNECTORS_DIR}` при `inplace=0`. В Git — только проект: элементы, ассеты, настройки, bootstrap, документация, pinned extras.
2. **Новая структура внутри `assets/static/elements/`.** Путь остаётся как в `modx-starter`; меняется внутренняя раскладка папок (см. §11).
3. **Fenom как основной синтаксис.** Шаблоны и чанки сайта пишутся на Fenom; MODX-теги `[[...]]` в них не используются (кроме документированных исключений вроде FormIt).
4. **ClientConfig — единый источник клиентских настроек.** Телефоны, соцсети, SEO, логотип, тексты подвала, email форм — не хардкодятся в чанках.
5. **`robots.txt` и `sitemap.xml` — ресурсы MODX,** а не физические файлы. Это позволяет редактировать их из manager и строить sitemap динамически.
6. **Появляется слой документации для ИИ:** `docs/agents.md`, `docs/fenom.md`, `docs/clientconfig.md`, `docs/seo.md`, `docs/ai/layout-integration.md`, обновлённые `.cursor/rules/`.
7. **Меняется `.gitignore`:** ядро MODX и runtime не коммитятся; изображения и ассеты сайта — коммитятся (исправляем известную ловушку старого стартера).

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

1. Скачивает **только advanced**-архив.
2. Распаковывает `core/` и `setup/`.
3. Генерирует `setup/config.xml` с:
   - `context_mgr_path` / `context_mgr_url` (из `MODX_MANAGER_DIR`);
   - `context_connectors_path` / `context_connectors_url` (из `MODX_CONNECTORS_DIR`);
   - `table_prefix` из `MODX_TABLE_PREFIX`;
   - `core_path`, `context_web_path` и остальными путями;
   - **`inplace=0`** — установщик должен создать manager/connectors/корневые файлы;
   - **`unpacked=0`** — установщик сам распакует `core.transport.zip`.
4. Запускает advanced-установщик (`@advanced@`) в CLI: `php setup/index.php --installmode=new --config=setup/config.xml`.
5. Проверяет: `${MODX_MANAGER_DIR}/` открывается, `${MODX_CONNECTORS_DIR}/system/phpthumb.php` существует, `${MODX_CONNECTORS_DIR}/config.core.php` существует; если имена не `manager`/`connectors`, старые `/manager/` и `/connectors/` отсутствуют.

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

```
my-modx-starter/
├── .env.example
├── .gitignore
├── README.md                     # краткий вход: что это, быстрый старт, ссылки
├── AGENTS.md                     # краткий AI-указатель на docs/agents.md
├── start-local.sh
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
│           ├── templates/
│           │   └── base.template.tpl
│           ├── chunks/
│           │   ├── layout/       # head, header, footer, scripts
│           │   ├── menu/         # menu_outer, menu_row, menu_parent
│           │   ├── blocks/       # переиспользуемые секции (hero, faq, cta)
│           │   ├── pages/        # секции страниц (home, contacts, …)
│           │   ├── forms/        # FormIt markup + emailTpl
│           │   ├── tpl/          # row-tpl для getImageList/pdoResources
│           │   └── common/       # крошки, disclaimer, общие куски
│           ├── snippets/
│           │   └── site/         # только свои сниппеты сайта
│           └── manifest.json
│
├── packages/                     # pinned transport.zip для extras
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
│   │   ├── resources.php         # robots, sitemap, menu, privacy
│   │   └── tvs.php               # опционально: базовые TV
│   ├── post-install.php          # home, default_template, HTTPS proxy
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
│   │   └── layout-integration.md # бывший PROMPT_LAYOUT.md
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
├── verstka/.gitkeep              # эталон вёрстки для интеграции
└── dumps/.gitkeep                # SQL-дампы, в Git не коммитятся
```

В корне остаются только два `.md`:

- `README.md` — короткий вход: что это, требования, быстрый старт, ссылки на `docs/`;
- `AGENTS.md` — короткий указатель для ИИ: 10–20 строк + ссылка на `docs/agents.md`.

Полные правила и справочники — в `docs/`. `.cursor/rules/modx-starter.mdc` с `alwaysApply: true` явно отправляет агента в `docs/agents.md`. Рабочая копия этого ТЗ лежит в `my-modx-starter/TZ.md`; в итоговом стартере — `docs/decisions/tz.md`.

### 4.1. Что не хранится в Git

```
core/
manager/
connectors/
xf44GrsdzKvq/          # дефолт MODX_MANAGER_DIR
PS7YoOo80/             # дефолт MODX_CONNECTORS_DIR
setup/
index.php
config.core.php
ht.access
core/config/${MODX_CONFIG_KEY}.inc.php
.env
.docker/
dumps/*.sql
assets/components/*
```

`packages/*.transport.zip` — хранятся. Это осознанный компромисс: ~13 МБ бинарников, зато extras воспроизводимы и доступны offline.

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
│   ├── pages/
│   ├── forms/
│   ├── tpl/
│   └── common/
├── snippets/site/
└── manifest.json
```

`assets/static/` — техническая папка исходников; публичные ассеты (`css/`, `js/`, `images/`, `fonts/`) лежат рядом, в `assets/`. Это компромисс: sync-скрипт уже рассчитан на этот путь, но исходники находятся в web-root. Поэтому обязательно закрыть `assets/static/` от прямого HTTP-доступа через `assets/static/.htaccess` (`Require all denied`), иначе `*.snippet.php` можно запросить напрямую. Файл `assets/static/.htaccess` хранится в Git; корневой `.htaccess` генерируется и в Git не попадает. Правило нужно проверить в `tools/verify.sh`.

---

## 5. Получение и версионирование MODX

### 5.1. Переменные `.env`

```dotenv
## MODX distribution ##
# 3.2.4 | latest
MODX_VERSION=3.2.4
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
```

### 5.2. Как определяется «последняя версия»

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

### 5.3. Скачивание и распаковка

`tools/fetch-modx.sh`:

1. Читает `.env`.
2. Если `core/config/${MODX_CONFIG_KEY}.inc.php` уже есть и версия совпадает — выходит без действий.
3. Определяет версию (`MODX_VERSION` или `latest`).
4. Скачивает zip в `.cache/modx/` (`curl -fL --retry 3`):
   - `advanced`: только advanced;
   - `traditional`: только traditional (fallback).
5. Проверяет целостность: `unzip -t`.
6. Распаковывает во временную папку.
7. Для `advanced`:
   - копирует `core/` и `setup/` из advanced-архива;
   - `manager/`, `connectors/`, `index.php`, `config.core.php`, `ht.access` **не копирует** — их создаст установщик из `core/packages/core.transport.zip` при `inplace=0`;
   - патчит `MODX_CONFIG_KEY` в `setup/includes/config.core.php`; корневые/manager/connectors `config.core.php` создаст установщик уже с нужным ключом.
   Для `traditional`: копирует `core/`, `manager/`, `connectors/`, `setup/`, корневые файлы как есть.
8. Проверяет `core/docs/version.inc.php` и пишет версию в `.modx-version` (gitignored).
9. Не перезаписывает существующие `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, `assets/` без `--force`.
10. Валидирует имена каталогов: только `[a-zA-Z0-9_-]`, без `/`, `..`, пустых значений.

**Критично для advanced:** в `setup/config.xml` должно быть `inplace=0` и `unpacked=0`. Иначе установщик не будет устанавливать `manager/`/`connectors/`/корневые файлы из `core.transport.zip` в заданные пути. Для traditional — наоборот, `inplace=1` и `unpacked=1`.

**Важно:** все PHP/скрипты (`first-run.sh`, `install-extras.php`, `post-install.php`, sync, bootstrap) должны читать config-файл как `core/config/${MODX_CONFIG_KEY}.inc.php`, а не хардкодить `config.inc.php`.

**Требования к хосту:** `bash`, `curl`, `unzip`, `git`, `docker`, `dl`. Для Windows — WSL2/Git Bash.

### 5.4. Обновление MODX

В v1 — отдельный `tools/update-modx.sh` (или `fetch-modx.sh --force`), который:

- делает дамп БД и предупреждает;
- скачивает новую версию;
- заменяет `core/`, `${MODX_MANAGER_DIR}/`, `${MODX_CONNECTORS_DIR}/`, не трогая `core/config/${MODX_CONFIG_KEY}.inc.php` и `assets/components/`;
- запускает `setup/` в режиме upgrade;
- прогоняет extras и bootstrap.

Автоматическое обновление при каждом `start-local.sh` **не делаем**: это ломает воспроизводимость. Версия фиксируется в `.env`.

---

## 6. Пайплайн установки

### 6.1. `./start-local.sh`

```text
1. Проверить dl, docker, curl, unzip, git.
2. Создать .env из .env.example, если нет.
3. Подставить HTTP_HOST=<папка>.localhost, если пусто.
4. Вызвать tools/fetch-modx.sh (если core/ нет или версия не совпадает; manager/connectors создаёт установщик).
5. dl up.
6. dl exec "bash tools/first-run.sh".
7. Проверить core/config/${MODX_CONFIG_KEY}.inc.php.
8. Отвязать Git от стартера (если нужно).
9. Напечатать summary: URL, `/${MODX_MANAGER_DIR}/`, логин/пароль, версия MODX, следующие шаги.
```

### 6.2. `tools/first-run.sh` (внутри контейнера)

```text
1. Создать .htaccess из ht.access, core/.htaccess из core/ht.access.
2. Создать и проверить права на core/cache, core/cache/${MODX_CONFIG_KEY}/setup/,
   core/config, core/export, core/import, core/packages, assets/components, assets/uploads.
   Каталог core/cache/${MODX_CONFIG_KEY}/setup/ нужен setup при нестандартном
   MODX_CONFIG_KEY (иначе настройки установки не сохранятся).
3. Дождаться MySQL.
4. Если config-файла нет:
   a. подготовить setup/ (из .modx-setup/ или из скачанного advanced-архива);
   b. убедиться, что ${MODX_MANAGER_DIR}/ и ${MODX_CONNECTORS_DIR}/
      отсутствуют или пусты — их создаст установщик;
   c. сгенерировать setup/config.xml с context_mgr_path/url,
      context_connectors_path/url, table_prefix;
      для advanced — inplace=0, unpacked=0;
      для traditional — inplace=1, unpacked=1;
   d. выполнить php setup/index.php --installmode=new --config=setup/config.xml
      (advanced setup key @advanced@ включает advanced-тесты);
   e. проверить core/config/${MODX_CONFIG_KEY}.inc.php и наличие
      ${MODX_MANAGER_DIR}/index.php, ${MODX_CONNECTORS_DIR}/index.php,
      их config.core.php.
5. Удалить setup/ (runtime), оставить .modx-setup/ вне Git или удалить совсем.
6. Установить extras из packages/.
7. Импортировать static elements из assets/static/elements/.
8. Запустить tools/site-bootstrap.php.
9. Запустить tools/post-install.php (или включить его логику в bootstrap).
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

- `site_url`, `http_host`, `base_url` — их выставляет установщик под `HTTP_HOST` (и патч `X-Forwarded-Proto`).
- `manager_url`, `connectors_url`, `manager_path`, `connectors_path` — определяются именами каталогов `MODX_MANAGER_DIR` / `MODX_CONNECTORS_DIR`; вручную не править.
- `core/config/${MODX_CONFIG_KEY}.inc.php` — генерируется, в Git не хранится.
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

1. В шаблонах и чанках сайта — только Fenom. Не смешивать `[[...]]` и `{...}` в одном файле.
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

- **Разметка формы** в чанке:
  - либо `{$_modx->getPlaceholder('fi.field')}` / `{$_modx->getPlaceholder('fi.error.field')}`;
  - либо классические `[[!+fi.field]]` / `[[!+fi.error.field]]` (только в этом чанке).
- **emailTpl** обрабатывается FormIt через `pdoTools->getChunk($tpl, $fields)`, поэтому там работают обычные Fenom-переменные: `{$name}`, `{$phone}`, `{$message}`.
- Если FetchIt в конкретной версии не отдаёт `fi.*` в нужный момент — для формы допускается MODX-синтаксис. Это должно быть явно описано в `docs/fenom.md` и `.cursor/rules/fenom.mdc`.

**Правило для ИИ:** «Fenom везде, кроме формы, если иначе не работает; форму не переписывать на Fenom ценой потери валидации/ошибок».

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
- SEO-подтверждения, OG-картинка, глобальный noindex;
- email/тема форм, юридический текст подвала.

Ресурсы, ID, технические флаги — в системных настройках, не в ClientConfig.

### 9.2. Группы и ключи (базовый набор)

| № | Группа | Ключи (пример) | xtype |
|---|--------|----------------|-------|
| 1 | Контакты | `contact_phone`, `contact_phone_link`, `contact_email`, `contact_address`, `contact_schedule`, `social_telegram`, `social_whatsapp`, `social_vk`, `social_youtube`, `social_max` | textfield / textarea |
| 2 | SEO | `seo_title_suffix`, `seo_default_description`, `seo_og_image`, `seo_yandex_verification`, `seo_google_verification`, `seo_noindex_site` | textfield / textarea / image / checkbox |
| 3 | Шаблон | `brand_name`, `brand_tagline`, `brand_logo`, `brand_logo_alt`, `layout_theme_color`, `layout_header_cta_text`, `layout_header_cta_url`, `layout_footer_text`, `footer_copyright`, `footer_legal`, `footer_tagline` | textfield / textarea / image |
| 4 | Формы | `form_email_to`, `form_email_from`, `form_subject`, `form_success_message` | textfield / textarea |

Финальный список утверждается отдельно; ключи и группы легко добавить в `tools/bootstrap/clientconfig.php`.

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
| XML | `text/xml` | `.xml` | `sitemap.xml` |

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

Если имена каталогов изменены, bootstrap должен обновить `robots` (при `--force`), иначе в тексте останутся старые пути. `[[++site_url]]` обрабатывается MODX-парсером; `site_url` всегда с завершающим слешем. Если хочется полностью Fenom-подход — можно использовать `{$_modx->config.site_url}` (но контент ресурса — не шаблон, поэтому надёжнее MODX-тег).

### 10.3. Ресурс `sitemap`

| Поле | Значение |
|------|----------|
| `pagetitle` | `sitemap.xml` |
| `alias` | `sitemap` |
| `content_type` | XML (`text/xml`) |
| `template` | `0` |
| `parent` | `0` |
| `published` | `1` |
| `hidemenu` | `1` |
| `searchable` | `0` |
| `cacheable` | `0` |
| `richtext` | `0` |
| `content` | `[[!pdoSitemap? &scheme=`full` &cache=`0`]]` |

`pdoSitemap` входит в pdoTools 3. Он:

- по умолчанию исключает ресурсы с `hidemenu=1` (поэтому robots/sitemap не попадут);
- строит абсолютные URL (`scheme=full`);
- добавляет `lastmod`, `changefreq`, `priority`;
- отдаёт XML с корректным declaration.

Рекомендуемые параметры:

```text
[[!pdoSitemap?
  &scheme=`full`
  &context=`web`
  &cache=`0`
  &showHidden=`0`
]]
```

Если `pdoSitemap` не установлен/не найден — bootstrap должен упасть с понятной ошибкой, а не создавать пустой sitemap.

### 10.4. Проверка

```bash
curl -sI https://<host>/robots.txt | grep -i content-type
# text/plain

curl -s https://<host>/robots.txt
# User-agent: * ...

curl -sI https://<host>/sitemap.xml | grep -i content-type
# text/xml или application/xml

curl -s https://<host>/sitemap.xml | head
# <?xml version="1.0" encoding="UTF-8"?>
# <urlset ...>
```

В sitemap не должно быть `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/robots.txt`, `/sitemap.xml`.

### 10.5. Открытые вопросы

- `text/xml` (по умолчанию MODX) или принудительно `application/xml`?
- Нужен ли динамический robots (например, `Disallow: /` при `seo_noindex_site=1`) или достаточно статического текста?
- Исключать ли из sitemap ресурсы с `searchable=0` (сейчас фильтр по `hidemenu`, а не `searchable`)?

---

## 11. Новая структура static elements

### 11.1. Дерево

```
assets/static/elements/
├── templates/
│   └── base.template.tpl
├── chunks/
│   ├── layout/       # head, header, footer, scripts
│   ├── menu/         # menu_outer, menu_row, menu_parent
│   ├── blocks/       # переиспользуемые секции: hero, faq, cta, advantages
│   ├── forms/        # form_callback, form_callback_email
│   ├── tpl/          # tpl_faq, tpl_card, tpl_menu_item
│   └── common/       # crumbs, disclaimer, pagination
├── snippets/
│   └── site/         # site_asset, site_canonical, site_robots_meta, site_year
└── manifest.json
```

### 11.2. Категории в manager

| Папка | category |
|-------|----------|
| `templates/` | `Шаблоны` |
| `chunks/layout/` | `Каркас` |
| `chunks/menu/` | `Меню` |
| `chunks/blocks/` | `Блоки` |
| `chunks/pages/home/` | `Главная` |
| `chunks/pages/contacts/` | `Контакты` |
| `chunks/forms/` | `Формы` |
| `chunks/tpl/` | `MIGX tpl` |
| `chunks/common/` | `Общие` |
| `snippets/site/` | `Сайт` |

У каждого сайт-элемента в `manifest.json` обязателен `category`.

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
- Элементы extras (pdoTools, FormIt, MIGX, Ace, pThumb) в static.
- Смешивание Fenom и MODX-тегов в одном файле (кроме формы).
- Ручные правки в manager как источник правды без `export`.
- Удаление файла из Git в надежде удалить элемент из БД (`--no-delete`).

---

## 12. Базовые шаблоны и чанки

### 12.1. `base.template.tpl` (Fenom)

```fenom
{include 'head'}
{include 'header'}
<main id="main" class="site-main">
  {$_modx->resource.content}
</main>
{include 'footer'}
```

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
- меню через `pdoMenu` от `menu_parent`;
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
   - меню — `pdoMenu`;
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

- Матрица MODX 3-совместимых версий.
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
| `verstka-integration.mdc` | Пошаговая интеграция вёрстки; ссылка на `docs/ai/layout-integration.md` |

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

Обязательно:
- шаблоны и чанки — в `assets/static/elements/`, Fenom-синтаксис;
- меню — pdoMenu от `menu_parent`;
- формы — FormIt/FetchIt, emailTpl, privacy;
- повторяемые блоки — MIGX TV + getImageList;
- контакты/соцсети/SEO/логотип — ClientConfig, не хардкод;
- SEO — title/description/OG/canonical;
- после правок: `./tools/sync-static.sh import` и `dl exec "php tools/site-bootstrap.php"`;
- проверить меню, форму, MIGX, robots.txt, sitemap.xml.

Не сдавай «красивый HTML в чанках». В конце — чеклист из docs/agents.md.
```

### 13.6. `docs/`

- `docs/README.md` — индекс документации и порядок чтения.
- `docs/agents.md` — полные правила для ИИ.
- `docs/architecture.md` — как устроен стартер, поток fetch → install → bootstrap.
- `docs/settings.md` — таблица системных настроек и почему они такие.
- `docs/fenom.md` — синтаксис, примеры, ловушки, FormIt.
- `docs/clientconfig.md` — группы/ключи, как добавить, кэш.
- `docs/seo.md` — title/description/OG/canonical/robots/sitemap, SEO Suite.
- `docs/deploy.md` — прод, ядро не в Git, CI, БД.
- `docs/troubleshooting.md` — типовые ошибки.
- `docs/packages.md` — матрица extras (бывший `PACKAGES.md`).
- `docs/static-elements.md` — структура static elements (бывший `STATIC_ELEMENTS.md`).
- `docs/ai/layout-integration.md` — промпт и порядок интеграции вёрстки (бывший `PROMPT_LAYOUT.md`).
- `docs/decisions/tz.md` — это ТЗ в итоговом стартере.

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
# MODX runtime / downloaded core
/core/
/manager/
/connectors/
/xf44GrsdzKvq/
/PS7YoOo80/
/setup/
/index.php
/config.core.php
/ht.access
/.htaccess
/core/config/*.inc.php
/.modx-setup/
/.modx-version
/.cache/

# env / docker
.env
.docker/

# extras runtime
/assets/components/*
!/assets/components/.gitkeep

# dumps
/dumps/*
!/dumps/.gitkeep

# logs / IDE / OS
*.log
.idea/
.vscode/
.DS_Store
```

**Не игнорировать** `assets/**/*.png|jpg|svg|webp` — иначе новые картинки не попадут в Git (известная ловушка старого стартера). Игнорировать только `uploads/` и `assets/components/`.

`packages/*.transport.zip` — коммитить.

### 14.3. Перенос офис ↔ дом

1. На текущей машине: `./tools/db-dump.sh` → `dumps/modx-YYYYMMDD-HHMMSS.sql`.
2. Забрать дамп (флешка/облако).
3. На другой машине: `./start-local.sh` (скачает ту же версию MODX, установит, импортирует элементы).
4. `./tools/db-restore.sh dumps/modx-….sql`.
5. Если имя папки/хост отличается — проверить `site_url` / `http_host` в System Settings. Если отличаются `MODX_MANAGER_DIR` / `MODX_CONNECTORS_DIR`, проверить `manager_url` / `connectors_url` в `core/config/${MODX_CONFIG_KEY}.inc.php`.
6. `MODX_VERSION`, `MODX_MANAGER_DIR`, `MODX_CONNECTORS_DIR`, `MODX_TABLE_PREFIX` в `.env` должны совпадать на обеих машинах.

### 14.4. Production

Так как `core/` больше не в Git:

- на сервере MODX устанавливается/обновляется отдельно (`fetch-modx.sh` или вручную), включая `${MODX_MANAGER_DIR}/` и `${MODX_CONNECTORS_DIR}/`;
- Git деплоит `assets/` (включая `assets/static/elements/`), `tools/`, `packages/`, документацию;
- post-deploy — `tools/modx-sync-static-elements.php --no-delete --clear-cache`;
- bootstrap на проде — отдельный шаг, с `--force` только осознанно;
- `.env`/`core/config/${MODX_CONFIG_KEY}.inc.php`/дампы не деплоить;
- CI `POST_DEPLOY_SCRIPT` проверить: путь static elements не изменился.

Это важное изменение по сравнению с текущим стартером: раньше ядро ехало в Git, теперь — нет. Нужно подтвердить, что прод-деплой это выдержит.

---

## 15. Extras и `packages/`

### 15.1. Базовый набор

Из `modx-starter` (проверить актуальность версий при реализации):

| Пакет | Версия в стартере | Зачем |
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

- Скачать новый zip, положить в `packages/`, удалить старый.
- Обновить `docs/packages.md`.
- Прогнать `install-extras.php` (на чистом стенде) или reinstall в manager.
- Не коммитить распакованные `core/packages/<signature>/`.

---

## 16. Безопасность

- `core/` защищён `core/.htaccess` (deny).
- `assets/static/` защищён собственным `.htaccess` (deny): исходники элементов не должны отдаваться по HTTP.
- `setup/` удаляется после установки.
- `core/config/${MODX_CONFIG_KEY}.inc.php`, `.env`, дампы — не в Git.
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
- ресурсы `robots` и `sitemap` существуют, опубликованы, правильный content type;
- `robots.txt` отдаёт 200 `text/plain`;
- `sitemap.xml` отдаёт 200 XML и валидный XML;
- в sitemap нет `/${MODX_MANAGER_DIR}/`, `/${MODX_CONNECTORS_DIR}/`, `/core/`, `/robots.txt`, `/sitemap.xml`;
- ClientConfig группы/ключи существуют;
- шаблон `Base` существует и назначен default;
- `site_start=1`;
- static elements импортированы (выборочно);
- `${MODX_MANAGER_DIR}/` открывается, `${MODX_CONNECTORS_DIR}/` отвечает, старые `/manager/` и `/connectors/` дают 404;
- в `robots.txt` закрыты `/${MODX_MANAGER_DIR}/` и `/${MODX_CONNECTORS_DIR}/`.

### 17.2. Ручные проверки

- `https://<host>/` открывается, тема/шаблон применяется.
- `https://<host>/${MODX_MANAGER_DIR}/` открывается, логин из `.env` работает; `https://<host>/manager/` — 404.
- В manager → Elements: шаблоны/чанки в категориях, нет плоской свалки.
- В manager → ClientConfig: группы «Контакты» (телефоны, почта, соцсети), «SEO», «Шаблон», «Формы».
- Изменение телефона в ClientConfig меняет его на сайте после сброса кэша.
- `robots.txt` и `sitemap.xml` открываются в браузере.
- `./tools/sync-static.sh export` / `import` работают.
- Повторный `./start-local.sh` не создаёт дубликаты и не ломает настройки.
- `./tools/db-dump.sh` создаёт дамп; `db-restore.sh` его восстанавливает.

### 17.3. Критерии приёмки стартера

1. Новый клон + `./start-local.sh` = рабочий сайт и manager без ручных шагов.
2. Версия MODX фиксируется в `.env`, ядро не в Git; `${MODX_MANAGER_DIR}`/`${MODX_CONNECTORS_DIR}` работают, старые `/manager/`/`/connectors/` — 404.
3. Fenom работает в шаблонах и чанках.
4. ClientConfig создаётся и выводится в шаблоне.
5. `robots.txt` и `sitemap.xml` работают как ресурсы.
6. Новая структура `assets/static/elements/` работает с sync.
7. Документация для ИИ полная и непротиворечивая.
8. `docs/packages.md` актуален.
9. Нет секретов, ядра и дампов в Git.
10. Повторные запуски идемпотентны.

---

## 18. Этапы реализации

| Этап | Что делаем | Результат |
|------|------------|-----------|
| 0 | Утвердить ТЗ, ответить на открытые вопросы | Согласованная спецификация |
| 1 | Скелет репозитория, `.gitignore`, `.env.example`, README | Чистый каркас без ядра |
| 2 | `fetch-modx.sh` (advanced, `inplace=0`/`unpacked=0`), `first-run.sh`, advanced-установка | Пустой MODX поднимается с `${MODX_MANAGER_DIR}`/`${MODX_CONNECTORS_DIR}` |
| 3 | `settings.php`, `fenom.php`, content types | Базовые настройки и Fenom |
| 4 | `clientconfig.php`, `resources.php` | ClientConfig + robots/sitemap |
| 5 | `assets/static/elements/`, базовые шаблоны/чанки, sync | Рабочий Base-шаблон |
| 6 | `docs/agents.md`, `docs/packages.md`, `docs/static-elements.md`, `.cursor/rules/`, `docs/ai/layout-integration.md`, тонкие `README.md`/`AGENTS.md` | Документация для ИИ |
| 7 | `verify.sh` / `verify.php`, тесты, отладка | Приёмка |
| 8 | Перенос/адаптация наработок из `newskiywrap.ru` (Fenom, ClientConfig, SEO) | Проверенные паттерны |

---

## 19. Риски и меры

| Риск | Мера |
|------|------|
| После advanced-установки не появились manager/connectors | Проверить `inplace=0`/`unpacked=0`, наличие `core/packages/core.transport.zip`; проверка в `verify.sh` |
| Переименование каталогов ломает ссылки/доки | Все URL брать из `MODX_MANAGER_DIR`/`MODX_CONNECTORS_DIR`, проверка в `verify.sh` |
| Пользовательские имена каталогов не попадут в `.gitignore` | Дефолты `xf44GrsdzKvq`/`PS7YoOo80` в `.gitignore`; при смене — обновить `.gitignore`/`.git/info/exclude` |
| Если выставить `inplace=1`, установщик не создаст manager/connectors | Генератор `config.xml` всегда ставит `inplace=0`/`unpacked=0` для advanced |
| Нестандартный `MODX_CONFIG_KEY` ломает путь кэша setup | `first-run.sh` создаёт `core/cache/${MODX_CONFIG_KEY}/setup/` до запуска setup |
| CLI advanced-установка может не принять `context_*` из `config.xml` | Проверить на этапе 2; fallback — web-установка или traditional-режим |
| Fenom ломает inline-JS/CSS | Внешние ассеты, `{ignore}`, документация |
| FormIt не отдаёт `fi.*` как Fenom-переменные | Документированное исключение: `[[!+fi.*]]` или `getPlaceholder` |
| Content type/URI для robots/sitemap | Проверка в `verify.sh`, fallback на `uri_override` |
| ClientConfig кэширует старые значения | Явный сброс кэша в bootstrap |
| pdoSitemap кэширует sitemap | `&cache=`0`` |
| Ядро не в Git ломает прод-деплой | Отдельная установка ядра на сервере; CI синхронизирует только элементы/ассеты |
| `.gitignore` игнорирует картинки | Не игнорировать `assets/**`, только uploads/components |
| Исходники в `assets/static/` доступны по HTTP | `assets/static/.htaccess` с `Require all denied`, проверка в `verify.sh` |
| Разные версии MODX на машинах | `MODX_VERSION` в `.env`, `.modx-version` |
| Смена `MODX_TABLE_PREFIX` после установки | Задавать до install; после — только миграция БД |
| Обновление extras ломает MODX 3 | Pinned-версии, матрица, тесты |
| Нет `unzip` на Windows | WSL2/Git Bash, документация |

---

## 20. Открытые вопросы для обсуждения

Решено: имена каталогов, префикс таблиц и `MODX_CONFIG_KEY` — см. §3.6.

1. **Структура чанков:** устраивает `layout/menu/blocks/pages/forms/tpl/common`?
2. **Список системных настроек:** какой финальный набор? (ТЗ даёт базовый.)
3. **Группы ClientConfig:** подтвердить «Контакты» (включая соцсети), «SEO», «Шаблон», «Формы».
4. **Базовые ресурсы:** создавать ли сразу `menu` (скрытый контейнер) и `privacy`?
5. **Sitemap:** только `pdoSitemap` или свой шаблон/сниппет?
6. **Robots:** статический текст или динамический (noindex при `seo_noindex_site`)?
7. **FormIt:** оставляем MODX-плейсхолдеры только в форме или пытаемся полностью Fenom?
8. **Прод-деплой:** как устанавливается/обновляется ядро на сервере, если его нет в Git?
9. **Extras:** фиксируем текущие версии или обновляем до последних MODX 3-совместимых?
10. **Меню:** базовый шаблон сразу на `pdoMenu` или оставить заглушку до интеграции вёрстки?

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
| `README.md` | Сделать коротким входом; детали — в `docs/README.md` |
| `AGENTS.md` | Короткий указатель; полные правила — `docs/agents.md` |
| `PACKAGES.md` | Перенести в `docs/packages.md`, обновить пояснения |
| `STATIC_ELEMENTS.md` | Перенести в `docs/static-elements.md`, переписать под `assets/static/elements/` |
| `PROMPT_LAYOUT.md` | Перенести в `docs/ai/layout-integration.md` |
| `TZ.md` | Перенести в `docs/decisions/tz.md` |
| `.cursor/rules/` | Переписать + добавить `fenom.mdc`, `clientconfig.mdc`, `seo.mdc`; `modx-starter.mdc` ссылается на `docs/agents.md` |
| `assets/static/elements/` | Оставить путь, переструктурировать папки внутри |
| `modx-setup/` | Убрать из Git (setup скачивается) |
| `core/`, `manager/`, `connectors/` | Убрать из Git; advanced: `core/`+`setup/` из advanced, `manager/`/`connectors/`/корневые файлы установщик создаёт из `core.transport.zip` под именами `${MODX_MANAGER_DIR}`/`${MODX_CONNECTORS_DIR}` |
| `config.core.php`, `index.php`, `ht.access` | Скачивать вместе с MODX |
| `.gitignore` | Переписать (не игнорировать картинки сайта) |
| `verstka/` | Сохранить как папку для эталона |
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
    'Формы' => [
        'form_email_to' => ['Email получателя', 'textfield', ''],
        'form_email_from' => ['Email отправителя', 'textfield', ''],
        'form_subject' => ['Тема письма', 'textfield', 'Заявка с сайта'],
        'form_success_message' => ['Сообщение после отправки', 'textarea', 'Спасибо! Мы свяжемся с вами.'],
    ],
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
    "form_callback": { "category": "Формы" },
    "form_callback_email": { "category": "Формы" },
    "tpl_faq": { "category": "MIGX tpl" }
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

- [x] Выбран Advanced; `manager/`/`connectors/` создаются установщиком из `core.transport.zip` (`inplace=0`), traditional не нужен.
- [x] Согласовать имена каталогов по умолчанию: `xf44GrsdzKvq` (manager) и `PS7YoOo80` (connectors).
- [x] Согласовать `MODX_TABLE_PREFIX`: `aR4huh_`.
- [x] Согласовать `MODX_CONFIG_KEY`: `config-LicVSn`.
- [x] Подтвердить путь `assets/static/elements/` и структуру папок. Решено: путь остаётся, меняется внутренняя структура.
- [x] Перенести документацию в `docs/`; в корне — тонкие `README.md` и `AGENTS.md`.
- [ ] Утвердить список системных настроек.
- [ ] Утвердить группы/ключи ClientConfig («Контакты» с соцсетями, «SEO», «Шаблон», «Формы»).
- [ ] Решить, создавать ли `menu` и `privacy` автоматически.
- [ ] Решить судьбу FormIt-чанков (Fenom vs MODX-плейсхолдеры).
- [ ] Утвердить формат `robots.txt` и `sitemap.xml`.
- [ ] Согласовать прод-деплой без ядра в Git.
- [ ] Согласовать версии extras.
- [ ] Определить, нужен ли `tools/update-modx.sh` в v1.
```

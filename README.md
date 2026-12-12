# my-modx-starter

Стартовый набор для быстрого развёртывания проектов на MODX Revolution 3: Deploy Local + Docker, Advanced-сборка, переименованные служебные каталоги, Fenom, ClientConfig, static elements, robots/sitemap и источник файлов на ресурс.

Служебные файлы стартера изолированы в [`modx-starter/`](modx-starter/); в корне проекта остаются MODX-runtime, `assets/`, `.env`, `verstka/`, `dumps/` и обёртка `start-local.sh`.

## Требования

- `bash`, `git`, `docker`, `dl`;
- `curl` и `unzip` — для первой загрузки MODX;
- Windows — WSL2 или Git Bash.

## Быстрый старт

Новый проект из папки стартера:

```bash
./modx-starter/tools/new-project.sh ../my-project --layout <path|git-url>
```

Вручную:

```bash
cp modx-starter/.env.example .env
./modx-starter/tools/doctor.sh
./start-local.sh
```

`./start-local.sh` — обёртка над `modx-starter/start-local.sh`; запускайте её из корня проекта. Сайт и manager будут доступны по адресам из вывода установки; локальные доступы по умолчанию — `admin` / `admin123` (только для local).

Пошаговое руководство — [`modx-starter/docs/quickstart.md`](modx-starter/docs/quickstart.md).

## Структура

```text
.
├── assets/              # runtime-ассеты MODX и static elements
├── verstka/             # исходная вёрстка проекта
├── dumps/               # дампы БД (не коммитятся)
├── .env                 # локальные настройки (не коммитится)
├── start-local.sh       # обёртка запуска
└── modx-starter/        # изолированные файлы стартера
    ├── docs/
    ├── packages/
    ├── tools/
    ├── .env.example
    ├── .htaccess        # запрет HTTP-доступа к служебным файлам
    └── start-local.sh
```

## Документация

- [`modx-starter/docs/README.md`](modx-starter/docs/README.md) — индекс и порядок чтения;
- [`AGENTS.md`](AGENTS.md) — короткий указатель для ИИ;
- [`modx-starter/docs/decisions/tz.md`](modx-starter/docs/decisions/tz.md) — полное ТЗ.

## Статус

Стартер готов: `start-local.sh` поднимает проект (MODX, extras, bootstrap, ClientConfig, ресурсы, static elements, TV, post-install), `modx-starter/tools/verify.sh` проверяет окружение, конфиги, БД и HTTP. Служебные файлы стартера вынесены в `modx-starter/`.

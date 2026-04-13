# maxima.judges.chat

Модуль **«Чат судей по протоколу»** для 1С-Битрикс: хранение коротких сообщений между судьями в рамках одного стартового протокола.

## Возможности

- Таблица сообщений в БД (ORM `MessageTable`).
- Вспомогательный класс `JudgeChatHelper`: проверка, что пользователь — судья данного протокола (через `Maxima\Models\SPJudesRelationsTable`), ФИО, должность, очистка текста сообщения (до 2000 символов).

## Требования

- 1С-Битрикс: редакция с D7 ORM и AJAX-контроллерами компонентов.
- В проекте должны быть доступны связи судья–протокол: `Maxima\Models\SPJudesRelationsTable` (HL/таблица проекта).

## Установка

1. Скопируйте каталог модуля в `/local/modules/maxima.judges.chat/`.
2. **Администрирование → Настройки → Настройки продукта → Модули** — установите модуль **maxima.judges.chat**.

При установке выполняется SQL из `install/db/mysql/install.sql`.

## База данных

Таблица `m_maxima_protocol_chat_message`:

| Поле         | Описание                          |
|-------------|-----------------------------------|
| ID          | Первичный ключ                    |
| PROTOCOL_ID | ID стартового протокола           |
| AUTHOR_ID   | ID пользователя (судьи)           |
| MESSAGE     | Текст сообщения                   |
| DATE_CREATE | Дата/время создания               |

Индексы: по `PROTOCOL_ID` и составной `(PROTOCOL_ID, ID)` для выборки и опроса новых сообщений.

При удалении модуля таблица удаляется скриптом из `install/db/mysql/uninstall.sql`.

## Структура модуля

```
maxima.judges.chat/
├── include.php          — автозагрузка классов
├── lib/
│   ├── MessageTable.php — ORM-сущность сообщений
│   └── JudgeChatHelper.php
├── install/
│   ├── index.php        — установка/удаление модуля и БД
│   ├── version.php
│   ├── db/mysql/
│   └── components/      — копия компонента при установке (при необходимости)
└── lang/
```

## Классы

| Класс | Назначение |
|-------|------------|
| `Maxima\JudgesChat\MessageTable` | `DataManager` для таблицы сообщений |
| `Maxima\JudgesChat\JudgeChatHelper` | Форматирование ФИО, должность судьи, `isJudgeOfProtocol()`, `sanitizeMessage()` |

## Компонент интерфейса

Пользовательский интерфейс чата реализуется компонентом **`maxima:judges.chat`** (параметр `PROTOCOL_ID`). Компонент подключает модуль и вызывает AJAX-действия `getMessages` / `sendMessage`. Актуальная копия обычно лежит в `/local/components/maxima/judges.chat/`.

## Версия

Версия задаётся в `install/version.php`.

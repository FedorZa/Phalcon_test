Сервис каталога и бронирования пресетов: PHP 8.3, Phalcon 5, MySQL 8 (InnoDB), фронтенд на Volt и Vue 3 (Composition API, Vite).

# Запуск
Зависимости - Docker Engine версии 20.10+ (локально протестировано с 27.5.1) + docker-compose-plugin для использования `docker compose `

Для развертывания проекта запустить `./bin/compose-setup`. Скрипт развернет окружение, импортирует базу (database/initial.sql), соберёт проект через сomposer и фронтенд через vite.

Удалить можно с помощью команды `docker compose down -v`

Добавить дополнительные Пресеты и Продукты можно с помощью команды `docker compose exec php php bin/seed-bulk.php --presets=357` можно с флагом `--wipe` для предварительного удаления существующих Пресетов и Продуктов. `357` можно заменить на любое число, протестировано с 1М пресетов, 5М продуктов.

Adminer доступен по адресу `http://localhost:8081/?server=mysql&username=db&db=db&select=products` пароль db

Так же в репозитории есть DDEV окружение, использовалось для разработки.


## API

Базовый URL: `/api/v1`. Заголовок на каждый запрос:

```http
Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a
```

Тело запросов с JSON: `Content-Type: application/json`.

### Формат списка

```json
{
  "data": [],
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 20,
    "total_pages": 2
  }
}
```

### Формат ошибки

```json
{
  "error": {
    "code": "CONFLICT",
    "message": "Preset is already booked",
    "details": []
  }
}
```

| HTTP | `code` | Когда |
| --- | --- | --- |
| 400 | `BAD_REQUEST` | тело не JSON |
| 401 | `UNAUTHORIZED` | нет заголовка или токен не совпал |
| 404 | `NOT_FOUND` | нет пресета или товара |
| 409 | `CONFLICT` | пресет уже забронирован, товар занят или не найден при сборке пресета, удаление товара из забронированного пресета |
| 422 | `VALIDATION_ERROR` | поля не прошли проверку, тексты лежат в `details` |
| 500 | `INTERNAL_ERROR` | необработанное исключение |

Общие ошибки, одинаковые для всех методов:

```bash
curl -s -D - -o /dev/null "http://localhost:8080/api/v1/presets" |jq
```

```json
{
  "error": {
    "code": "UNAUTHORIZED",
    "message": "Invalid or missing bearer token",
    "details": []
  }
}
```


### Пресеты

| Метод | Путь | Успех | Ошибки |
| --- | --- | --- | --- |
| `GET` | `/presets` | 200 | 401, 422 |
| `GET` | `/presets/{id}` | 200 | 401, 404 |
| `POST` | `/presets` | 201 | 400, 401, 409, 422 |
| `PUT` | `/presets/{id}` | 200 | 400, 401, 404, 409, 422 |
| `DELETE` | `/presets/{id}` | 204 | 401, 404 |
| `POST` | `/presets/{id}/book` | 200 | 401, 404, 409 |

`GET /presets`

Query: `page` (по умолчанию 1), `per_page` (1…10, по умолчанию 10), `status` (`available`, `booked` или пусто - все), `sort` (`products_total_price` или `products_count`, по умолчанию `products_total_price`), `order` (`asc` или `desc`, по умолчанию `desc`).

```bash
curl -s -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  "http://localhost:8080/api/v1/presets?status=available&sort=products_total_price&order=asc&page=1&per_page=10" | jq
```

```json
{
  "data": [
    {
      "id": 12,
      "name": "Офис открытый",
      "price": "34200.00",
      "status": "available",
      "products_count": 3,
      "products_total_price": "72300.00",
      "booked_at": null,
      "created_at": "2026-11-29 16:37:26",
      "updated_at": "2026-11-29 16:37:26"
    },
    ...
  ],
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 16,
    "total_pages": 2
  }
}

```

Состав в список не входит. Недопустимый `sort` или `per_page` больше 10:
```bash
curl -s -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
                                                "http://localhost:8080/api/v1/presets?status=available&sort=products_total_pricez&order=asc&page=1&per_page=101" | jq
```

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "details": {
      "per_page": [
        "Per page must be an integer between 1 and 10"
      ],
      "sort": [
        "Sort by must be one of the following: products_total_price, products_count"
      ]
    }
  }
}

```

`GET /presets/{id}` - пресет и товары.

```bash
curl -s -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" "http://localhost:8080/api/v1/presets/1" | jq
```

```json
{
  "id": 1,
  "name": "Гостиная старт",
  "price": "13850.00",
  "status": "available",
  "products_count": 4,
  "products_total_price": "96500.00",
  "booked_at": null,
  "created_at": "2026-11-29 16:37:26",
  "updated_at": "2026-11-29 16:37:26",
  "products": [
    {
      "id": 1,
      "preset_id": 1,
      "name": "Стол «Дуб»",
      "sale_price": "14600.00",
      "created_at": "2026-11-29 16:37:26",
      "updated_at": "2026-11-29 16:37:26"
    },
    ...
  ]
}

```

Нет записи:
```bash
curl -s -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" "http://localhost:8080/api/v1/presets/1883294238892" | jq
```

```json
{
  "error": {
    "code": "NOT_FOUND",
    "message": "Preset not found",
    "details": []
  }
}
```

`POST /presets` и `PUT /presets/{id}`

Тело: `name` (1…255), `price` (число ≥ 0), `products` - непустой массив положительных целых id. При создании каждый товар должен быть свободен. При изменении товар может быть свободен или уже входить в этот пресет. Не существующий товар или товар уже входящий в пресет  - `409`.

```bash
curl -s -w "\n%{http_code}" -X  POST \
  -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  -H "Content-Type: application/json" \
  -d '{"name":"Новый пресет","price":1000,"products":[115]}' \
  "http://localhost:8080/api/v1/presets" | jq
```
```bash
{
  "id": 22,
  "name": "Новый пресет",
  "price": "1000.00",
  "status": "available",
  "products_count": 1,
  "products_total_price": "32900.00",
  "booked_at": null,
  "created_at": "2026-11-29 17:00:51",
  "updated_at": "2026-11-29 17:00:51",
  "products": [
    {
      "id": 115,
      "preset_id": 22,
      "name": "Часы «Лён»",
      "sale_price": "32900.00",
      "created_at": "2026-11-29 16:37:26",
      "updated_at": "2026-11-29 17:00:51"
    }
  ]
}
201

```
Ответ `201` - тот же объект, что у `GET /presets/{id}`: статус `available`, пересчитанные `products_count` и `products_total_price`, массив `products`. `PUT` возвращает то же с кодом `200`.

Пустой состав или отрицательная цена - `422`:

```bash
curl  -s -w "\n%{http_code}" -X POST \
  -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  -H "Content-Type: application/json" \
  -d '{"name":"Новый пресет 3","price":-1000,"products":[]}' \
  "http://localhost:8080/api/v1/presets" |jq
```

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "details": {
      "price": [
        "Price must be positive"
      ],
      "products": [
        "Preset must have at least one product"
      ]
    }
  }
}
422
```

Товар уже в другом пресете:
```bash
curl -s -w "\n%{http_code}" -X POST \
  -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  -H "Content-Type: application/json" \
  -d '{"name":"Новый пресет","price":1000,"products":[115]}' \
  "http://localhost:8080/api/v1/presets" | jq
```

```json
{
  "error": {
    "code": "CONFLICT",
    "message": "Product 1 not found or already in a preset",
    "details": []
  }
}
409
```

`DELETE /presets/{id}` - `204` и пустое тело. Товары не удаляются, у них `preset_id` становится `NULL`. после удалениия `GET /presets/{id}` - `404`.

`POST /presets/{id}/book` - без тела. Успех `200`, объект пресета со `status: "booked"` и заполненным `booked_at` (UTC).

```bash
curl -s -w "\n%{http_code}" -X POST \
  -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  -H "Content-Type: application/json" \
  "http://localhost:8080/api/v1/presets/20/book" | jq
```

```json
{
  "id": 20,
  "name": "Спальня люкс",
  "price": "49000.00",
  "status": "booked",
  "products_count": 5,
  "products_total_price": "121300.00",
  "booked_at": "2026-11-29 17:10:49",
  "created_at": "2026-11-29 16:37:26",
  "updated_at": "2026-11-29 17:10:49",
  "products": [
    {
      "id": 104,
      "preset_id": 20,
      "name": "Шторы «Лён»",
      "sale_price": "14500.00",
      "created_at": "2026-11-29 16:37:26",
      "updated_at": "2026-11-29 16:37:26"
    },
    ...
  ]
}
200
```

Повторное бронирование и бронирование уже занятого пресета той же командой:
```json
{
  "error": {
    "code": "CONFLICT",
    "message": "Preset is already booked",
    "details": []
  }
}
409
```

Несуществующий id - `404` `Preset not found`.

### Товары

| Метод | Путь | Успех | Ошибки |
| --- | --- | --- | --- |
| `GET` | `/products` | 200 | 401, 422 |
| `GET` | `/products/{id}` | 200 | 401, 404 |
| `POST` | `/products` | 201 | 400, 401, 422 |
| `PUT` | `/products/{id}` | 200 | 400, 401, 404, 422 |
| `DELETE` | `/products/{id}` | 204 | 401, 404, 409 |

`GET /products`

Query: `page` (по умолчанию 1), `per_page` (1…100, по умолчанию 10), `unassigned` (`1` - только товары без пресета, `0` или пусто - все). Сортировка фиксирована: `id ASC`.

```bash
curl -s -w "\n%{http_code}" -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
"http://localhost:8080/api/v1/products?unassigned=1&page=1&per_page=10"|jq
```

```json
{
  "data": [
    {
      "id": 111,
      "preset_id": null,
      "name": "Банкетка «Лён»",
      "sale_price": "22200.00",
      "created_at": "2026-11-29 16:37:26",
      "updated_at": "2026-11-29 16:37:26"
    },
    ...
  ],
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 38,
    "total_pages": 4
  }
}
200

```

Если `per_page` больше 100 или `unassigned` не `0`/`1` - `422`.

```bash
curl -s -w "\n%{http_code}" -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
"http://localhost:8080/api/v1/products?unassigned=x&page=1&per_page=10"|jq
```
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Validation failed",
    "details": {
      "unassigned": [
        "Unassigned must be 0 or 1"
      ]
    }
  }
}
422

```

`GET /products/{id}` - один объект товара. Нет записи: `404`.
```bash
curl -s -w "\n%{http_code}" -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
"http://localhost:8080/api/v1/products/116"|jq
```
```json
{
  "id": 116,
  "preset_id": 23,
  "name": "Кашпо «Лён»",
  "sale_price": "2500.00",
  "created_at": "2026-11-29 16:37:26",
  "updated_at": "2026-11-29 17:07:30"
}
200
```

`POST /products` и `PUT /products/{id}`

Тело: `name` (1…255), `sale_price` (число ≥ 0). Новый товар всегда свободный. Если у товара есть пресет, `PUT` пересчитывает `products_total_price` и `products_count` этого пресета.

```bash
curl -s -w "\n%{http_code}" -X POST \
  -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  -H "Content-Type: application/json" \
  -d '{"name":"Стул","sale_price":1500.50}' \
  "http://localhost:8080/api/v1/products" | jq
```

```json
{
  "id": 151,
  "preset_id": null,
  "name": "Стул",
  "sale_price": "1500.50",
  "created_at": "2026-11-29 12:00:00",
  "updated_at": "2026-11-29 12:00:00"
}
```

`PUT` отвечает `200` тем же объектом. Пустое имя или неверный формат цены - `422`.

```bash
curl -s -w "\n%{http_code}" -X PUT \
  -H "Authorization: Bearer 9f8e7d6c5b4a3f2e1d0c9b8a7f6e5d4c3b2a1f0e9d8c7b6a" \
  -H "Content-Type: application/json" \
  -d '{"name":"Стул","sale_price":1500.50}' \
  "http://localhost:8080/api/v1/products/115" | jq
```
```json
{
  "id": 115,
  "preset_id": 22,
  "name": "Стул",
  "sale_price": "1500.50",
  "created_at": "2026-11-29 16:37:26",
  "updated_at": "2026-11-29 17:33:10"
}
200
```


`DELETE /products/{id}` - `204`. Если товар был в доступном пресете, агрегаты пресета пересчитываются. Товар из забронированного пресета:

```json
{
  "error": {
    "code": "CONFLICT",
    "message": "Cannot delete product from a booked preset",
    "details": []
  }
}
```

## Индексы и пагинация

Каталог сортирует пресеты по `products_total_price` или `products_count`, опционально фильтрует `status`.
Считать `COUNT` и `SUM` через `JOIN` на каждый такой запрос нельзя: `GROUP BY` ломает использование индекса и даёт `Using temporary` / `Using filesort`.
С точки зрения оптимизации скорости чтения выгодно денормализовать схему БД и использовать вычисляемые поля.
Оба вычисляемых поля находятся в таблице presets и обновляются в той же транзакции, что и состав или цена товара. Сортировка идёт по колонкам одной таблицы.

Индексы в [`database/initial.sql`](database/initial.sql):

| Индекс | Какой запрос закрывает |
| --- | --- |
| `PRIMARY KEY (id)` на `presets` | Primary key |
| `idx_presets_status_total_price_id (status, products_total_price, id)` | `WHERE status = ? ORDER BY products_total_price, id` |
| `idx_presets_status_count_id (status, products_count, id)` | то же для сортировки по числу товаров |
| `idx_presets_total_price_id (products_total_price, id)` | сортировка по цене без фильтра статуса |
| `idx_presets_count_id (products_count, id)` | сортировка по количеству без фильтра статуса |
| `PRIMARY KEY (id)` на `products` | список товаров `ORDER BY id` |
| `idx_products_preset_id (preset_id)` | товары пресета, `WHERE preset_id IS NULL`, пересчёт агрегатов |

Порядок колонок следует левому префиксу B-Tree. Сначала равенство (`status`), потом поле `ORDER BY`, потом `id`. Индекс, который начинается со `status`, не упорядочивает таблицу по цене, если условия по статусу нет, поэтому для каталога «все статусы» заведены отдельные индексы без `status`.

`id` включен в сортировку для стабильной сортировки при равных значениях основного поля сортировки. Иначе могут быть проблемы с повторяющимися элементами на соседних страницах.
`id` стоит в конце индекса и в `ORDER BY` с тем же направлением, что и основное поле (`ORDER BY products_total_price DESC, id DESC`).

Пагинация страничная, через `Phalcon\Paginator\Adapter\Model`: `LIMIT per_page OFFSET (page - 1) * per_page` и отдельный подсчёт `total` для `total_pages`, основной критерий выбора - использование готового компонента фреймворка.


## Защита от одновременного бронирования

Бронирование не делает `SELECT` статуса и следующий за ним `UPDATE`. Между двумя такими запросами второй клиент успел бы прочитать `available` и тоже записать `booked`.

Вместо этого один условный `UPDATE`:

```sql
UPDATE presets
SET status = 'booked',
    booked_at = UTC_TIMESTAMP(),
    updated_at = UTC_TIMESTAMP()
WHERE id = :id
  AND status = 'available';
```

InnoDB берёт X-lock строки по первичному ключу. Первый запрос меняет `available` на `booked`, `affectedRows = 1`, API отвечает `200`. Второй ждёт эту блокировку, после неё условие `status = 'available'` уже ложно, `affectedRows = 0`. Тогда сервис читает строку: нет записи - `404`, статус уже `booked` - `409`.

Блокируется одна строка одним оператором, взаимной блокировки на этом пути нет.

Состав пресета защищён отдельно. Создание и изменение пресета идут в транзакции: id товаров сортируются, строки читаются с `FOR UPDATE`, входящий в другой пресет или отсутствующий товар даёт откат транзакции и `409`.


## Допущения

Задание оставляло несколько мест, которые можно было прочитать по-разному. В коде принято следующее.

- Роли «клиент» и «менеджер» разделены только экранами. Механизма авторизации нет, аутентификация через общий, фиксированный, токен.
- У пресета при создании и изменении обязан быть хотя бы один товар, иначе `422`. Удаление последнего товара из доступного пресета не запрещено: пресет остаётся с нулевыми агрегатами. Запрещено только удаление товара из пресета в статусе `booked`.
- Забронированный пресет можно переименовать, изменить цену и сменить набор продуктов. Нельзя только забронировать его ещё раз и случайно удалить привязанный к нему товар.
- Удаление пресета разрешено в любом статусе. Товары остаются и становятся свободными.
- Одна сущность возвращается объектом без обёртки `data`. Обёртка `{data, meta}` есть только у списков.
- Для товаров в форме редактирования пресета `per_page` - 1000, чтобы не грузить все непривязанные товары. Каталог пресетов по-прежнему не больше 10 на страницу.
- Цена пресета не вычисляется из товаров и не обязана с ними совпадать.
- Связь «товар - не больше одного пресета» сделана nullable-внешним ключом `products.preset_id`, а не таблицей связей.
- Схема и демо-данные - один файл. Повторный импорт стирает текущие строки. Большой набор для проверки производительности - отдельная команда `docker compose exec php php bin/seed-bulk.php --presets=10000`.

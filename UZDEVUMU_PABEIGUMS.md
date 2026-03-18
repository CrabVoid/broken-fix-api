# Prakses Pieteikumu Pārvaldības Sistēma - Uzdevumu Pabeigšana

## Uzdevums 3 - Aplikācijas Līmeņa Transakcija ✅

Jau bija pabeigts ApplicationService klasē ar pilnu implementāciju:

### Izveidota transakcija ar trim pārbaudēm:

1. **a) Lietotāja validācija**
   - Pārbaudīt, vai lietotājs eksistē datubāzē
   - Pārbaudīt, vai lietotājam ir piesaistīta grupa

2. **b) Prakses validācija**
   - Pārbaudīt, vai prakse eksistē
   - Pārbaudīt vai praksei ir aktīvs pieteikšanās periods

3. **c) Pieteikšanās kārtīguma validācija**
   - Pārbaudīt, vai lietotāja grupa ir piesaistīta praksei
   - Pārbaudīt vai periods ir aktīvs
   - Pārbaudīt, vai lietotājs jau nav pieteicies šai praksei

**Koods**: [app/Services/ApplicationService.php](app/Services/ApplicationService.php#L1-L96)

---

## Uzdevums 4 - Datubāzes Procedūra ✅

### Izveidota datubāzes procedūra: `create_application_proc`

**Migrācija**: [database/migrations/2026_03_11_090000_create_create_application_procedure.php](database/migrations/2026_03_11_090000_create_create_application_procedure.php)

#### Procedūras parametri:
```sql
IN user_id INT                    -- Lietotāja ID
IN internship_id INT             -- Prakses ID
IN motivation_letter TEXT        -- Motivācijas vēstule (opcija)
OUT result_id INT                -- Izveidotā pieteikuma ID (NULL kļūdas gadījumā)
OUT error_message VARCHAR(255)   -- Kļūdas ziņa (NULL ja veiksmīgi)
```

#### Procedūras loģika:
- Sāk transakciju (`START TRANSACTION`)
- Validē visus 3 kritērijus (kā Task 3)
- Ja kļūda - ROLLBACK un atgriež kļūdas ziņu
- Ja viss OK - Izveido pieteikumu un COMMIT
- Atgriež LAST_INSERT_ID() kā result_id

### Controllers metode:
**Klase**: [app/Http/Controllers/ApplicationController.php](app/Http/Controllers/ApplicationController.php#L28-L70)
**Metode**: `storeUsingProcedure()`

### API Maršruts:
```php
POST /api/applications/procedure
```

---

## Testēšana

### 1. Task 3 - Aplikācijas Endpoint

**Endpoint**: `POST /api/applications`

**Piemērs - CURL**:
```bash
curl -X POST http://localhost:8001/api/applications \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 1,
    "internship_id": 1,
    "motivation_letter": "Esmu ļoti ieinteresēts šajā praksē!"
  }'
```

**Atbilde (Veiksmīgi)**:
```json
{
  "message": "Pieteikums veiksmīgi izveidots",
  "data": {
    "id": 1,
    "users_id": 1,
    "group_id": 1,
    "internships_id": 1,
    "motivation_letter": "Esmu ļoti ieinteresēts šajā praksē!",
    "user": {...},
    "internship": {...},
    "group": {...}
  }
}
```

---

### 2. Task 4 - Procedūras Endpoint

**Endpoint**: `POST /api/applications/procedure`

**Piemērs - CURL**:
```bash
curl -X POST http://localhost:8001/api/applications/procedure \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 3,
    "internship_id": 1,
    "motivation_letter": "Pieteikums izmantojot datubāzes procedūru"
  }'
```

**Atbilde (Veiksmīgi)**:
```json
{
  "message": "Pieteikums veiksmīgi izveidots (izmantojot datubāzes procedūru)",
  "data": {
    "id": 3,
    "users_id": 3,
    "group_id": 1,
    "internships_id": 1,
    "motivation_letter": "Pieteikums izmantojot datubāzes procedūru",
    "user": {...},
    "internship": {...},
    "group": {...}
  }
}
```

---

## Validācijas Pārbaudes - Testēti Gadījumi ✅

### Test 1: Lietotājs neeksistē
```bash
curl -X POST http://localhost:8001/api/applications \
  -H "Content-Type: application/json" \
  -d '{"user_id": 999, "internship_id": 1}'
```
**Rezultāts**: Request validācija neļauj šādu pieteikumu

### Test 2: Lietotāja grupa nav piesaistīta praksei
```bash
curl -X POST http://localhost:8001/api/applications/procedure \
  -H "Content-Type: application/json" \
  -d '{"user_id": 35, "internship_id": 1}'
```
**Rezultāts**:
```json
{
  "message": "Kļūda izveidojot pieteikumu",
  "error": "Lietotājam nav atļauts pieteikties šajā praksē - grupa nav piesaistīta"
}
```

### Test 3: Lietotājs jau ir pieteicies
```bash
curl -X POST http://localhost:8001/api/applications/procedure \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "internship_id": 1}'
```
**Rezultāts**:
```json
{
  "message": "Kļūda izveidojot pieteikumu",
  "error": "Lietotājs jau ir pieteicies šai praksei."
}
```

---

## Postman Collection Piemērs

```json
{
  "info": {
    "name": "Internship Applications API",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Create Application (Transaction)",
      "request": {
        "method": "POST",
        "header": [
          {
            "key": "Content-Type",
            "value": "application/json"
          }
        ],
        "body": {
          "mode": "raw",
          "raw": "{\n  \"user_id\": 1,\n  \"internship_id\": 1,\n  \"motivation_letter\": \"Esmu ļoti ieinteresēts šajā praksē!\"\n}"
        },
        "url": {
          "raw": "http://localhost:8001/api/applications",
          "protocol": "http",
          "host": ["localhost"],
          "port": "8001",
          "path": ["api", "applications"]
        }
      }
    },
    {
      "name": "Create Application (Procedure)",
      "request": {
        "method": "POST",
        "header": [
          {
            "key": "Content-Type",
            "value": "application/json"
          }
        ],
        "body": {
          "mode": "raw",
          "raw": "{\n  \"user_id\": 3,\n  \"internship_id\": 1,\n  \"motivation_letter\": \"Pieteikums izmantojot datubāzes procedūru\"\n}"
        },
        "url": {
          "raw": "http://localhost:8001/api/applications/procedure",
          "protocol": "http",
          "host": ["localhost"],
          "port": "8001",
          "path": ["api", "applications", "procedure"]
        }
      }
    }
  ]
}
```

---

## Migrācija un Versiju Kontrole ✅

Procedūra ir saglabāta migrācijas failā:
- Migrācija: `2026_03_11_090000_create_create_application_procedure.php`
- Procedūra tiek izveidota `up()` metodē
- Procedūra tiek dzēsta `down()` metodē (iespējams reversēt)

**Palaist migrāciju:**
```bash
php artisan migrate
```

**Reversēt migrāciju:**
```bash
php artisan migrate:rollback
```

---

## Testas Vidē Pieejamie Dati

**Lietotāji**: 
- ID 1-17: Grupa PT2024 (ID 1)
- ID 18-34: Grupa PT2023 (ID 2)
- ID 35-50: Grupa PT2022 (ID 3)

**Prakses**:
1. Database Technology
2. Web Development
3. Mobile App Development
4. Cloud Computing
5. Artificial Intelligence

**Aktīvās Prakses (tūlītējas)**:
- PT2024 grupa: Database Technology (praksei 1) - Aktīva līdz aprīlim
- PT2023 grupa: Mobile App Development (praksei 3) un Cloud Computing (praksei 4)
- PT2022 grupa: Web Development (praksei 2)

---

## Kopsavilkums ✅

- ✅ Task 3: **Aplikācijas Transakcija** - Jau implementēta ApplicationService
- ✅ Task 4: **Datubāzes Procedūra** - Izveidota un integrēta
- ✅ **Migrācija** - Procedūra kontrolēta caur migrāciju
- ✅ **API Maršruts** - Abi endpointi ir pieejami
- ✅ **Testēšana** - Abi endpointi darbojas un validēšana ir funkcionāla

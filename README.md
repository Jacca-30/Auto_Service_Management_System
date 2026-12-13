# Individualaus autoserviso valdymo sistema (IAVS)

IAVS – internetinė sistema, skirta individualių mechanikų ir nedidelių autoservisų veiklai valdyti. Sistema palaiko kelis nepriklausomus autoservisus, kurių duomenys atskiriami pagal `tenant_id`.

## Funkcionalumas

- Klientų ir automobilių valdymas.
- Vieša remonto užklausos forma, neleidžianti perrašyti esamų klientų kontaktinių duomenų.
- Remonto užsakymų, diagnostikos ir sąmatų valdymas.
- Sąmatų siuntimas klientui ir jų patvirtinimas arba atmetimas.
- Inventoriaus ir atsargų judėjimo valdymas.
- Individualūs autoservisų valandiniai įkainiai ir antkainiai.
- Administratoriaus ir darbuotojo rolės.
- Remonto užsakymų API.

## Technologijos

PHP, Laravel, Blade, Tailwind CSS, JavaScript, MariaDB, Laravel Sanctum, Pest, Docker ir Docker Compose.

## 1. Pradinis paruošimas

Reikalingi Git, Docker ir Docker Compose (Windows aplinkoje galima naudoti Docker Desktop). Atskirai diegti PHP, Composer, Node.js ar MariaDB nereikia.

Nuklonuokite repozitoriją ir terminale atidarykite projekto katalogą.

### 1.1. Aplinkos konfigūracija

Windows PowerShell:

```powershell
Copy-Item .env.docker.example .env.docker
```

Linux / macOS:

```bash
cp .env.docker.example .env.docker
```

### 1.2. Aplikacijos image sukūrimas

```bash
docker compose --env-file .env.docker build
```

Pirmasis build gali užtrukti kelias minutes ar ilgiau, nes diegiamos priklausomybės ir kompiliuojami frontend failai.

### 1.3. Aplikacijos rakto generavimas

```bash
docker compose --env-file .env.docker run --rm --no-deps app php artisan key:generate --show
```

Gautą raktą (įskaitant `base64:` prefiksą) įrašykite į `.env.docker` failo `APP_KEY` kintamąjį.

### 1.4. Duomenų bazės paruošimas

```bash
docker compose --env-file .env.docker run --rm app php artisan migrate --seed
```

Migracijos sukuria duomenų bazės lenteles, o seederiai – demonstracinius duomenis. SQL failo importuoti nereikia. Šį veiksmą atlikite pradinio paruošimo metu.

## 2. Sistemos paleidimas

Po pradinio paruošimo sistema paleidžiama viena komanda:

```bash
docker compose --env-file .env.docker up -d
```

Sistema pasiekiama adresu http://localhost:8080 (jeigu `compose.yaml` naudojamas 8080 prievadas). `APP_URL` reikšmė `.env.docker` faile turi atitikti šį adresą.

Sistemos sustabdymas:

```bash
docker compose --env-file .env.docker down
```

Duomenų bazės duomenys išsaugomi `db_data` volume. Komanda `down -v` papildomai pašalina volume ir ištrina duomenų bazės duomenis.

## 3. Demonstracinės paskyros

| Autoservisas | Rolė | El. paštas | Slaptažodis |
|---|---|---|---|
| Vilnius | Administratorius | admin1@example.com | VilniusAdmin#2026 |
| Vilnius | Darbuotojas | employee1@example.com | VilniusEmployee#2026 |
| Kaunas | Administratorius | admin2@example.com | KaunasAdmin#2026 |
| Kaunas | Darbuotojas | employee2@example.com | KaunasEmployee#2026 |

Paskyros skirtos tik vietinei demonstracinei aplinkai.

Viešos remonto užklausos formos:

- `/request/autoservisas-vilnius`
- `/request/autoservisas-kaunas`

## 4. Docker konfigūracija

`Dockerfile` aprašo aplikacijos image kūrimą, įskaitant PHP priklausomybes ir frontend kompiliavimą. `compose.yaml` aprašo du servisus:

- `app` – Laravel aplikacija su Apache ir PHP.
- `db` – MariaDB duomenų bazė.

Aplikacijos aplinkos kintamieji perduodami naudojant `env_file`, o MariaDB konfigūracija – naudojant `environment`. Compose parametrų reikšmės gaunamos iš `.env.docker`, nurodyto su `--env-file`. Aplikacija pasiekia duomenų bazę vidiniame Docker tinkle adresu `db`.

## 5. Elektroninio pašto konfigūracija

### Demonstracinis režimas

Pagal nutylėjimą naudojamas `MAIL_MAILER=log`. Laiškai nėra pristatomi į gavėjo pašto dėžutę – jų turinys įrašomas į Laravel žurnalą.

Išsiuntus sąmatą, žurnalą galima peržiūrėti komanda:

```bash
docker compose --env-file .env.docker exec app tail -n 150 storage/logs/laravel.log
```

Laiško turinyje pateikiama sąmatos atsakymo nuoroda, kurią galima atidaryti naršyklėje.

### Gmail SMTP režimas

Norint siųsti tikrus laiškus, `.env.docker` faile nustatoma:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-account@gmail.com
MAIL_PASSWORD="your-app-password"
MAIL_FROM_ADDRESS=your-account@gmail.com
MAIL_FROM_NAME=IAVS
```

Reikalinga Gmail paskyra su įjungtu dviejų žingsnių patvirtinimu ir aplikacijos slaptažodžiu (App Password). Tikri prisijungimo duomenys į repozitoriją nekeliami.

Pakeitus konfigūraciją, aplikacijos konteineris sukuriamas iš naujo:

```bash
docker compose --env-file .env.docker up -d --force-recreate app
```

## 6. Automatiniai testai

Paleidus sistemą, visus testus galima vykdyti komanda:

```bash
docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e MAIL_MAILER=array app php artisan test
```

Testams naudojama atskira SQLite duomenų bazė operatyviojoje atmintyje, todėl testai neturi keisti demonstracinės MariaDB duomenų bazės.

### Kokybės atributo – saugumo – patikrinimas

Tikslas: vieno autoserviso darbuotojas negali peržiūrėti ar pakeisti kito autoserviso remonto užsakymo.

```bash
docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e MAIL_MAILER=array app php artisan test --filter=TenantIsolationTest
```

Išsamūs sėkmės kriterijai, bandymo sąlygos ir faktiniai rezultatai pateikiami [kokybės atributo patikrinimo dokumente](docs/quality-attribute.md).

Papildomai tikrinama, kad viešojoje remonto užklausos formoje nebūtų perrašomi esamų klientų kontaktiniai duomenys. Ši apsauga nepakeičia kliento tapatybės patvirtinimo.

```bash
docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e MAIL_MAILER=array app php artisan test --filter=PublicRepairRequestTest
```

## 7. API naudojimas

API autentifikacijai naudojamas Laravel Sanctum. Užklausoje perduodamas Bearer token.

| Metodas | Adresas | Paskirtis |
|---|---|---|
| GET | `/api/repair-orders` | Savo autoserviso užsakymų sąrašas |
| GET | `/api/repair-orders/{id}` | Konkretaus savo autoserviso užsakymo duomenys |

Demonstracinio token sukūrimas:

```bash
docker compose --env-file .env.docker exec app php artisan tinker
```

```php
$user = App\Models\User::where('email', 'employee1@example.com')->firstOrFail();
$user->createToken('demo-api')->plainTextToken;
```

Nukopijuokite gautą token ir išeikite iš Tinker komanda `exit`.

Užklausos pavyzdys (PowerShell):

```powershell
$token = "CIA_IRASYKITE_TOKEN"
curl.exe -i -H "Accept: application/json" -H "Authorization: Bearer $token" http://localhost:8080/api/repair-orders
```

Be galiojančio token grąžinamas HTTP 401. Užklausa su kito autoserviso užsakymo ID grąžina HTTP 404. Kiekviena užklausa autentifikuojama pagal joje pateiktą token, o naudotojo ir užsakymų duomenys gaunami iš duomenų bazės. API nepriklauso nuo ankstesnės užklausos būsenos serverio proceso atmintyje.

## 8. Architektūros dokumentacija

- [III etapo architektūros dokumentas](docs/architecture.pdf)
- [Kokybės atributo patikrinimo rezultatai](docs/quality-attribute.md)
- [Saugumo atributo testai](tests/Feature/TenantIsolationTest.php)
- [Rolių ir nustatymų testai](tests/Feature/TenantSettingsTest.php)
- [Kainodaros testai](tests/Feature/EstimateServiceTest.php)
- [API testai](tests/Feature/RepairOrderApiTest.php)

Architektūros dokumente pateikiama sistemos sandara, projektavimo sprendimai, kokybės atributo patikrinimo apibendrinimas, SaaS veikimas, pokyčiai nuo I etapo ir AI panaudojimas.

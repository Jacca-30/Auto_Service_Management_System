# Architektūros dokumentas

**Projektas:** Individualaus autoserviso valdymo sistema (IAVS).

Sistema skirta individualiems mechanikams ir mažiems autoservisams. Ji padeda registruoti klientus ir automobilius, priimti remonto užklausas, atlikti diagnostiką, sudaryti bei derinti sąmatas, valdyti remonto užsakymus ir sandėlio atsargas. Keli nepriklausomi autoservisai naudojasi ta pačia sistema, tačiau jų duomenys atskiriami pagal `tenant_id`.

## Projektavimas galutinėje sistemoje

**Naudotojo veiksmas.** Autoserviso darbuotojas, atlikęs užsakymo diagnostiką, sudaro remonto sąmatą. Jis įveda darbų ir detalių pozicijas, kiekius, pasirenka sandėlio prekes. Serveris pritaiko konkretaus autoserviso valandinį įkainį darbams ir antkainį sandėlio prekėms. Rezultatas – išsaugota aktuali sąmatos versija su apskaičiuota bendra suma, kurią vėliau galima pateikti klientui patvirtinti.

### Sistemos schema

```mermaid
flowchart TD
    U["Autoserviso darbuotojas"] -->|"Poz., kiekiai, ID"| V["Blade sąsaja"]

    subgraph APP["Laravel aplikacija"]
        V -->|"POST"| R["WEB maršrutai ir middleware"]
        R -->|"Auth"| F["StoreEstimateRequest"]
        F -->|"Valid. duomenys"| C["EstimateController"]
        C -->|"Užsak., poz."| S["EstimateService"]

        S -->|"Užklausos"| M["Eloquent modeliai"]
        M -->|"Įkainiai, kainos"| S
        S -->|"Suma, vers., poz."| M

        S -->|"Sąmata"| C
        C -->|"Redirect"| V
    end

    M <-->|"SQL"| DB[("MariaDB")]
    V -->|"Rezultatas"| U
```

Ištisinės rodyklės nuo darbuotojo iki duomenų bazės ir atgal rodo pagrindinio scenarijaus duomenų kelią. API, viešoji forma ir paštas yra kitos sistemos sąveikos; sąmatos sukūrimas savaime nesiunčia laiško.

| Komponentas schemoje | Atsakomybė šiame scenarijuje | Vieta galutiniame kode |
| --- | --- | --- |
| Blade sąsaja | Surenka pozicijas ir kiekius, pateikia preliminarų kainos skaičiavimą. | [estimates/create.blade.php](../resources/views/estimates/create.blade.php) |
| WEB maršrutai ir middleware | Nukreipia užklausą, tikrina autentifikaciją ir rolę. | [web.php](../routes/web.php), [EnsureUserHasRole](../app/Http/Middleware/EnsureUserHasRole.php) |
| Form Request | Tikrina įvesties struktūrą, tipus, kiekius ir kainų laukus. | [StoreEstimateRequest](../app/Http/Requests/StoreEstimateRequest.php) |
| Controller | Suranda užsakymą prisijungusio naudotojo autoserviso ribose, iškviečia paslaugą ir grąžina HTTP atsakymą. | [EstimateController::store](../app/Http/Controllers/EstimateController.php) |
| Service Layer | Tikrina užsakymo būseną, taiko kainodarą, skaičiuoja sumas, valdo sąmatos versijas ir transakciją. | [EstimateService::create, prepareEstimateItems, calculateLineTotal, calculateEstimateTotal](../app/Services/EstimateService.php) |
| Eloquent modeliai | Skaito nustatymus ir prekes, išsaugo sąmatą bei jos pozicijas. | [Tenant](../app/Models/Tenant.php), [RepairOrder](../app/Models/RepairOrder.php), [InventoryItem](../app/Models/InventoryItem.php), [Estimate](../app/Models/Estimate.php), [EstimateItem](../app/Models/EstimateItem.php) |
| MariaDB | Saugo autoservisų nustatymus, užsakymus, sąmatų versijas ir pozicijas. | [Migracijos](../database/migrations), [compose.yaml](../compose.yaml) |

**Pasirinkimas ir jo pagrindimas.** Verslo logika atskirta nuo HTTP užklausų apdorojimo taikant Service Layer. `EstimateController` atsakingas už užklausos apdorojimą, o `EstimateService` – už sąmatos sudarymo taisykles. Tai padeda laikytis vienos atsakomybės principo (SRP): pakeitus kainodarą nereikia perrašyti HTTP užklausos apdorojimo. Paslauga perduodama per Laravel priklausomybių injekciją. Eloquent modeliai naudojami duomenims skaityti ir išsaugoti; papildomas Repository sluoksnis nenaudojamas, nes šiam projektui pakanka ORM užklausų ir paslaugų sluoksnio.

`prepareEstimateItems` gauna autoserviso nustatymus pagal užsakymo priklausomybę. Darbo pozicijos vieneto kaina nustatoma pagal `hourly_rate`, sandėlio prekės – pagal `purchase_price × (1 + markup_percentage / 100)`. Rankiniu būdu įvestoms ne sandėlio detalių ir medžiagų pozicijoms paliekama įvesta kaina. Serveris pats perskaičiuoja kainas ir nepasitiki naršyklėje apskaičiuotomis sumomis. Pavyzdžiui, dvi darbo valandos po 40 EUR ir viena 40 EUR pirkimo kainos detalė su 25 % antkainiu sudaro 130 EUR.

Sąmatos kūrimas vykdomas duomenų bazės transakcijoje. Užsakymo įrašas užrakinamas naudojant `lockForUpdate`, tikrinama būsena ir diagnostikos buvimas, ankstesnė aktuali sąmata nuvertinama, išsaugoma nauja versija ir jos pozicijos. Klaidos atveju transakcijos pakeitimai atšaukiami. Išsaugotos pozicijų kainos leidžia išlaikyti ankstesnių sąmatų sumas pakeitus autoserviso nustatymus.

**Nedidelis pakeitimas ir testas.** Jeigu antkainis turėtų būti taikomas tik detalėms, bet ne medžiagoms, keisčiau `EstimateService::prepareEstimateItems` kainos apskaičiavimo sąlygą. Testo įvestis: sandėlio detalė ir medžiaga, kurių kiekvienos pirkimo kaina 40 EUR, kiekis 1, antkainis 25 %. Po pakeitimo detalės kaina turėtų būti 50 EUR, medžiagos – 40 EUR, bendra suma – 90 EUR. Šis pakeitimas yra hipotetinis, neįgyvendintas.

[EstimateServiceTest](../tests/Feature/EstimateServiceTest.php) tikrina sąmatos sudarymą, versijų keitimą, diagnostikos reikalavimą, skirtingų autoservisų kainodarą ir ankstesnės sąmatos kainų išsaugojimą. [RepairOrderServiceTest](../tests/Feature/RepairOrderServiceTest.php) tikrina užsakymų būsenų keitimą ir užbaigimą. Šie testai padeda patikrinti, kad pagrindinis modulis tebeveikia.

## Pagrindinis kokybės atributas

**Atributas ir įgyvendintas sprendimas.** Saugumas. I etapo tikslas – autoserviso A darbuotojas negali peržiūrėti ar pakeisti autoserviso B užsakymo, o neleistino veiksmo atveju duomenys lieka nepakeisti. Tikslas nekeičiamas. Užsakymams taikomas `forTenant` apribojimas ir `RepairOrderPolicy`, klientams bei sandėlio įrašams – `TenantScope`. Prieigos patikros vykdomos serveryje. Papildomai viešoji forma neperrašo esamo kliento kontaktų.

**Pakartojamas bandymas.** Testai sukuria du autoservisus, jų naudotojus ir užsakymus izoliuotoje SQLite atminties duomenų bazėje. Bandymo sąlygos, komandos ir išsamūs rezultatai pateikti [kokybės atributo dokumente](quality-attribute.md). Testų kodas: [TenantIsolationTest](../tests/Feature/TenantIsolationTest.php).

| Sėkmės kriterijus | Faktinis rezultatas | Išvada ir įrodymas |
| --- | --- | --- |
| A darbuotojas gali peržiūrėti savo užsakymą. | HTTP 200 | Atitiko, teigiamas GET testas. |
| A darbuotojas negali peržiūrėti B užsakymo. | HTTP 404 | Atitiko, neigiamas GET testas. |
| A darbuotojas gali priimti savo laukiančią užklausą. | HTTP 302, būsena `accepted`. | Atitiko, teigiamas PATCH testas. |
| A darbuotojas negali priimti B užsakymo. | HTTP 404, būsena liko `pending`. | Atitiko, neigiamas PATCH testas. |

Rezultatai remiasi anksčiau sėkmingai vykdytais testais. Saugumo tikslas pasiektas patikrintiems skaitymo ir keitimo scenarijams. Užsakymų šalinimo maršrutas nenumatytas; atskiras HTTP šalinimo testas neatliktas.

## SaaS veikimas ir paleidimas

**Prisijungimas ir klientų izoliacija.** Naudotojas autentifikuojamas Laravel autentifikacijos mechanizmu. Jo `tenant_id` gaunamas iš autentifikuoto naudotojo, ne iš formos. [RepairOrderController](../app/Http/Controllers/RepairOrderController.php) metodai `show` ir `accept` užsakymo ieško naudojant `forTenant` ir tikrina [RepairOrderPolicy](../app/Policies/RepairOrderPolicy.php). Pakeitus A darbuotojo užklausos ID į B užsakymo ID, skaitymo ir keitimo testuose gautas HTTP 404, o B užsakymo būsena liko nepakeista. [TenantScope](../app/Models/Scopes/TenantScope.php) papildomai riboja modelių, kuriems jis priskirtas, užklausas; nesant autoserviso konteksto grąžinamas tuščias rezultatas.

**Rolės.** Administratorius gali peržiūrėti ir keisti autoserviso kainodaros nustatymus, darbuotojas – negali. `routes/web.php` nustatymų maršrutams priskirtas `role:admin` middleware. [EnsureUserHasRole](../app/Http/Middleware/EnsureUserHasRole.php) tikrina autentifikuoto naudotojo rolę, [TenantSettingsController](../app/Http/Controllers/TenantSettingsController.php) keičia tik jo autoserviso nustatymus. [TenantSettingsTest](../tests/Feature/TenantSettingsTest.php) patikrinta: administratoriaus GET – 200, PATCH – nukreipimas ir išsaugoti nustatymai; darbuotojo GET ir PATCH – 403, nustatymai nepakeisti.

**Kliento konfigūracija.** Kiekvienas autoservisas turi savo `hourly_rate` ir `markup_percentage` reikšmes. [EstimateServiceTest](../tests/Feature/EstimateServiceTest.php) skirtingų autoservisų kainodaros bandyme naudojamos vienodos pozicijos: dvi darbo valandos ir viena 40 EUR pirkimo kainos detalė.

| Autoservisas | Valandinis įkainis | Antkainis | Sąmatos suma |
| --- | ---: | ---: | ---: |
| A | 40 EUR | 25 % | 130 EUR |
| B | 60 EUR | 50 % | 180 EUR |

Atskirame teste pakeitus valandinį įkainį nuo 40 iki 70 EUR, naujos dviejų valandų sąmatos suma pasikeitė nuo 80 iki 140 EUR, o ankstesnės sąmatos suma liko 80 EUR. Šie bandymai įrodo skirtingų nustatymų taikymą ir kainų istorijos išsaugojimą. Tačiau vienas bendras A/B bandymas, kuriame pakeičiamas tik A nustatymas ir pakartotinai patikrinamas B rezultatas, dar nepatvirtintas. Gynimui numatytas toks bandymas: pakeitus A valandinį įkainį iki 70 EUR, su tomis pačiomis pozicijomis tikimasi A sumos 190 EUR, B – nepakitusios 180 EUR.

**API užklausa.** Pavyzdys – `GET /api/repair-orders` su `Authorization: Bearer <token>` ir `Accept: application/json`. [routes/api.php](../routes/api.php) naudoja `auth:sanctum` bei rolės middleware. Sanctum pagal pateiktą raktą nustato naudotoją, o [Api/RepairOrderController::index](../app/Http/Controllers/Api/RepairOrderController.php) iš jo gauna `tenant_id`, apriboja užsakymų užklausą ir grąžina JSON. Raktas tikrinamas naudojant duomenų bazėje saugomą jo maišą; užsakymų duomenys taip pat gaunami iš DB. Kiekviena užklausa pateikia autentifikacijai reikalingą raktą, todėl ją gali aptarnauti kitas procesas, turintis prieigą prie tos pačios DB ir konfigūracijos. Ankstesnės užklausos duomenų proceso atmintyje nereikia. Tai API savybė, o ne teiginys, kad WEB sąsaja nenaudoja sesijų. [RepairOrderApiTest](../tests/Feature/RepairOrderApiTest.php) tikrina netinkamą arba nepateiktą raktą (401), savo duomenų skaitymą ir svetimo užsakymo atmetimą (404).

**Vietinis paleidimas.** Po [README](../README.md) aprašyto vienkartinio paruošimo sistema paleidžiama komanda:

```bash
docker compose --env-file .env.docker up -d
```

[Dockerfile](../Dockerfile) pirmame etape su Node.js sukompiliuoja frontend failus, antrame sukuria PHP ir Apache aplikacijos atvaizdą. [compose.yaml](../compose.yaml) aprašo aplikacijos ir MariaDB konteinerius. `env_file` perduoda `.env.docker` reikšmes aplikacijai, o `--env-file` leidžia Compose panaudoti reikšmes DB konteinerio konfigūracijoje. DB pasiekiama vidiniu tinklu adresu `db`. MariaDB duomenys išsaugomi vardiniame `db_data` tome. `.env.docker.example` yra viešas konfigūracijos šablonas, o realus `.env.docker` nekeliamas į GitHub. Pašto režimas gali būti `log` arba SMTP. Pradinis paruošimas apima atvaizdo sukūrimą, aplikacijos rakto generavimą, migracijas ir demonstracinių duomenų įrašymą.

## Architektūros dokumentas ir AI

### Kas pasikeitė nuo I etapo ir kodėl

**Pradinis projektas.** I etapo dokumentas „Individualaus Autoserviso Valdymo Sistema“, 2–5 skyriai (apimtis, pagrindinis modulis, kokybės atributas ir pradinė sistemos struktūra).

| I etapo planas | Galutinis sprendimas | Pakeitimo priežastis ir pasekmė |
| --- | --- | --- |
| Remonto užsakymų valdymas ir sąmatų sudarymas kaip pagrindinės funkcijos. | Išlaikytos pagrindinės funkcijos; Laravel MVC struktūra papildyta Service Layer ir Form Request klasėmis, naudojami Eloquent modeliai. | Verslo taisyklės atskirtos nuo HTTP užklausų apdorojimo ir įvesties validacijos. Sąmatų bei užsakymų logiką galima tikrinti paslaugų testais. |
| Bendra duomenų bazė, autoservisų duomenų izoliavimas pagal `tenant_id`, Laravel autentifikacija ir autorizacija. | Išlaikytas bendros DB modelis; naudojami `TenantScope`, `forTenant`, `RepairOrderPolicy` ir rolių middleware. | Konkretizuotas pradinis saugumo sprendimas. HTTP testai patvirtino, kad svetimo autoserviso užsakymo skaitymas ir keitimas atmetami. Administratorius ir darbuotojas turi skirtingas kainodaros nustatymų valdymo teises. |
| Sąmatų skaičiavimas pagal darbų, detalių ir medžiagų kainas; aktualios versijos patvirtinimas. | Pridėti individualūs autoserviso valandinio įkainio ir antkainio nustatymai. Išlaikytas sąmatų versijavimas ir ankstesnio patvirtinimo panaikinimas. | Skirtingi autoservisai gali taikyti savo kainodarą. Sąmatos pozicijose išsaugotos kainos nekinta pakeitus nustatymus. |
| Klientui atsisakius remonto, užsakymas uždaromas. | Atmetus sąmatą, užsakymas grąžinamas į diagnostikos būseną; darbuotojas gali sudaryti naują sąmatą arba atšaukti užsakymą. | Atskirtas konkrečios sąmatos atmetimas nuo viso remonto atsisakymo, kad būtų galima tęsti kainos derinimą. |
| Viešoji remonto užklausos forma be kliento paskyros. | Išlaikytas viešosios formos scenarijus; esamo kliento kontaktiniai duomenys neperrašomi. | Mažinama rizika, kad neautentifikuotas asmuo pakeis esamo kliento kontaktus. |
| PHP, Laravel, Blade, HTML, CSS, JavaScript ir Bootstrap. | Išlaikytos pagrindinės technologijos; sąsajoje naudojamas Tailwind CSS, frontend failai kompiliuojami su Vite. | Sąsajos realizacija pritaikyta pasirinktam Laravel projekto įrankių rinkiniui. |
| MySQL reliacinė duomenų bazė. | Naudojama MariaDB, Laravel jungiasi per `mysql` tvarkyklę. | Išlaikytas reliacinis duomenų modelis; MariaDB naudojama ir konteinerizuotoje aplinkoje. |
| Laravel aplikacija ir duomenų bazė; konteinerizavimas I etape nebuvo detalizuotas. | Pridėti Dockerfile, Docker Compose ir aplinkos kintamųjų konfigūracija. | III etape siekta pakartojamo vietinio paleidimo, nepriklausomo nuo kompiuteryje įdiegtos PHP ir DB aplinkos. |
| WEB sąsaja; atskiras sistemos API I etape nebuvo numatytas. | Pridėtas remonto užsakymų skaitymo API su Laravel Sanctum. | III etapo sprendimas leidžia autentifikuoti kiekvieną API užklausą atskirai ir apriboti duomenis pagal autoservisą. |

I etapo saugumo atributas ir jo sėkmės kriterijus nepakeisti: autoserviso A darbuotojas negali peržiūrėti ar pakeisti autoserviso B užsakymo, o neleistinos prieigos atveju duomenys lieka nepakeisti. Rezultatai pateikti [kokybės atributo dokumente](quality-attribute.md). Pradinis bendros duomenų bazės ir autoservisų izoliavimo sprendimas išlaikytas. Vienoje sistemoje aptarnaujami keli nepriklausomi autoservisai, tačiau kelių autoservisų valdymas viena paskyra, kaip ir I etape, nepatenka į projekto apimtį.

### AI panaudojimas

Kuriant projektą naudotas ChatGPT: architektūros aptarimui, kodo ir testų generavimui bei taisymui, Docker konfigūracijos parengimui, klaidų analizei ir dokumentacijos rengimui. AI pasiūlymai buvo naudojami kaip pagalba, o ne kaip savaime patikrinti rezultatai.

| Įrankis ir užduotis | Kas sugeneruota ir panaudota | Ką atmetėte ar perrašėte ir kodėl | Kaip patikrinote |
| --- | --- | --- | --- |
| ChatGPT – architektūra ir refaktorizavimas | Service Layer struktūros, priklausomybių injekcijos ir Form Request pasiūlymai. | Atskiro Repository sluoksnio atsisakyta, nes Eloquent ir paslaugų sluoksnis pakankami. | Kodo peržiūra, pagrindinių modulių testai. |
| ChatGPT – saugumas ir testai | Tenant apribojimų, Policy ir HTTP testų pavyzdžiai. | Testų duomenys koreguoti, kad klientas, automobilio ryšys ir užsakymas priklausytų tam pačiam autoservisui. | TenantIsolationTest ir pagrindinių funkcijų testai. |
| ChatGPT – diagnostikos ir kainodaros logika | Paslaugų metodų bei transakcijų pasiūlymai. | Diagnostikos kūrimo sąlyga autoriaus susiaurinta iki `accepted` būsenos, kad diagnostika nebūtų kuriama pakartotinai. | Kodo peržiūra ir bendras testų vykdymas. |
| ChatGPT – Docker | Sugeneruoti Dockerfile, Compose ir .dockerignore, pateiktos diegimo komandos. | Konfigūracija pritaikyta projektui; spręstos aplikacijos rakto, migracijų ir testavimo aplinkos problemos. | Autorius vykdė konteinerių paleidimą, migracijas, SMTP bandymą ir automatinius testus. |
| ChatGPT – dokumentacija | README, kokybės atributo ir architektūros dokumentų juodraščiai. | Dokumentacija pritaikoma faktinei realizacijai; nepatvirtinti rezultatai neįvardijami kaip įvykdyti bandymai. | Lyginimas su projekto kodu, reikalavimais ir faktiniais bandymais; galutinė autoriaus peržiūra prieš pateikimą. |

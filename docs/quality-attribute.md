# Kokybės atributo patikrinimas – saugumas

**Sistema:** Individualaus autoserviso valdymo sistema (IAVS)  
**Kursinio darbo etapas:** III

## 1. Tikslas

I etape pasirinktas kokybės atributas – saugumas. Tikslas: autoserviso A darbuotojas negali peržiūrėti ar pakeisti autoserviso B remonto užsakymo, net tiesiogiai pakeitęs užsakymo identifikatorių HTTP užklausoje. Neleistina prieiga turi būti atmesta, o užsakymo duomenys turi likti nepakeisti. Tikslas III etape nekeičiamas.

## 2. Įgyvendintas sprendimas

Sistema naudoja bendrą duomenų bazę, kurioje autoservisų duomenys atskiriami pagal `tenant_id`. Prisijungusio naudotojo priklausomybė autoservisui nustatoma serveryje, o ne pagal naudotojo pateiktą autoserviso identifikatorių.

| Komponentas | Atsakomybė | Kodo vieta |
|---|---|---|
| Remonto užsakymo modelis | `forTenant` apriboja užklausą konkretaus autoserviso duomenimis. | `app/Models/RepairOrder.php` |
| Užsakymų valdiklis | Užsakymo ieško pagal prisijungusio naudotojo `tenant_id` ir tikrina prieigos teises. | `app/Http/Controllers/RepairOrderController.php` |
| Prieigos politika | Tikrina, ar naudotojas ir užsakymas priklauso tam pačiam autoservisui. | `app/Policies/RepairOrderPolicy.php` |
| Užsakymų paslauga | Vykdant užsakymo būsenos keitimo operacijas taikomi autoserviso apribojimai ir verslo taisyklės. | `app/Services/RepairOrderService.php` |

Svetimo autoserviso užsakymas nepatenka į apribotos duomenų bazės užklausos rezultatus, todėl `findOrFail` grąžina HTTP 404. Prieigos politika suteikia papildomą autorizacijos patikrą. Vien naudotojo sąsajoje paslėptų veiksmų saugumui nepakaktų.

## 3. Bandymo sąlygos

- Naudojami automatiniai Laravel HTTP funkciniai testai (`tests/Feature/TenantIsolationTest.php`).
- Testavimo aplinka: SQLite duomenų bazė operatyviojoje atmintyje (`:memory:`), atskirta nuo pagrindinės MariaDB duomenų bazės.
- Testuose sukuriami du nepriklausomi autoservisai A ir B, jų naudotojai bei remonto užsakymai. Duomenys paruošiami testų kode, todėl demonstracinės paskyros ir rankinis duomenų įvedimas nereikalingi.
- Užklausos vykdomos autentifikuoto darbuotojo vardu. Keičiamo užsakymo pradinė būsena – `pending`.

## 4. Bandymo pakartojimas

Paruošti ir paleisti sistemą pagal [README](../README.md). Projekto kataloge vykdyti:

```powershell
docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e MAIL_MAILER=array app php artisan test --filter=TenantIsolationTest
```

Vykdant testus be Docker, paruoštoje vietinėje Laravel aplinkoje:

```bash
php artisan test --filter=TenantIsolationTest
```

Prieš vykdant testus būtina įsitikinti, kad naudojama testavimo, o ne pagrindinė duomenų bazė ir nėra pasenusios Laravel konfigūracijos talpyklos.

## 5. Sėkmės kriterijai ir rezultatai

| Bandymas | Sėkmės kriterijus | Rezultatas pagal anksčiau sėkmingai vykdytus testus |
|---|---|---|
| A darbuotojas peržiūri savo užsakymą (GET). | HTTP 200, pateikiamas savo autoserviso užsakymas. | Atitiko. |
| A darbuotojas peržiūri B užsakymą (GET). | HTTP 404, svetimo užsakymo duomenys nepateikiami. | Atitiko. |
| A darbuotojas priima savo laukiančią užklausą (PATCH). | HTTP 302, būsena pakeičiama į `accepted`, priskiriamas darbuotojas. | Atitiko. |
| A darbuotojas bando priimti B užsakymą (PATCH). | HTTP 404, B užsakymo būsena lieka `pending`. | Atitiko. |

Teigiami scenarijai patvirtina, kad apsauga neužblokuoja teisėtos prieigos. Neigiami scenarijai patvirtina, kad pakeitus identifikatorių užklausoje svetimo užsakymo perskaityti ar pakeisti nepavyksta.

Papildomai `TenantIsolationTest` tikrinamas užsakymų, klientų ir sandėlio prekių duomenų atskyrimas modelių užklausų lygmeniu.

I etapo plane taip pat numatytas neleistino užsakymo šalinimo patikrinimas. Galutinėje sistemoje remonto užsakymų šalinimo maršrutas nenumatytas, o `RepairOrderPolicy` šalinimo operacijos neleidžia. Atskiras HTTP šalinimo testas neatliktas, todėl šis aspektas nelaikomas atskirai bandymu įrodytu rezultatu.

### Papildomas viešosios formos bandymas

`tests/Feature/PublicRepairRequestTest.php` tikrina, ar pateikus užklausą su esamo kliento elektroninio pašto adresu jo kontaktiniai duomenys lieka nepakeisti, taip pat ar nenaudojami kito autoserviso klientų įrašai. Pagal ankstesnį sėkmingą testų vykdymą šie scenarijai atitiko kriterijus. Pakartojimo komanda:

```bash
docker compose --env-file .env.docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e MAIL_MAILER=array app php artisan test --filter=PublicRepairRequestTest
```

Tai papildomi saugumo patikrinimai, nekeičiantys pagrindinio I etapo sėkmės kriterijaus.

## 6. Išvada

Anksčiau sėkmingai įvykdyti skaitymo ir keitimo testai atitiko nustatytus sėkmės kriterijus: autoserviso A darbuotojas gali pasiekti savo užsakymą, tačiau negali peržiūrėti ar pakeisti autoserviso B užsakymo. Neleistino keitimo atveju B užsakymo būsena išlieka nepakeista. Taigi pasirinktas saugumo tikslas patikrintiems scenarijams pasiektas.

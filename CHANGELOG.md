# Változásnapló

A csomag a [SemVer](https://semver.org/lang/hu/) szerint verziózódik. A `0.x`
sor azt jelenti, hogy a nyilvános API — a host-szerződés interfészei és
traitjei is — még mozog: egy `0.y.z` → `0.(y+1).0` váltás törő változást is
tartalmazhat, a javító kiadások (`0.y.z` → `0.y.(z+1)`) viszont visszafelé
kompatibilisek.

## [Nem kiadott]

## [0.5.0] – 2026-12-14

### Módosítva

- **Symfony 8 és DBAL 4 támogatás (#205).** A plugin a Symfony 7.4 és 8.x, a DBAL 3 és 4 soron is fut; a CI mindkét világot méri (Sylius `~2.2.0`: Symfony 7.4 + DBAL 3, Sylius `~2.3.0`: Symfony 8 + DBAL 4).
- A szolgáltatás-definíció `services.xml` helyett `services.php` (`PhpFileLoader`): a Symfony 8 kivette az `XmlFileLoader`-t. A definíciók tartalma változatlan (szolgáltatásonként összevetve).
- A `Version20260918000003` migráció a `delivery_kind` típusát az osztályán dönti el (`IntegerType`), nem a DBAL 4-ben megszűnt `Type::getName()`-en.
- **A minimum Sylius `^2.2`** (eddig `^2.1`): a 2.1.x minden kiadására nyitott biztonsági figyelmeztetés van, a Composer alapbeállítással nem telepíti, és a CI 2.1-es sora ezért 2026-12-03 óta piros volt.
- A közvetlenül használt Symfony-, Doctrine- és Twig-csomagok saját constraintet kapnak a `require`-ben (Symfony `^7.4 || ^8.0`, DBAL `^3.9 || ^4.0`, DoctrineBundle `^2.13 || ^3.0`, Persistence `^3.3 || ^4.0`, ORM `^3.3`, Migrations `^3.8`, Twig `^3.12`). Eddig csak a `sylius/sylius`-on keresztül, tranzitívan jöttek, így a támogatott sort a befogadó bolt telepítése döntötte el. A `symfony/http-client` `^7.2` helyett `^7.4 || ^8.0`.

## [0.4.2] – 2026-12-03

### Javítva

- A „Feladva" (`handOver`) a Sylius szállítmányt a `sylius_shipment` állapotgép `ship` átmenetén adja fel, és a mentés után kiváltja a `sylius.shipment.post_ship` eseményt — mint a Sylius admin „Feladás" gombja. Eddig egy nyers `setState('shipped')` volt: a vevő nem kapott szállítási értesítőt, a rendelés szállítási állapota és a `shippedAt` nem frissült (#20). A nyomkövetési szám a FoxPost vonalkódja lesz, ha a szállítmányon még nincs. Egy már feladott szállítmányt nem ad fel újra, és nem jelent be.
- A `FoxPostParcelRegistrationService` konstruktora két szolgáltatást kap (`sylius_abstraction.state_machine`, `event_dispatcher`); a konténer autowire-rel adja, közvetlen példányosításnál kell megadni.

### Hozzáadva

- `foxpost_tracking_url(barcode)` Twig-függvény és `FoxPostExtension::trackingUrl()`: a FoxPost csomagkövető oldala a vonalkóddal.

## [0.4.1] – 2026-11-12

### Javítva

- A Stimulus controller tesztjének `vitest` fejlesztői függősége `^4.1`-re áll. A `^3.2` mellett a befogadó bolt `npm install`-ja egy második vitest-3 fát (esbuilddal) telepített a `file:`-linkelt csomag alá, mert a Symfony UX csomagok már vitest 4-et hoznak — a bolt `package-lock.json`-ja ettől több ezer sorral változott.
- `.gitattributes` `export-ignore`: a tesztek, a vitest-konfig és az assets-lock nem kerül a Composer dist-csomagba.

## [0.4.0] – 2026-11-12

**Törő változás a host-szerződésben (#15).** A plugin a közös
[`codeconjure/sylius-carrier-bundle`](https://github.com/connorhu/sylius-carrier-bundle)-ra
épül: a pénztár két szállító-független mezőjét, a validációs csoportjaikat, a
szállítmányonkénti Stimulus-hatókört és az admin feladás-slotot az a csomag
adja, egyszer — így egy második szállító-plugin (GLS, Packeta) nem ütközik a
FoxPosttal. A befogadó bolt frissítéskor:

1. regisztrálja a `CodeConjureSyliusCarrierBundle`-t a FoxPost **elé**;
2. a két `_sylius.yaml` sort (`…form.shipments` → `shipment`, `…item.actions`
   → `ship` → `props.template`) a **közös csomag** sablonjaira állítja;
3. a szállítási mód-entitásán megvalósítja a `deliversToPickupPoint()`-ot
   (a csomagautomata-fajtánál `true`);
4. ha felülírta a `foxpost_fields` hookable-t: helyette a közös csomag
   `carrier_fields`-ét írja felül, és abban meghívja a `{% hook 'carrier_fields' %}`-ot.

Részletek: `docs/installation.md` 5. és 7. lépés.

### Változott

- `FoxPostShipmentInterface` → `CarrierShipmentInterface`,
  `FoxPostShippingMethodInterface` → `CarrierShippingMethodInterface`
  kiterjesztése. A szállítási mód interfésze a `DeliveryKindAwareInterface`-t
  nem terjeszti ki többé (ugyanazt a metódust deklarálná kétszer, amit a
  PHPUnit mock-generátora nem tud dublőrözni).
- A csomagautomata-választó a közös csomag widget-hookjába került
  (`…shipments.shipment.carrier_fields` → `foxpost`,
  `pickup_point_widget.html.twig`), és a pontot a
  `carrier:pickup-point-selected` eseménnyel adja át.
- Az admin feladás-gomb hookable a `codeconjure_carrier.admin.order.shipment.ship`
  hookon, és csak FoxPost-módnál rajzol.

### Javítva

- A FoxPost térképének üzenetét a választó csak a `https://cdn.foxpost.hu`
  originről fogadja el, **pontos egyezéssel**. Az eddigi
  `origin.includes('foxpost.hu')` egy `https://cdn.foxpost.hu.tamado.example`
  oldalt is átengedett, ami hamis pontot írhatott volna a pénztárba.

### Eltávolítva

- `Form\Extension\CheckoutShipmentTypeExtension`, `SelectShippingTypeExtension`,
  `Form\Type\FoxPostPickupPointSelectType` és a form-témája; a
  `foxpost_parcel_locker` validációs csoport (helyette a közös
  `pickup_point_required`).
- A `foxpost_fields` és a `shipments` pénztár-sablon, a `foxpost-shipping`
  Stimulus controller (a láthatóságot a közös `carrier-shipment` kezeli; a
  városkereső-ága a #99 óta nem kapott célelemet, a `window.foxpost` ága egy
  sehol be nem töltött globálisra várt).
- A `codeconjure.foxpost.city_lookup_route` paraméter és a
  `foxpost_city_lookup_url()` Twig-függvény.
- A `codeconjure.foxpost.checkout.*` fordítási kulcsok és a `validators`
  katalógus (a mezőkkel együtt a közös csomagba költöztek).

### Hozzáadva

- Vitest + jsdom a Stimulus controllerhez (`cd assets && npm test`), CI-jobbal.

## [0.3.0] – 2026-10-10

**Törő változás a host-szerződésben.** A pénztár szállítási lépése két
munkában újult meg: a szállítási cím az 1. lépésre költözött (#99), és a
megmaradt két mód-szintű mezőt mostantól a plugin adja (#199). A befogadó bolt
két dolgot kell, hogy megtegyen a frissítéskor:

1. a szállítmány-entitásán a `pickupPointId` és a `phoneNumber` mellé **setter**
   is kell (a `FoxPostShipmentInterface` deklarálja) — a form mostantól ír, nem
   csak olvas;
2. a szállítási módján meg kell valósítania a
   `FoxPostShippingMethodInterface::requiresRecipientPhone()`-t, és el kell
   hagynia a `FoxPostShipmentTrait`-et (törölve).

### Változott

- **A szállítási cím nincs többé a 2. lépésen** (#99). A `foxpostSameAsBilling`
  pipa, a `foxpostAddress` mezőkészlet és a belőlük `order.shippingAddress`-t
  építő SUBMIT listener megszűnt: két igazságforrás volt ugyanarra az adatra,
  két lépésen. A cím az 1. lépésen dől el, a Sylius saját
  `differentShippingAddress` kapcsolójával. Következmények:
  - a `FoxPostShipmentTrait` **törölve** (egyetlen tartalma a
    `foxpost_same_as_billing` oszlop volt); az oszlopot egy új, mindkét
    irányban őrzött migráció eldobja;
  - a `FoxPostParcelPayloadFactory` és az `EligibilityChecker` **mindig** a
    szállítási címet olvassa;
  - a `foxpost_fields.html.twig` házhozszállítási cím blokkja megszűnt, és a
    sablon nem olvassa a `context.order`-t.
- **A címzett-telefon kötelezőségét a MÓD dönti el, nem a delivery kind**
  (#99): `FoxPostShippingMethodInterface::requiresRecipientPhone()`. Ez nem
  kozmetika: a futáros mód is kér telefont, pedig nincs FoxPost típusa, a
  személyes átvétel pedig nem kér — a nullable enum ezt nem tudta elmondani.
  Korábban egy üres telefonszámú FoxPost HÁZHOZSZÁLLÍTÁS átment az
  alkalmassági ellenőrzésen, és a payload factory `recipientPhone: ''`-t
  küldött ki a FoxPost felé.
- **A `FoxPostShipmentInterface` két settert kapott**
  (`setPickupPointId()`, `setPhoneNumber()`) (#199). Amíg a formot a host
  építette, a plugin csak olvasta a két mezőt; most a plugin adja őket, és egy
  form a property path-on keresztül ÍR. Getter-only entitáson ez a pénztár
  szállítási lépését `NoSuchPropertyException`-nel állítja le (mérve) — a
  követelmény ezért az interfészen áll, ahol a host fordításkor szembesül vele.
  A TÁROLÁS marad a hosté: mindkét mező szolgáltatófüggetlen.

### Hozzáadva

- **A pénztár két FoxPost-mezője a pluginból jön** (#199), host-oldali form
  extension nélkül — `Form\Extension\CheckoutShipmentTypeExtension`. Ezzel a
  kiszervezés (#116) üzleti célja a pénztár lépésén is teljesül: eddig egy
  másik Sylius bolt az admin oldalt és a feladási logikát megkapta, a vevő
  által LÁTOTT mezőkészletet nem.
- **A két mező felülírható alapértelmezés.** A kiterjesztés magas
  prioritással fut (`CheckoutShipmentTypeExtension::PRIORITY`), tehát egy
  sima, 0 prioritású host form kiterjesztés bármelyik mezőt lecserélheti —
  ehhez nincs plugin-oldali konfigurációs felület, és nem is kell. Prioritás
  nélkül a sorrend fordítva sülne el: a bundle szolgáltatásai a
  `MergeExtensionConfigurationPass`-ban kerülnek a konténerbe, tehát a host
  `services.yaml`-ja UTÁN — holtversenyben a plugin írná felül a host dúsabb
  mezőjét.
- **A telefonmező alapértelmezése `TelType` + egy `NotBlank`.** A
  telefonszám-validálás országonként más; a szigorítás a hosté.
- **Tesztek**: a mezőkészlet valódi Sylius `ShipmentType`-on, valódi
  `FormFactory`-val és validátor-kiterjesztéssel; a felülírhatóság a valódi
  Symfony `FormPass`-szal egy `ContainerBuilder`-en; a validációs csoportok a
  mód flagjéből; és az, hogy a plugin MINDEN hozzáadott mezőjéhez tartozik
  getter és setter a publikált interfészen (a mezőlista a valódi formból
  származtatva). 310 → 323 teszt.

### Eltávolítva

- **`FoxPostShipmentTrait`** és a tesztje (l. fentebb).
- **A `codeconjure.foxpost.address` fordítási kulcsfa** mindkét domainből és
  mindkét nyelven, valamint a `checkout.home_delivery.address_title` — a #99
  óta elfogyasztó nélkül voltak.

### Javítva

- **A `phpstan.dist.neon` `trait.unused` ignore-ja** kikerült: az az egy nem
  használt trait épp a törölt volt, és a PHPStan a nem illeszkedő ignore-t
  maga is hibának jelzi.
- **A `TranslationNamespaceTest` a `validators` domaint is nézi.** A
  constraint-üzenetek oda tartoznak; eddig a teszt csak a `messages`-t
  olvasta, és ez csak azért nem bukott meg, mert a törölt `address` kulcsfa
  mindkét domainben duplikálva volt. A nyelvi paritás is domainenként mérve.

## [0.2.0] – 2026-10-10

**Törő változás egyetlen ponton**: a `bulk_register` admin route mostantól
CSOMAG-azonosítókat olvas `ids[]`-ben, nem szállítmány-azonosítókat. A
host-szerződés (interfészek, traitek, szolgáltatás-azonosítók, route-nevek és
útvonalak) változatlan, és a bolt felületén sem kell semmit átírni — a gombot a
plugin saját gridje rendeli. A minor bump azért van, mert a 0.1.x
`docs/installation.md`-je kimondta, hogy a route „egy saját felületről
hívható": aki ezt megtette, szállítmány-azonosítót küld, és annak most át kell
írnia.

### Változott

- **A tömeges feladás a csomaglista kijelöléséből működik** (#208). A #198-ban
  derült ki, hogy a grid-akció és a route két különböző azonosítóteret
  használt: a Sylius tömeges mechanizmusa a kijelölt SOROK azonosítóit küldi
  (`shared/helper/table.html.twig` → `value="{{ row.id }}"`, `bulk-delete.js` →
  `ids[]`), ennek a gridnek a sorai pedig csomagok — a `bulkRegister()` viszont
  `$em->find(ShipmentInterface::class, $id)`-vel szállítmányt keresett. Egy
  kijelölt #11-es CSOMAG így a #11-es SZÁLLÍTMÁNYRA adott volna fel: másik
  rendelésre, pénzbe kerülő API-hívással. A #198 ezért a grid-akciót
  eltávolította; most a ROUTE igazodott a gridhez, és a gomb visszakerült.
  A döntés oka, hogy ez a grid már eddig is így értette a feladást: a sor
  szintű feladás-gomb is a csomagsorból veszi a szállítmányt
  (`data.shipment.id`), és csak addig látszik, amíg a csomag még nem került
  fel (`isRegisteredOrBeyond()`). A tömeges művelet jelentése tehát nem
  szűkült, hanem kimondódott: a MÉG NEM feladott csomagok feladása, tipikusan
  egy elbukott kör újrapróbálása. Szállítmányokról indított feladáshoz a
  szállítmány-grid a helyes hely — az külön felület, nem ez a route.
- **Egy már feladott csomag nem hiba, hanem kihagyott.** A „jelöld ki
  mindet" a már feladott sorokat is beküldi; ezekre a controller API-hívás
  nélkül lép tovább, és az összegző flash három számlálót ad
  (`N sikeres, N kihagyva (már feladva), N hibás`). A szolgáltatás
  `\LogicException`-je erre már késő lenne: az a hibaszámlálóba esne, és egy
  ártalmatlan kijelölést sikertelen futásnak mutatna.
- **A `bulkRegister()` negyedik paramétere `FoxpostParcelRepository`** az
  `EntityManagerInterface` helyett. A controllert a router hívja, de a
  metódus publikus — ezért van itt megírva.
- **Az üres kijelölés hibaüzenete** „Nincsenek kiválasztott szállítmányok."
  helyett „Nincsenek kiválasztott csomagok.".

### Hozzáadva

- **A tömeges feladás grid-akciója visszakerült** (`foxpost_bulk_register`
  típus + sablon), megerősítő kérdéssel: a művelet csomagonként egy pénzbe
  kerülő FoxPost API-hívás. Két új fordítási kulcs
  (`bulk_register_confirm`, hu/en).
- **Az azonosító-szerződés mérve** (#208): a tömeges feladás a kijelölt CSOMAG
  mögötti szállítmányra megy — a teszt két, szándékosan összetéveszthető
  azonosítóteret állít fel (a `11`-es csomag mögött a `4242`-es szállítmány, a
  `11`-es azonosítón pedig egy MÁS szállítmány). Plusz: a négy számláló-ág egy
  körben, a `isRegisteredOrBeyond()` mind az öt állapota API-hívás nélkül, a
  host-szerződés nélküli szállítmány hibaként, és felületi oldalon az, hogy a
  KÉT tömeges akció ugyanabból a jelölő-csoportból olvas. 298 → 310 teszt.

## [0.1.3] – 2026-10-10

Javító kiadás: a nyomkövetés-szinkron záró naplója a futás EREDMÉNYÉT írja, nem
a lekérdezés találatszámát. A host-szerződés (interfészek, traitek,
szolgáltatás-azonosítók, route-ok) változatlan; a nyilvános API csak BŐVÜL
(`FoxPostTrackingSyncService::syncActive()` mostantól visszaad egy összegzőt —
a hívót ez nem érinti, az osztály `final`), ezért a befogadó bolt `^0.1` pinje
is marad.

### Javítva

- **A nyomkövetés-szinkron záró naplója nem a feldolgozott csomagokat
  számolta** (#173): a `['count' => count($parcels)]` a repository
  találatszámát írta, miközben a ciklus három helyen `continue`-zik (nincs
  vonalkód, API-hiba, használhatatlan válasz). Egy teljesen sikertelen futás —
  minden API-hívás elbukik — pontosan ugyanazt a `count`-ot jelentette, mint
  egy teljesen sikeres, tehát a napi cron egyetlen összegző soráról nem
  lehetett megmondani, működött-e a szinkron. A sor mostantól öt számlálót
  ad: `found`, `synced`, `transitions`, `skipped`, `failed`.

### Hozzáadva

- **`FoxPostTrackingSyncSummary`** — a futás eredménye értékobjektumként; a
  `syncActive()` ezt adja vissza, és a napló is ebből kapja a kontextusát.
- **A `foxpost:tracking:sync` parancs kiírja a számlálókat.** Korábban egyetlen
  sort írt (`FoxPost tracking sync complete.`), pontosan ugyanazt egy teljesen
  sikertelen futás után is. A kilépési kód szándékosan nem változott: az a
  cron szerződése.
- **A parancs tesztfedezete** (`tests/Unit/Command/FoxPostTrackingSyncCommandTest`,
  a valódi szolgáltatással és PSR-18 mock HTTP klienssel), és a
  nyomkövetés-szinkron öt új számláló-tesztje — köztük a #173 elfogadási
  feltétele (a teljesen sikertelen futás `synced: 0`-t jelent) és a
  `found === synced + skipped + failed` szerződés. 291 → 298 teszt.
- **A README leírja a nyomkövetés-szinkront** (a parancs, a számlálók jelentése
  és hogy a cron gyakorisága a hostra tartozik) — eddig egyik dokumentum sem
  említette.

## [0.1.2] – 2026-10-10

Javító kiadás: a hat admin művelet-route a befogadó bolt admin-útvonalát
követi. A nyilvános API — a host-szerződés interfészei és traitjei, a
szolgáltatások, a route-NEVEK — változatlan.

### Javítva

- **A hat admin művelet-route bedrótozott `/admin` előtaggal képződött**
  (#209), miközben a csomaglista resource-route-ja a konfigurálható
  `/%sylius_admin.path_name%` prefixet használta. Egy olyan boltban, ami a
  `SYLIUS_ADMIN_ROUTING_PATH_NAME`-et nem az alapértelmezésen hagyja, a
  feladás, a sztornó, az átadás és a két címke-letöltés az admin tűzfalon
  KÍVÜL maradt: a bolt `access_control`-szabálya a
  `%sylius.security.admin_regex%`-re (`^/%sylius_admin.path_name%`) van kötve,
  tehát ezekre a route-okra nem illeszkedett a
  `ROLE_ADMINISTRATION_ACCESS` követelmény. Az előtag mostantól mindkét
  importon ugyanaz a paraméter; a route-nevek és az alapértelmezett
  admin-útvonalon az útvonalak sem változnak. Hordozhatósági hiba: a
  default admin-útvonalú boltokat (így az eddigi egyetlen befogadót) nem
  érintette.

### Hozzáadva

- **A route-előtag szerződése mérve** (#209):
  `tests/Unit/Admin/AdminRoutePrefixTest` a hét route útvonalát KÉT
  admin-útvonalon állítja (`admin` és egy nem alapértelmezett), őrzi a
  route-készletet és a HTTP-metódusokat, elsül egy új controller
  bedrótozott `/admin`-ján, és azt is kimondja, miért pont ez a paraméter:
  a Sylius admin tűzfal-regexe is ebből képződik. A `tests/Support/PluginRoutes`
  ezzel a valódi betöltő-láncra került (Symfony `YamlFileLoader` → Sylius
  `ResourceLoader` + FrameworkBundle `AttributeRouteControllerLoader`, a
  `%...%` feloldása a FrameworkBundle `Router`-ében), tehát az útvonalak
  byte-azonosak a bolt `debug:router`-ének kimenetével. 280 → 291 teszt.

## [0.1.1] – 2026-10-10

Javító kiadás: az admin réteg tesztfedezete (#198) és a mérés során talált
négy néma hiba javítása. A nyilvános API — a host-szerződés interfészei és
traitjei, a szolgáltatások — változatlan.

### Javítva

- **Az admin csomaglista az első valódi csomagsoron 500-as hibára futott**
  (#185): az `internalStatus` mező `type: string`-gel volt beállítva, a
  Sylius `StringFieldType` pedig `(string) $value`-vel castol, ami egy backed
  enumon fatális hiba. A mező mostantól `type: twig`, és fordított
  állapotnevet jelenít meg. Addig nem derült ki, hogy a `foxpost_parcel`
  tábla üres volt, tehát a grid soha nem rendelt sort.
- **A grid öt akció-sablonja halott kód volt** (#198): a kiszervezés
  `type: links` + `options.template` párral vette át őket, a Sylius
  akció-renderelője viszont az `options.template` kulcsot nem olvassa — a
  Sylius generikus `links` sablonjára esett vissza, ami egy üres legördülőt
  rendelt. Az akciók mostantól saját típusnévvel és a
  `sylius_grid.templates.action`/`.bulk_action` regisztrációval kötődnek a
  plugin sablonjaihoz. A sablonok a renderelő VALÓDI változóit használják
  (`data`, `action`) a nem létező `resource`/`ids` helyett, a tömeges
  címke-letöltés pedig a Sylius admin generikus tömeges kijelölését
  (`data-bulk-delete`).
- **Hiányzó állapot-fordítások** (#185): a `FoxpostParcelStatus` 13 esete
  közül a `pending_registration`, a `delivery_failed` és a `returned`
  fordítás nélkül volt, és a grid állapot-szűrőjéből is kimaradt.
- **Az admin menüpont a szállítmányok UTÁN csúszhatott** (#198): az
  átrendezés `array_filter` utáni kulcsot adott át az `array_splice`
  offszetének.

### Változott

- **Tömeges feladás nincs többé a csomaglista akciói között** (#198). A
  Sylius tömeges kijelölése a SOROK (csomagok) azonosítóit küldi, a
  `bulk_register` route viszont szállítmány-azonosítókat vár — a kettő
  összekötése más szállítmányokra adott volna fel csomagot. A route és a
  controller megmaradt; a grid-akció a paraméter-szerződés eldöntése után
  kerülhet vissza.

### Hozzáadva

- **Az admin réteg tesztfedezete** (#198): a grid mező- és
  akció-renderelése egy valódi csomagsoron (a Sylius igazi renderelőivel, a
  plugin valódi route-gyűjteményén és fordítási katalógusán), a két admin
  controller mind a hat route-ja, és a menü listener. A tesztek
  teszt-kernel nélkül futnak: 183 → 280 teszt.

## [0.1.0] – 2026-10-10

Az első kiadás. Tartalma a FoxPost integráció kiszervezése a
`praemonstratensis/egyhazzene-bolt` boltból (#116): a Sylius-réteg ebbe a
csomagba került, a protokoll-réteg a
[`codeconjure/foxpost`](https://github.com/connorhu/foxpost-lib) 0.1.0-ba.

### Hozzáadva

- **Host-szerződés** — `FoxPostShipmentInterface`/`Trait`,
  `FoxPostShippingMethodInterface`/`Trait`, `FoxPostChannelInterface`/`Trait`,
  `DeliveryKindAwareInterface`. A plugin így nem nyúl bele a host
  entitásaiba: a bolt implementálja az interfészt, és használja a traitet.
- **Üzleti logika** — `EligibilityChecker` + `EligibilityResult`,
  `FoxPostParcelPayloadFactory`, `FoxPostParcelRegistrationService`,
  `FoxPostLabelService`, `FoxPostTrackingSyncService`,
  `CachedParcelLockerProvider`.
- **Entitások és állapotgép** — `FoxpostParcel`, `FoxpostParcelStatus`,
  `FoxpostParcelRepository`, a `foxpost_parcel` Symfony workflow, és három
  migráció (`Version20260918000001`–`000003`).
- **Admin felület** — csomaggrid a hat akcióval (regisztrálás, tömeges
  regisztrálás, címke, tömeges címke, sztornó, feladás-panel), menüpont,
  `FoxPostParcelController` + `FoxPostLabelController`, a csatorna
  címke-lapmérete és a szállítási mód alapméret-mezője.
- **Bolt felület** — a pénztár FoxPost-blokkja, a csomagautomata-választó
  form type és widget, a rendelés-összegző átvevőpont-sora, és két Stimulus
  controller (`foxpost-shipping`, `foxpost-pickup-point`).
- **Parancs** — `foxpost:tracking:sync` a nyomkövetés-szinkronhoz.
- **Fordítások** — a kulcsok a plugin saját névterében (`hu` és `en`).
- **Telepítési szerződés** — a host-lépések a README-ben; a migrációs útvonalat
  és a saját route-jait a plugin maga teszi be (#194).
- Kapuk: PHPUnit (183 teszt), PHPStan level 9, ECS — GitHub Actionsön, PHP 8.4
  és 8.5 × Sylius `~2.1.0`/`~2.2.0` mátrixon (#196).

### Ismert korlátok

- **A támogatott Sylius-sor `~2.1`–`~2.2`.** A `~2.3` soron (Symfony 8 + DBAL 4)
  a csomag nem fordul: a Symfony 8 kivette az `XmlFileLoader`-t, a DBAL 4 a
  `Type::getName()`-et. Mérve és külön issue-ban: #205.
- **A pénztár FoxPost-mezőkészlete részben a boltban maradt** — a két form
  extension a `foxpostSameAsBilling`/`foxpostAddress` mezőkkel a #99 után
  kerül át (#199).
- **Az admin réteg tesztfedezete hiányos**: a grid, a két controller és a hét
  route nincs lefedve (#198). *(Megoldva a `0.1.1`-ben.)*
- **A hat művelet-route nem a bolt admin-útvonalát követi** (#209).
  *(Megoldva a `0.1.2`-ben.)*
- **A nyomkövetés-szinkron záró naplója a lekérdezés találatszámát írja**, nem
  a futás eredményét (#173). *(Megoldva a `0.1.3`-ban.)*

[Nem kiadott]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.5.0...main
[0.5.0]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.4.2...0.5.0
[0.4.2]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.4.1...0.4.2
[0.4.1]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.4.0...0.4.1
[0.4.0]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.1.3...0.2.0
[0.1.3]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.1.2...0.1.3
[0.1.2]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.1.1...0.1.2
[0.1.1]: https://github.com/connorhu/foxpost-sylius-plugin/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/connorhu/foxpost-sylius-plugin/releases/tag/0.1.0

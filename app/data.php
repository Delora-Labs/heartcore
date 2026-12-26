<?php
/**
 * Content for HeartCore - transcribed from the supplied content document and
 * the 19 change requests. Serbian (latinica). One source of truth for the views.
 */

return [

    /* ── Business facts for search engines and maps ──────────
       Read by app/seo.php (structured data, llms.txt), the footer (social links) and the
       map blocks. They live here and not in app/config.php because config.php is not part
       of a deploy. Phone, e-mail and opening hours stay in app/config.php: one source.
       - geo and map_url: the pin and the id of the studio's own Google Maps listing
       - map_query: what the embedded map searches for; with the name in it the map shows
         the studio's listing (reviews, directions), not only an address pin
       - social: profiles shown in the footer (the name needs an icon in partials/footer.php)
       - same_as: other official profiles, named in the structured data only. Empty until
         the owner confirms them: nobody sees these links on the site, so a wrong one
         would go unnoticed. Candidate found on 24.12.2026 (page "Heartcore Studio",
         same address and phone): https://www.facebook.com/fiteatbeat/
       - person_same_as: public profiles of Dragana Kanjevac herself
       - contact_notify: mail every message from the contact form to contact.email. Works
         only on the live address; 'notify' => true or false in the contact block of
         app/config.php on the server overrides it
       - verify: ownership tokens for the search engines' webmaster tools, for example
         'google-site-verification' => '...', 'msvalidate.01' => '...' */
    'business' => [
        'schema_type'    => 'HealthClub',
        'street'         => 'Vojvode Stepe 259',
        'city'           => 'Beograd',
        'postal'         => '11000',
        'country'        => 'RS',
        'geo'            => ['lat' => 44.770145, 'lng' => 20.479005],
        'map_url'        => 'https://www.google.com/maps?cid=5544471663734249937',
        'map_query'      => 'HeartCore Studio, Vojvode Stepe 259, Beograd',
        'founded'        => '2020',
        'social'         => [
            ['name' => 'Instagram', 'label' => 'HeartCore na Instagramu', 'url' => 'https://www.instagram.com/heartcore.studio/'],
        ],
        'same_as'        => [],
        'person_same_as' => [],
        'contact_notify' => true,
        'verify'         => [],
    ],

    /* ── Security headers (app/seo.php) ──────────────────────
       hsts_max_age: for how many seconds browsers insist on HTTPS for this domain after
       a visit (one year). 0 turns the header off. */
    'security' => [
        'hsts_max_age' => 31536000,
    ],

    /* ── Studios ─────────────────────────────────────────────
       Change requests #2 & #8: two studios - HeartCore Voždovac (live) and
       HeartCore Classical - Dedinje (not open yet → "USKORO").
       'visible' => false hides a studio everywhere (nav, footer, home, contact,
       its page and the sitemap). Studio II is hidden until its opening date is
       known (client request, Dec 2026); set it to true to bring it all back. */
    'studios' => [
        'vozdovac' => [
            'key'     => 'vozdovac',
            'open'    => true,
            'name'    => 'HeartCore',
            'place'   => 'Voždovac',
            'eyebrow' => 'Studio I · Voždovac',
            'tagline' => 'Matični studio.',
            'heading' => 'Reformer i klasični pilates',   // small line of the main heading; without it the tagline is used
            'lead'    => 'Prvi studio u okviru HeartCore koncepta, osnovan 2020. godine. Mesto gde se pilates metoda primenjuje sistemski i dosledno, sa fokusom na preciznost i dugoročne rezultate. Ovde možete vežbati i savremeni i klasični pilates.',
            'body'    => 'Prostor osmišljen za fokus i povezivanje uma i tela. Studio je obasjan prirodnom svetlošću sa pogledom na ceo grad i Hram Svetog Save. Naš fokus je na znanju uz korišćenje najkvalitetnije opreme. Reformeri su jednog od najpoznatijih brandova savremene opreme Balanced Body, a klasična oprema brandova Tecno pilates i Legacy.',
            'addr'    => 'Vojvode Stepe 259, 11000 Beograd',
            'spec'    => [
                'Reformer', 'Mat', 'Cadillac', 'Wunda Chair', 'High Chair', 'Baby Chair',
                'Big Barrel', 'Small Barrel', 'Spine Corrector', 'Pedi Pole', 'Wall', 'Push Up Devices',
            ],
            // [0] home card, [1..3] studio page gallery
            'photos'  => ['vozdovac-card', 'vozdovac-gallery-1', 'vozdovac-gallery-2', 'vozdovac-gallery-3'],
            // What each photo shows, in the same order (alt text). Review when a photo is swapped.
            'photo_alts' => [
                'Balanced Body reformeri pored prozora u pilates studiju HeartCore na Voždovcu',
                'Reformer i Cadillac ispod natpisa HeartCore Pilates Studio',
                'Balanced Body reformeri za savremeni pilates u studiju HeartCore',
                'Detalj reformera sa kožnim kaiševima u studiju HeartCore',
            ],
            'hero'    => 'vozdovac-hero',
            // Upright crop of the hero for phones (tools/build_media.py).
            'hero_portrait' => 'vozdovac-hero-m',
            'hero_alt' => 'Svetla sala pilates studija HeartCore na Voždovcu sa reformerima i Cadillacom',
        ],
        'dedinje' => [
            'key'     => 'dedinje',
            'open'    => false,
            'visible' => false,
            'name'    => 'HeartCore Classical',
            'place'   => 'Uskoro',
            'eyebrow' => 'Studio II · Uskoro',
            'tagline' => 'Klasičan studio.',
            'lead'    => 'Najnovija etapa razvoja HeartCore koncepta, klasičan studio posvećen isključivo klasičnom pilatesu. Mesto gde ćete, uz korišćenje svih pilates aparatusa, osetiti dubinu pilates metode i ojačati ne samo telo, već i um. Tačnu lokaciju objavljujemo uskoro.',
            'body'    => 'Prostor gde se dugovečnost i zdravlje tretiraju kao najveći luksuz.',
            'addr'    => 'Uskoro',
            'spec'    => [
                'Svi pilates aparatusi',
                'Isključivo klasični pilates',
                'Individualni rad i male grupe',
            ],
            // Not open yet: apparatus details only, no room shots that would pass for this studio.
            'photos'  => ['classical-card'],
            'hero'    => 'classical-hero',
        ],
    ],

    /* ── Home: three approaches (klasični / savremeni / specijalizovani) ── */
    'home_services' => [
        [
            'no' => '01', 'title' => 'Klasični pilates',
            'body' => 'Originalni metod Jozefa Pilatesa, jasno definisan redosled vežbi, precizna tehnika i rad na svim pilates aparatusima. Suština je u tačnosti i kvalitetu pokreta, ne u broju ponavljanja.',
            'tag' => 'Individualni · Mali grupni',
            'photo' => 'svc-classical',
            'alt' => 'Čas klasičnog pilatesa: vežbačice na Cadillacu i reformeru uz korekciju instruktorke',
        ],
        [
            'no' => '02', 'title' => 'Savremeni pilates',
            'body' => 'Savremeni pristup metodi spojen sa fitnes principima, raznovrsne varijacije i rekviziti, vežbe prilagođene cilju treninga. Pristupačan širem krugu vežbača i većim grupama.',
            'tag' => 'Reformer · Grupni',
            'photo' => 'svc-contemporary',
            'alt' => 'Čas savremenog pilatesa na reformerima: instruktorka koriguje položaj ruke u bočnom istezanju',
        ],
        [
            'no' => '03', 'title' => 'Specijalizovani programi',
            'body' => 'Ciljani programi: Kifoza fix, Pilates legs i Teens pilates. Pažljivo osmišljeni časovi za posturu, snagu i specifične potrebe različitih grupa vežbača.',
            'tag' => 'Grupe do 4',
            'photo' => 'svc-group',
            'alt' => 'Mala grupa na reformerima u studiju HeartCore, instruktorka koriguje položaj vežbačice',
        ],
    ],

    /* ── Home: reels (vertical clips with sound, play on click) ──
       'alt' says what the still frame shows (the poster is an ordinary image). */
    'reels' => [
        ['video' => 'reel-klasicni',     'title' => 'Klasični pilates', 'alt' => 'Vežba na reformeru u klečećem položaju, ruke sa kaiševima iznad glave'],
        ['video' => 'reel-joes-gym',     'title' => "Joe's Gym",        'alt' => 'Instruktorka pomaže vežbačici pri podizanju trupa na času Joe\'s Gym'],
        ['video' => 'reel-individualni', 'title' => 'Individualni čas', 'alt' => 'Individualni čas na Cadillacu: vežbačica podignutih nogu, uz instruktorku'],
    ],

    /* ── Method (O Pilates metodi) ──────────────────────────── */
    'method' => [
        'intro' => 'Pilates je metoda koja traje čitav vek, jer ne zavisi od trendova nego se temelji na pravim vrednostima. Nije samo sistem vežbanja, već i filozofija o pokretu koja se bazira na dubokoj povezanosti uma i tela.',
        'intro2' => 'Razvija snagu, fleksibilnost, balans i koordinaciju kroz kontrolisane i precizne pokrete. Zasniva se na šest principa.',
        'principles' => ['Centriranje', 'Koncentracija', 'Kontrola', 'Preciznost', 'Disanje', 'Ritam & flow'],
        'joseph' => [
            'Jozef Pilates (1883–1967) bio je tvorac pilates metode, jedne od najuticajnijih metoda vežbanja 20. veka. Kao dete suočavao se sa ozbiljnim zdravstvenim izazovima, astmom, rahitisom i opštom telesnom slabošću. Upravo je to probudilo u njemu snažnu želju da razume telo i pronađe način da ga ojača i dovede u balans.',
            'Tokom godina intenzivno je proučavao različite sisteme pokreta. Bio je inspirisan istočnjačkim disciplinama poput joge i borilačkih veština, ali se sa podjednakom strašću bavio gimnastikom, boksom, mačevanjem i plivanjem. Iz tog bogatog znanja razvio je sopstveni metod, sistem koji telo ne posmatra kao skup pojedinačnih delova, već kao funkcionalnu i povezanu celinu.',
            'Tokom Prvog svetskog rata, dok je bio u zarobljeničkom kampu u Engleskoj, počeo je da razvija svoj metod, Matwork (vežbe na strunjači), kroz rad sa vojnicima. Nakon rata seli se u Sjedinjene Američke Države gde, zajedno sa suprugom Klarom, otvara svoj prvi studio u Njujorku.',
            'Svoj metod nazvao je „Contrology“, naglašavajući da je suština zdravog kretanja u svesnoj kontroli tela kroz um. Verovao je da fizičko zdravlje ne može postojati bez mentalne jasnoće, pravilnog disanja i uravnoteženog nervnog sistema. Smatrao je da kvalitet pokreta ima veću vrednost od količine, telo treba trenirati inteligentno, a ne iscrpljivati.',
        ],
        'classical' => [
            'title' => 'Klasični pilates',
            'desc'  => 'Originalni metod koji je razvio Jozef Pilates. Zasniva se na upotrebi svih pilates aparatusa, jasno definisanom redosledu vežbi, preciznoj tehnici i doslednosti u izvođenju. Svaka vežba ima tačno određenu formu, tempo i tranziciju, sa jasno definisanim nivoima od osnovnog do visoko naprednog, osnove se ne smeju preskakati. Suština je u tačnosti, preciznosti i kvalitetu pokreta, ne u broju ponavljanja.',
            'points' => [
                'Postoji jasan redosled vežbi',
                'Ista težina opruga',
                'Upotreba klasičnih mašina',
                'Usmeren na individualni rad i rad u malim grupama',
            ],
        ],
        'contemporary' => [
            'title' => 'Savremeni pilates',
            'desc'  => 'Nastao iz originalne metode, odstupanjem od jasnih pravila, redosleda i strukture kako bi bio pristupačan većem broju ljudi. Mnoge vežbe su modifikovane uz uvođenje novih pristupa, varijacija i fitnes principa. Upravo ta raznovrsnost čini ga zanimljivim i pristupačnijim širem krugu.',
            'points' => [
                'Instruktori određuju redosled vežbi',
                'Različite težine opruga',
                'Upotreba savremenih mašina',
                'Praktičniji za širu populaciju i veće grupe',
            ],
        ],
        'apparatus' => 'Reformer, Mat, Cadillac, Wunda Chair, High Chair, Baby Chair, Big Barrel, Spine Corrector, Small Barrel, Pedi Pole, Foot Corrector, Neck Stretcher, Toe Stretcher, Push Up devices, Breath-a-sizer, Sand bag i dr.',
        'quote' => 'U deset časova osetićete razliku, u dvadeset videti, a u trideset imati potpuno novo telo.',
    ],

    /* ── Dragana (owner) - change requests #14, #16, #17 ───── */
    'dragana' => [
        'role'  => 'Vlasnica studija',
        'quote' => 'Pilates ne oblikuje samo naše telo, već i naš karakter!',
        'bio' => [
            'Dragana Kanjevac je prvi učitelj klasičnog pilatesa u Srbiji i osnivač HeartCore pilates studija. Njen profesionalni put obeležen je jasnim prelazom iz bankarskog okruženja u oblast pokreta, tela i zdravlja, vođenim dugogodišnjom ličnom strašću prema sportu.',
            'Nakon završenih studija ekonomije i višegodišnjeg rada u bankarskom sektoru, donosi odluku da se u potpunosti posveti oblasti pokreta. Prvi korak bila je edukacija za fitnes instruktora u okviru FISAF International sistema, nakon čega sledi usmeravanje ka savremenom pilatesu kroz školu Balanced Body za Mat i Reformer.',
            'Po završetku edukacije osniva svoj prvi pilates studio na Voždovcu, koji i danas predstavlja temelj njenog profesionalnog rada. Paralelno, kontinuirano nadograđuje znanje kroz brojne edukacije i seminare u inostranstvu.',
            'Prelomni trenutak nastaje kroz susret sa klasičnim pilatesom, nakon čega upisuje edukaciju u Rimu pod mentorstvom Sabine Formikele, jedne od najcenjenijih učitelja klasičnog pilatesa, dugogodišnje učenice Romane Krizanovske i naslednice Jozefa Pilatesa. Time Dragana spada u treću generaciju učitelja: Jozef Pilates → Romana Krizanovska → Sabina Formikela → Dragana Kanjevac.',
            'Posebno značajno iskustvo predstavlja njen rad na projektu „Pilates i pacijenti sa Parkinsonovom bolešću“, realizovan u okviru univerziteta Sapienza u Rimu, gde je bila jedna od četiri pilates učitelja koji su direktno radili sa pacijentima. Ovo iskustvo dodatno je potvrdilo terapijski potencijal pilates metode.',
        ],
        'lineage' => ['Jozef Pilates', 'Romana Krizanovska', 'Sabina Formikela', 'Dragana Kanjevac'],
        'references' => [
            ['2026', 'Pilates for Scoliosis Advanced Mentoring, Rome, Italy'],
            ['2025', 'True Pilates Continuing Professional Education, Verona'],
            ['2025', 'Pilates Anatomy Lab'],
            ['2025', 'True Pilates Continuing Professional Education, Rome'],
            ['2024', 'Workshop with Cristina Pintucci, Rome'],
            ['2024', 'Workshop with Rodrigo Nano, Rome'],
            ['2024', 'True Pilates Continuing Professional Education, Verona'],
            ['2022–2024', 'True Pilates Education - Comprehensive Classical Pilates Teacher, Rome, Italy'],
            ['2022', 'Elite Pilates Convention - Jean Claude Nelson, Katia Vasilenko, Athens'],
            ['2022', 'Pilates Convention - Gasperi, Nelson, Gravante, Pulidori, Chianciano Terme'],
            ['2018', 'Balanced Body - Reformer Instructor Education'],
            ['2018', 'Balanced Body - Mat Instructor Education'],
            ['2015', 'FISAF Fitness Instructor'],
        ],
    ],

    /* ── Instructors - change request #18: no "years of work" ── */
    'team' => [
        [
            'name' => 'Milena',
            'role' => 'Instruktor savremenog · učitelj klasičnog pilatesa u obuci',
            'photo' => 'team-milena',
            'alt'  => 'Milena, instruktorka pilatesa u studiju HeartCore',
            'bio'  => 'Milena je po struci advokat, a svoju profesionalnu preciznost i analitičnost uspešno prenosi u rad sa telom. Njeni časovi savremenog pilatesa odlikuju se jasnom strukturom, pažljivo vođenim sekvencama i snažnim fokusom na pravilnu tehniku. Trenutno je na edukaciji za klasični pilates, što njenim časovima daje dodatnu dubinu i doslednost originalnim principima metode. Smiren, ali autoritativan pristup, u kombinaciji sa jasnim instrukcijama, čini njene časove idealnim za one koji žele dublje razumevanje pilates metode i dugoročne rezultate.',
        ],
        [
            'name' => 'Jana',
            'role' => 'Instruktor savremenog pilatesa i učitelj klasičnog pilatesa u procesu obuke',
            'photo' => 'team-jana',
            'alt'  => 'Jana, instruktorka pilatesa u studiju HeartCore',
            'bio'  => 'Jana je instruktorka sa strašću za pilatesom, koja svojim pristupom inspiriše i motiviše svakog vežbača. Vodi grupne časove savremenog pilatesa, a njeni časovi donose prepoznatljivu energiju, pozitivnu atmosferu i motivaciju. Jana je trenutno na edukaciji za klasični pilates, što njenim časovima daje posebnu preciznost, fokus na to da vežbači pravilno izvode vežbe i razumeju svaki pokret. Kroz motivaciju i pažljiv pristup, njeni časovi ostavljaju vežbače sa snažnim osećajem postignuća, samopouzdanja i zadovoljstva nakon svakog treninga.',
        ],
    ],

    /* ── Mission & vision ───────────────────────────────────── */
    'mission' => [
        'Naša misija je očuvanje autentične pilates metode, pružanje tog iskustva vežbačima i širenje svesti o tome šta je pravi, autentični pilates.',
        'Kroz stručan i individualan pristup, težimo da vežbanje postane sastavni deo zdravog načina života, a ne kratkoročno rešenje. Cilj nam je sigurno i svesno vežbanje koje unapređuje snagu, stabilnost, fleksibilnost i posturu, uz razvijanje svesti o telu i njegovim potrebama.',
    ],
    'vision' => [
        'Vizija našeg rada usmerena je ka dugovečnosti i očuvanju funkcionalnosti tela kroz sve životne faze. Verujemo da pravilno vežbanje ima moć da unapredi kvalitet života, smanji rizik od povreda i podrži telo u procesu starenja.',
        'Kroz pilates metod promovišemo balans između tela i uma, gradeći temelje za dugoročno zdravlje i vitalnost.',
    ],

    /* ── Services & prices (RSD) - from the content document ── */
    // Unified services + prices table. Each row: group, name, desc, and one or
    // more [jedinica, cena] options. Rendered as a table (desktop) / cards (mobile).
    'pricing' => [
        ['group' => 'Individualni i duo', 'name' => 'Individualni - klasični pilates', 'desc' => 'Časovi prema individualnim potrebama klijenata, rad na svim pilates aparatusima.', 'options' => [['', 'Na upit']]],
        ['group' => 'Individualni i duo', 'name' => 'Individualni - savremeni pilates', 'desc' => 'Časovi prema individualnim potrebama klijenata, rad na reformeru.', 'options' => [['1 čas', '4.800 RSD'], ['8 časova', '31.000 RSD']]],
        ['group' => 'Individualni i duo', 'name' => 'Duo - klasični pilates', 'desc' => 'Dve osobe približno sličnog nivoa, uz upotrebu svih pilates aparatusa.', 'options' => [['', 'Na upit']]],
        ['group' => 'Individualni i duo', 'name' => 'Duo - savremeni pilates', 'desc' => 'Dve osobe približno sličnog nivoa, uz upotrebu reformera.', 'options' => [['1 čas', '7.000 RSD'], ['8 časova', '43.000 RSD']]],
        ['group' => 'Grupni i specijalizovani', 'name' => "Joe's Gym - klasični pilates", 'desc' => 'Grupni čas do 4 osobe, uz upotrebu svih pilates aparatusa.', 'options' => [['Drop in čas', '4.500 RSD'], ['6 časova', '25.000 RSD'], ['8 časova', '32.000 RSD']]],
        ['group' => 'Grupni i specijalizovani', 'name' => 'Mix paket - klasični i savremeni pilates', 'desc' => 'Grupni časovi klasičnog i savremenog pilatesa u jednom paketu.', 'options' => [['3 klasična + 3 savremena', '17.500 RSD'], ['3 klasična + 5 savremenih', '20.000 RSD'], ['4 klasična + 4 savremena', '22.500 RSD'], ['5 klasičnih + 3 savremena', '25.000 RSD']]],
        ['group' => 'Grupni i specijalizovani', 'name' => 'Grupni - savremeni pilates', 'desc' => 'Grupe do 4 vežbača, vežbanje na reformeru.', 'options' => [['8 časova', '13.500 RSD'], ['10 časova', '15.500 RSD'], ['12 časova', '17.500 RSD']]],
        ['group' => 'Grupni i specijalizovani', 'name' => 'Kifoza fix - specijalizovan program', 'desc' => 'Grupa do 4 vežbača; čas fokusiran na jačanje leđa, otvaranje grudi i poboljšanje cele posture.', 'options' => [['8 časova', '13.500 RSD']]],
        ['group' => 'Grupni i specijalizovani', 'name' => 'Pilates legs - specijalizovan program', 'desc' => 'Grupa do 4 vežbača; akcenat na jačanje donjeg dela tela i integraciju centra sa donjim delom tela.', 'options' => [['8 časova', '13.500 RSD']]],
        ['group' => 'Grupni i specijalizovani', 'name' => 'Teens pilates - specijalizovan program', 'desc' => 'Grupa do 4 tinejdžera (13-19 godina); čas usmeren na poboljšanje posture i jačanje celokupnog tela.', 'options' => [['8 časova', '13.500 RSD']]],
    ],

    // Membership rules, shown under the price table (client request, Dec 2026).
    'pricing_rules' => [
        'Sve članarine važe 30 dana.',
        'Časovi u popodnevnoj smeni otkazuju se najkasnije 12 sati ranije, a časovi u prepodnevnoj smeni do 12 časova (podne) prethodnog dana. U suprotnom se čas računa kao iskorišćen, bez obzira na razlog otkazivanja.',
        'Članarine se ne mogu prenositi na druga lica.',
    ],

    /* ── Education ──────────────────────────────────────────── */
    'education' => [
        'edu-klasicni' => [
            'key' => 'edu-klasicni',
            'title' => 'Klasični pilates',
            'subtitle' => 'Edukacija za buduće učitelje',
            'photo' => 'edu-klasicni',
            'photo_alt' => 'Rad jedan na jedan pored Cadillaca u studiju HeartCore, na zidu uramljeni sertifikati',
            // Client request (Dec 2026): no program details on the site, they are
            // given only in person; just the intro, "na upit" and the online consult.
            'intro' => 'Sveobuhvatan program edukacije iz klasičnog pilates sistema, verno čuvanje originalnih vežbi, redosleda i metodologije Jozefa Pilatesa, uz rad na svim pilates aparatusima.',
            'meta' => [
                ['Informacije', 'Na upit'],
                ['Konsultacija', "Online, do 30\u{00A0}min"],
            ],
        ],
        'edu-savremeni' => [
            'key' => 'edu-savremeni',
            'title' => 'Savremeni pilates',
            'subtitle' => 'Edukacija za instruktore',
            'photo' => 'edu-savremeni',
            'photo_alt' => 'Instruktorka koriguje bočno istezanje vežbačice na reformeru',
            'intro' => '',
            'meta' => [
                ['Obuka', 'Reformer i Mat'],
                ['Format', 'Online i uživo'],
                ['Lokacija', 'HeartCore - Voždovac'],
                ['Cena', 'Na zahtev'],
            ],
            // Each program: lines of text, then what it includes.
            'programs' => [
                [
                    'title' => 'Reformer',
                    'lines' => [
                        'Kombinovani model: online i uživo.',
                        '3 uživo seminara: početni, srednji i napredni.',
                    ],
                    'includes' => [
                        'Online video materijal svih vežbi', 'Posmatranje online časova', 'Priručnik',
                        'Grupni časovi', 'Individualni čas', 'Praksa sa ostalim polaznicima',
                        'Online coaching', 'Studije slučaja', 'Viber zatvorena grupa',
                    ],
                ],
                [
                    'title' => 'Mat',
                    'lines' => [
                        '2 seminara uživo.',
                        '3 nivoa: početni, srednji i napredni.',
                    ],
                    'includes' => ['Priručnik', 'Grupni časovi', 'Praksa sa ostalim polaznicima', 'Online coaching', 'Studije slučaja'],
                ],
            ],
        ],
    ],
];

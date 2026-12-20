<?php

declare(strict_types=1);

namespace App\Support\Liturgical;

use App\Support\Shared\SystemSettingService;

/**
 * Provides the 73-book Catholic Bible index, Order of the Roman Missal,
 * and General Instruction of the Roman Missal (GIRM) reference sections.
 */
class CatholicBooksCatalog
{
    /**
     * @return array<string, array<int, array{name: string, chapters: int}>>
     */
    public static function bibleBooks(): array
    {
        return [
            'Old Testament (Pentateuch & Historical)' => [
                ['name' => 'Genesis', 'chapters' => 50],
                ['name' => 'Exodus', 'chapters' => 40],
                ['name' => 'Leviticus', 'chapters' => 27],
                ['name' => 'Numbers', 'chapters' => 36],
                ['name' => 'Deuteronomy', 'chapters' => 34],
                ['name' => 'Joshua', 'chapters' => 24],
                ['name' => 'Judges', 'chapters' => 21],
                ['name' => 'Ruth', 'chapters' => 4],
                ['name' => '1 Samuel', 'chapters' => 31],
                ['name' => '2 Samuel', 'chapters' => 24],
                ['name' => '1 Kings', 'chapters' => 22],
                ['name' => '2 Kings', 'chapters' => 25],
                ['name' => '1 Chronicles', 'chapters' => 29],
                ['name' => '2 Chronicles', 'chapters' => 36],
                ['name' => 'Ezra', 'chapters' => 10],
                ['name' => 'Nehemiah', 'chapters' => 13],
                ['name' => 'Esther', 'chapters' => 16],
                ['name' => 'Job', 'chapters' => 42],
                ['name' => 'Psalms', 'chapters' => 150],
                ['name' => 'Proverbs', 'chapters' => 31],
                ['name' => 'Ecclesiastes', 'chapters' => 12],
                ['name' => 'Song of Solomon', 'chapters' => 8],
                ['name' => 'Isaiah', 'chapters' => 66],
                ['name' => 'Jeremiah', 'chapters' => 52],
                ['name' => 'Lamentations', 'chapters' => 5],
                ['name' => 'Ezekiel', 'chapters' => 48],
                ['name' => 'Daniel', 'chapters' => 14],
                ['name' => 'Hosea', 'chapters' => 14],
                ['name' => 'Joel', 'chapters' => 3],
                ['name' => 'Amos', 'chapters' => 9],
                ['name' => 'Obadiah', 'chapters' => 1],
                ['name' => 'Jonah', 'chapters' => 4],
                ['name' => 'Micah', 'chapters' => 7],
                ['name' => 'Nahum', 'chapters' => 3],
                ['name' => 'Habakkuk', 'chapters' => 3],
                ['name' => 'Zephaniah', 'chapters' => 3],
                ['name' => 'Haggai', 'chapters' => 2],
                ['name' => 'Zechariah', 'chapters' => 14],
                ['name' => 'Malachi', 'chapters' => 4],
            ],
            'Deuterocanonical Books (Catholic Canon)' => [
                ['name' => 'Tobit', 'chapters' => 14],
                ['name' => 'Judith', 'chapters' => 16],
                ['name' => 'Wisdom', 'chapters' => 19],
                ['name' => 'Sirach', 'chapters' => 51],
                ['name' => 'Baruch', 'chapters' => 6],
                ['name' => '1 Maccabees', 'chapters' => 16],
                ['name' => '2 Maccabees', 'chapters' => 15],
            ],
            'New Testament' => [
                ['name' => 'Matthew', 'chapters' => 28],
                ['name' => 'Mark', 'chapters' => 16],
                ['name' => 'Luke', 'chapters' => 24],
                ['name' => 'John', 'chapters' => 21],
                ['name' => 'Acts', 'chapters' => 28],
                ['name' => 'Romans', 'chapters' => 16],
                ['name' => '1 Corinthians', 'chapters' => 16],
                ['name' => '2 Corinthians', 'chapters' => 13],
                ['name' => 'Galatians', 'chapters' => 6],
                ['name' => 'Ephesians', 'chapters' => 6],
                ['name' => 'Philippians', 'chapters' => 4],
                ['name' => 'Colossians', 'chapters' => 4],
                ['name' => '1 Thessalonians', 'chapters' => 5],
                ['name' => '2 Thessalonians', 'chapters' => 3],
                ['name' => '1 Timothy', 'chapters' => 6],
                ['name' => '2 Timothy', 'chapters' => 4],
                ['name' => 'Titus', 'chapters' => 3],
                ['name' => 'Philemon', 'chapters' => 1],
                ['name' => 'Hebrews', 'chapters' => 13],
                ['name' => 'James', 'chapters' => 5],
                ['name' => '1 Peter', 'chapters' => 5],
                ['name' => '2 Peter', 'chapters' => 3],
                ['name' => '1 John', 'chapters' => 5],
                ['name' => '2 John', 'chapters' => 1],
                ['name' => '3 John', 'chapters' => 1],
                ['name' => 'Jude', 'chapters' => 1],
                ['name' => 'Revelation', 'chapters' => 22],
            ],
        ];
    }

    /**
     * @return array<int, array{slug: string, part: string, latinPart: string, items: array<int, array{title: string, role?: string, english: string, latin: string}>}>
     */
    public static function romanMissalOrder(): array
    {
        return [
            [
                'slug' => 'introductory',
                'part' => 'I. Introductory Rites',
                'latinPart' => 'Ritus Initiales',
                'items' => [
                    [
                        'title' => 'Sign of the Cross & Greeting',
                        'role' => 'Priest & People',
                        'english' => "Priest: In the name of the Father, and of the Son, and of the Holy Spirit.\nAll: Amen.\nPriest: The grace of our Lord Jesus Christ, and the love of God, and the communion of the Holy Spirit be with you all. (Or: The Lord be with you.)\nAll: And with your spirit.",
                        'latin' => "In nomine Patris, et Filii, et Spiritus Sancti.\nAmen.\nDominus vobiscum.\nEt cum spiritu tuo.",
                    ],
                    [
                        'title' => 'Penitential Act (Confiteor)',
                        'role' => 'All',
                        'english' => "I confess to almighty God and to you, my brothers and sisters, that I have greatly sinned, in my thoughts and in my words, in what I have done and in what I have failed to do, through my fault, through my fault, through my most grievous fault; therefore I ask blessed Mary ever-Virgin, all the Angels and Saints, and you, my brothers and sisters, to pray for me to the Lord our God.\nPriest: May almighty God have mercy on us, forgive us our sins, and bring us to everlasting life.\nAll: Amen.",
                        'latin' => "Confiteor Deo omnipotenti et vobis, fratres, quia peccavi nimis cogitatione, verbo, opere et omissione: mea culpa, mea culpa, mea maxima culpa. Ideo precor beatam Mariam semper Virginem, omnes Angelos et Sanctos, et vos, fratres, orare pro me ad Dominum Deum nostrum.\nMisereatur nostri omnipotens Deus, et, dimissis peccatis nostris, perducat nos ad vitam aeternam.\nAmen.",
                    ],
                    [
                        'title' => 'Kyrie, Eleison',
                        'role' => 'Priest & People',
                        'english' => "Lord, have mercy. — Lord, have mercy.\nChrist, have mercy. — Christ, have mercy.\nLord, have mercy. — Lord, have mercy.",
                        'latin' => "Kyrie, eleison. — Kyrie, eleison.\nChriste, eleison. — Christe, eleison.\nKyrie, eleison. — Kyrie, eleison.",
                    ],
                    [
                        'title' => 'Gloria in Excelsis Deo',
                        'role' => 'All (Sundays & Solemnities)',
                        'english' => 'Glory to God in the highest, and on earth peace to people of good will. We praise you, we bless you, we adore you, we glorify you, we give you thanks for your great glory, Lord God, heavenly King, O God, almighty Father. Lord Jesus Christ, Only Begotten Son, Lord God, Lamb of God, Son of the Father, you take away the sins of the world, have mercy on us; you take away the sins of the world, receive our prayer; you are seated at the right hand of the Father, have mercy on us. For you alone are the Holy One, you alone are the Lord, you alone are the Most High, Jesus Christ, with the Holy Spirit, in the glory of God the Father. Amen.',
                        'latin' => 'Gloria in excelsis Deo et in terra pax hominibus bonae voluntatis. Laudamus te, benedicimus te, adoramus te, glorificamus te, gratias agimus tibi propter magnam gloriam tuam, Domine Deus, Rex caelestis, Deus Pater omnipotens. Domine Fili Unigenite, Iesu Christe, Domine Deus, Agnus Dei, Filius Patris, qui tollis peccata mundi, miserere nobis; qui tollis peccata mundi, suscipe deprecationem nostram. Qui sedes ad dexteram Patris, miserere nobis. Quoniam tu solus Sanctus, tu solus Dominus, tu solus Altissimus, Iesu Christe, cum Sancto Spiritu: in gloria Dei Patris. Amen.',
                    ],
                    [
                        'title' => 'The Collect (Opening Prayer)',
                        'role' => 'Priest & People',
                        'english' => "Priest: Let us pray. ... through our Lord Jesus Christ, your Son, who lives and reigns with you in the unity of the Holy Spirit, God, for ever and ever.\nAll: Amen.",
                        'latin' => "Oremus. ... Per Dominum nostrum Iesum Christum, Filium tuum, qui tecum vivit et regnat in unitate Spiritus Sancti, Deus, per omnia saecula saeculorum.\nAmen.",
                    ],
                ],
            ],
            [
                'slug' => 'word',
                'part' => 'II. Liturgy of the Word',
                'latinPart' => 'Liturgia Verbi',
                'items' => [
                    [
                        'title' => 'First & Second Readings',
                        'role' => 'Lector & People',
                        'english' => "Lector: The word of the Lord.\nAll: Thanks be to God.",
                        'latin' => "Verbum Domini.\nDeo gratias.",
                    ],
                    [
                        'title' => 'Responsorial Psalm & Gospel Acclamation',
                        'role' => 'Cantor / Choir & People',
                        'english' => "Cantor leads the Psalm verses; All repeat the Response (R.).\nBefore the Gospel: Alleluia, Alleluia! (In Lent: Praise to you, Lord Jesus Christ, King of endless glory.)",
                        'latin' => 'Psalmus Responsorius. Alleluia! (In Quadragesima: Laus tibi, Christe, Rex aeternae gloriae.)',
                    ],
                    [
                        'title' => 'Proclamation of the Gospel',
                        'role' => 'Deacon / Priest & People',
                        'english' => "Deacon/Priest: The Lord be with you. — All: And with your spirit.\nA reading from the holy Gospel according to [N.] — All: Glory to you, O Lord.\nAfter Gospel: The Gospel of the Lord. — All: Praise to you, Lord Jesus Christ.",
                        'latin' => "Dominus vobiscum. — Et cum spiritu tuo.\nLectio sancti Evangelii secundum [N.] — Gloria tibi, Domine.\nVerbum Domini. — Laus tibi, Christe.",
                    ],
                    [
                        'title' => 'Profession of Faith (Nicene Creed)',
                        'role' => 'All (Sundays & Solemnities)',
                        'english' => 'I believe in one God, the Father almighty, maker of heaven and earth, of all things visible and invisible. I believe in one Lord Jesus Christ, the Only Begotten Son of God, born of the Father before all ages. God from God, Light from Light, true God from true God, begotten, not made, consubstantial with the Father; through him all things were made. For us men and for our salvation he came down from heaven, and by the Holy Spirit was incarnate of the Virgin Mary, and became man. For our sake he was crucified under Pontius Pilate, he suffered death and was buried, and rose again on the third day in accordance with the Scriptures. He ascended into heaven and is seated at the right hand of the Father. He will come again in glory to judge the living and the dead and his kingdom will have no end. I believe in the Holy Spirit, the Lord, the giver of life, who proceeds from the Father and the Son, who with the Father and the Son is adored and glorified, who has spoken through the prophets. I believe in one, holy, catholic and apostolic Church. I confess one Baptism for the forgiveness of sins and I look forward to the resurrection of the dead and the life of the world to come. Amen.',
                        'latin' => 'Credo in unum Deum, Patrem omnipotentem, factorem caeli et terrae, visibilium omnium et invisibilium. Et in unum Dominum Iesum Christum, Filium Dei unigenitum, et ex Patre natum ante omnia saecula. Deum de Deo, lumen de lumine, Deum verum de Deo vero, genitum, non factum, consubstantialem Patri: per quem omnia facta sunt. Qui propter nos homines et propter nostram salutem descendit de caelis. Et incarnatus est de Spiritu Sancto ex Maria Virgine, et homo factus est. Crucifixus etiam pro nobis sub Pontio Pilato; passus et sepultus est, et resurrexit tertia die, secundum Scripturas, et ascendit in caelum, sedet ad dexteram Patris. Et iterum venturus est cum gloria, iudicare vivos et mortuos, cuius regni non erit finis. Et in Spiritum Sanctum, Dominum et vivificantem: qui ex Patre Filioque procedit. Qui cum Patre et Filio simul adoratur et conglorificatur: qui locutus est per prophetas. Et unam, sanctam, catholicam et apostolicam Ecclesiam. Confiteor unum baptisma in remissionem peccatorum. Et exspecto resurrectionem mortuorum, et vitam venturi saeculi. Amen.',
                    ],
                    [
                        'title' => 'Universal Prayer (Prayer of the Faithful)',
                        'role' => 'Lector / Deacon & People',
                        'english' => "Reader: Let us pray to the Lord.\nAll: Lord, hear our prayer.",
                        'latin' => "Dominum deprecemur.\nTe rogamus, audi nos.",
                    ],
                ],
            ],
            [
                'slug' => 'eucharist',
                'part' => 'III. Liturgy of the Eucharist',
                'latinPart' => 'Liturgia Eucharistica',
                'items' => [
                    [
                        'title' => 'Preparation of the Gifts',
                        'role' => 'Priest & People',
                        'english' => "Priest: Blessed are you, Lord God of all creation, for through your goodness we have received the bread we offer you... — All: Blessed be God for ever.\nPriest: Pray, brothers and sisters, that my sacrifice and yours may be acceptable to God, the almighty Father.\nAll: May the Lord accept the sacrifice at your hands for the praise and glory of his name, for our good and the good of all his holy Church.",
                        'latin' => "Benedictus es, Domine, Deus universi... — Benedictus Deus in saecula.\nOrate, fratres... — Suscipiat Dominus sacrificium de manibus tuis ad laudem et gloriam nominis sui, ad utilitatem quoque nostram totiusque Ecclesiae suae sanctae.",
                    ],
                    [
                        'title' => 'Preface Dialogue & Sanctus',
                        'role' => 'Priest & All',
                        'english' => "The Lord be with you. — And with your spirit.\nLift up your hearts. — We lift them up to the Lord.\nLet us give thanks to the Lord our God. — It is right and just.\nAll: Holy, Holy, Holy Lord God of hosts. Heaven and earth are full of your glory. Hosanna in the highest. Blessed is he who comes in the name of the Lord. Hosanna in the highest.",
                        'latin' => "Sursum corda. — Habemus ad Dominum. Gratias agamus Domino Deo nostro. — Dignum et iustum est.\nSanctus, Sanctus, Sanctus Dominus Deus Sabaoth. Pleni sunt caeli et terra gloria tua. Hosanna in excelsis. Benedictus qui venit in nomine Domini. Hosanna in excelsis.",
                    ],
                    [
                        'title' => 'Consecration & Mystery of Faith',
                        'role' => 'Priest & All (Kneeling)',
                        'english' => "Priest: Take this, all of you, and eat of it, for this is my Body, which will be given up for you... Take this, all of you, and drink from it, for this is the chalice of my Blood...\nThe mystery of faith.\nAll: We proclaim your Death, O Lord, and profess your Resurrection until you come again.",
                        'latin' => "Accipite et manducate ex hoc omnes: hoc est enim Corpus meum, quod pro vobis tradetur... Hic est enim calix Sanguinis mei...\nMysterium fidei.\nMortem tuam annuntiamus, Domine, et tuam resurrectionem confitemur, donec venias.",
                    ],
                    [
                        'title' => 'Doxology & Great Amen',
                        'role' => 'Priest & All',
                        'english' => "Priest: Through him, and with him, and in him, O God, almighty Father, in the unity of the Holy Spirit, all glory and honor is yours, for ever and ever.\nAll: Amen.",
                        'latin' => "Per ipsum, et cum ipso, et in ipso, est tibi Deo Patri omnipotenti, in unitate Spiritus Sancti, omnis honor et gloria per omnia saecula saeculorum.\nAmen.",
                    ],
                    [
                        'title' => 'The Lord’s Prayer & Embolism',
                        'role' => 'All & Priest',
                        'english' => "Our Father, who art in heaven, hallowed be thy name; thy kingdom come, thy will be done on earth as it is in heaven. Give us this day our daily bread, and forgive us our trespasses, as we forgive those who trespass against us; and lead us not into temptation, but deliver us from evil.\nPriest: Deliver us, Lord, we pray, from every evil...\nAll: For the kingdom, the power and the glory are yours now and for ever.",
                        'latin' => "Pater noster, qui es in caelis, sanctificetur nomen tuum; adveniat regnum tuum, fiat voluntas tua, sicut in caelo et in terra. Panem nostrum quotidianum da nobis hodie, et dimitte nobis debita nostra, sicut et nos dimittimus debitoribus nostris; et ne nos inducas in tentationem, sed libera nos a malo.\nLibera nos, quaesumus, Domine...\nQuia tuum est regnum, et potestas, et gloria in saecula.",
                    ],
                    [
                        'title' => 'Sign of Peace & Agnus Dei',
                        'role' => 'Priest & All',
                        'english' => "Priest: The peace of the Lord be with you always. — All: And with your spirit.\nAll: Lamb of God, you take away the sins of the world, have mercy on us. (x2) Lamb of God, you take away the sins of the world, grant us peace.",
                        'latin' => "Pax Domini sit semper vobiscum. — Et cum spiritu tuo.\nAgnus Dei, qui tollis peccata mundi: miserere nobis. (x2) Agnus Dei, qui tollis peccata mundi: dona nobis pacem.",
                    ],
                    [
                        'title' => 'Invitation & Holy Communion',
                        'role' => 'Priest & People',
                        'english' => "Priest: Behold the Lamb of God, behold him who takes away the sins of the world. Blessed are those called to the supper of the Lamb.\nAll: Lord, I am not worthy that you should enter under my roof, but only say the word and my soul shall be healed.\nAt Communion: The Body of Christ. — Communicant: Amen.",
                        'latin' => "Ecce Agnus Dei, ecce qui tollit peccata mundi. Beati qui ad cenam Agni vocati sunt.\nDomine, non sum dignus, ut intres sub tectum meum, sed tantum dic verbo, et sanabitur anima mea.\nCorpus Christi. — Amen.",
                    ],
                ],
            ],
            [
                'slug' => 'concluding',
                'part' => 'IV. Concluding Rites',
                'latinPart' => 'Ritus Conclusionis',
                'items' => [
                    [
                        'title' => 'Final Blessing & Dismissal',
                        'role' => 'Priest / Deacon & People',
                        'english' => "Priest: The Lord be with you. — All: And with your spirit.\nPriest: May almighty God bless you, the Father, and the Son, and the Holy Spirit. — All: Amen.\nDeacon/Priest: Go forth, the Mass is ended. — All: Thanks be to God.",
                        'latin' => "Dominus vobiscum. — Et cum spiritu tuo.\nBenedicat vos omnipotens Deus, Pater, et Filius, et Spiritus Sanctus. — Amen.\nIte, missa est. — Deo gratias.",
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{chapter: string, title: string, summary: string, keyPoints: array<int, string>}>
     */
    public static function girmGuide(): array
    {
        return [
            [
                'chapter' => 'Chapter I (nos. 16–26)',
                'title' => 'Importance and Dignity of the Eucharistic Celebration',
                'summary' => 'Sets forth the theological foundation of the Mass as the action of Christ and the Church, calling all the faithful to full, conscious, and active participation.',
                'keyPoints' => [
                    'The celebration of Mass is the center of the whole Christian life for the Church.',
                    'Liturgical gestures, music, and silence work together to foster prayerful unity.',
                ],
            ],
            [
                'chapter' => 'Chapter II (nos. 27–90)',
                'title' => 'The Structure of the Mass, Its Elements, and Its Parts',
                'summary' => 'Explains the two main parts of the Mass—the Liturgy of the Word and the Liturgy of the Eucharist—framed by Introductory and Concluding Rites.',
                'keyPoints' => [
                    'Postures: Stand for Introductory Rites, Gospel, Creed, Prayer of the Faithful, and Prayer after Communion; sit for Readings and Homily; kneel during the Eucharistic Prayer consecration.',
                    'Sacred silence is observed during the Penitential Act, after readings/homily, and after Communion.',
                ],
            ],
            [
                'chapter' => 'Chapter III (nos. 91–111)',
                'title' => 'The Duties and Ministries in the Mass',
                'summary' => 'Defines the liturgical roles of Priest, Deacon, Acolytes, Lectors (Readers), Altar Servers (KNOLTA), Choir/Cantors, and Ushers/Ministers of Hospitality.',
                'keyPoints' => [
                    'Lectors proclaim the readings from the Ambo (excluding the Gospel).',
                    'Choir and Cantor lead the assembly in the Responsorial Psalm, Acclamations, and Hymns.',
                    'Altar Servers assist the Priest and Deacon with reverence and precision at the altar.',
                ],
            ],
            [
                'chapter' => 'Chapter VI (nos. 288–351)',
                'title' => 'Sacred Space, Vessels, Bread & Wine, and Liturgical Colors',
                'summary' => 'Covers the arrangement of the Sanctuary (Altar, Ambo, Chair), sacred vessels, and the proper liturgical vestment colors for each season.',
                'keyPoints' => [
                    'White / Gold: Christmas, Easter, Feasts of the Lord, Mary, and non-martyr Saints.',
                    'Red: Palm Sunday, Good Friday, Pentecost, Apostles, and Martyrs (including St. Cecilia).',
                    'Green: Ordinary Time. Violet: Advent, Lent, and Masses for the Dead. Rose: Gaudete & Laetare Sundays.',
                ],
            ],
        ];
    }

    public const CUSTOM_HYMNS_SETTING_KEY = 'liturgical.custom_hymns';

    /**
     * @return list<array{id: string, number: string, title: string, category: string, lyrics: string, custom?: bool}>
     */
    public static function allHymns(SystemSettingService $settingService): array
    {
        return array_merge(self::customHymns($settingService), self::builtInHymns());
    }

    /**
     * @return list<array{id: string, number: string, title: string, category: string, lyrics: string, custom: bool}>
     */
    public static function customHymns(SystemSettingService $settingService): array
    {
        $raw = $settingService->get(self::CUSTOM_HYMNS_SETTING_KEY, []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item) || empty($item['title']) || empty($item['lyrics'])) {
                continue;
            }
            $out[] = [
                'id' => (string) ($item['id'] ?? uniqid('hymn_', true)),
                'number' => (string) ($item['number'] ?? ''),
                'title' => (string) $item['title'],
                'category' => (string) ($item['category'] ?? 'Entrance'),
                'lyrics' => (string) $item['lyrics'],
                'custom' => true,
            ];
        }

        return $out;
    }

    /**
     * Public-domain traditional Catholic hymns for Mass, Adoration, Marian devotion, and Youth.
     *
     * @return list<array{id: string, number: string, title: string, category: string, lyrics: string}>
     */
    public static function builtInHymns(): array
    {
        return [
            [
                'id' => 'h1',
                'number' => 'Hymn 1',
                'title' => 'Holy God, We Praise Thy Name',
                'category' => 'Entrance',
                'lyrics' => "1. Holy God, we praise Thy Name;\nLord of all, we bow before Thee!\nAll on earth Thy scepter claim,\nAll in Heaven above adore Thee;\nInfinite Thy vast domain,\nEverlasting is Thy reign.\n\n2. Hark! the loud celestial hymn\nAngel choirs above are raising,\nCherubim and seraphim,\nIn unceasing chorus praising;\nFill the heavens with sweet accord:\nHoly, holy, holy, Lord!\n\n3. Holy Father, Holy Son,\nHoly Spirit, Three we name Thee;\nWhile in essence only One,\nUndivided God we claim Thee;\nAnd adoring bend the knee,\nWhile we own the mystery.",
            ],
            [
                'id' => 'h2',
                'number' => 'Hymn 2',
                'title' => 'Come, Holy Ghost, Creator Blest',
                'category' => 'Entrance',
                'lyrics' => "1. Come, Holy Ghost, Creator blest,\nAnd in our hearts take up Thy rest;\nCome with Thy grace and heavenly aid\nTo fill the hearts which Thou hast made.\n\n2. O Comforter, to Thee we cry,\nO heavenly gift of God Most High,\nO fount of life and fire of love,\nAnd sweet anointing from above.\n\n3. Praise be to Thee, Father and Son,\nAnd Holy Spirit, Three in One;\nAnd may the Son on us bestow\nThe gifts that from the Spirit flow.",
            ],
            [
                'id' => 'h3',
                'number' => 'Hymn 3',
                'title' => 'All Creatures of Our God and King',
                'category' => 'Entrance',
                'lyrics' => "1. All creatures of our God and King,\nLift up your voice and with us sing,\nAlleluia! Alleluia!\nThou burning sun with golden beam,\nThou silver moon with softer gleam!\nO praise Him! O praise Him!\nAlleluia! Alleluia! Alleluia!\n\n2. Let all things their Creator bless,\nAnd worship Him in humbleness,\nO praise Him! Alleluia!\nPraise, praise the Father, praise the Son,\nAnd praise the Spirit, Three in One!\nO praise Him! O praise Him!\nAlleluia! Alleluia! Alleluia!",
            ],
            [
                'id' => 'h4',
                'number' => 'Hymn 4',
                'title' => 'Take My Life, and Let It Be',
                'category' => 'Offertory',
                'lyrics' => "1. Take my life, and let it be\nConsecrated, Lord, to Thee;\nTake my moments and my days,\nLet them flow in ceaseless praise.\n\n2. Take my hands, and let them move\nAt the impulse of Thy love;\nTake my feet, and let them be\nSwift and beautiful for Thee.\n\n3. Take my voice, and let me sing\nAlways, only, for my King;\nTake my lips, and let them be\nFilled with messages from Thee.",
            ],
            [
                'id' => 'h5',
                'number' => 'Hymn 5',
                'title' => 'Soul of My Saviour (Anima Christi)',
                'category' => 'Communion',
                'lyrics' => "1. Soul of my Saviour, sanctify my breast;\nBody of Christ, be Thou my saving guest;\nBlood of my Saviour, bathe me in Thy tide,\nWash me with water flowing from Thy side.\n\n2. Strength and protection may Thy Passion be;\nO blessed Jesus, hear and answer me;\nDeep in Thy wounds, Lord, hide and shelter me;\nSo shall I never, never part from Thee.\n\n3. Guard and defend me from the foe malign;\nIn death's dread moments make me only Thine;\nCall me, and bid me come to Thee on high,\nWhere I may praise Thee with Thy saints for aye.",
            ],
            [
                'id' => 'h6',
                'number' => 'Hymn 6',
                'title' => 'Sweet Sacrament Divine',
                'category' => 'Communion',
                'lyrics' => "1. Sweet Sacrament divine,\nHid in Thine earthly home,\nLo, round Thy lowly shrine,\nWith suppliant hearts we come;\nJesus, to Thee our voice we raise\nIn songs of love and heartfelt praise:\nSweet Sacrament divine.\n\n2. Sweet Sacrament of peace,\nDear home for every heart,\nWhere restless yearnings cease\nAnd sorrows all depart;\nThere in Thine ear all trustfully\nWe tell our tale of misery:\nSweet Sacrament of peace.",
            ],
            [
                'id' => 'h7',
                'number' => 'Hymn 7',
                'title' => 'O Bread of Heaven, Beneath This Veil',
                'category' => 'Communion',
                'lyrics' => "1. O Bread of Heaven, beneath this veil\nThou dost my very God conceal;\nMy Jesus, dearest treasure, hail;\nI love Thee and adoring kneel;\nEach loving soul by Thee is fed\nWith Thine own self in form of bread.\n\n2. O Food of Life, Thou who dost give\nThe pledge of immortality;\nI live; no, 'tis not I that live;\nGod gives me life, God lives in me:\nHe feeds my soul, He guides my ways,\nAnd every grief with joy repays.",
            ],
            [
                'id' => 'h8',
                'number' => 'Hymn 8',
                'title' => 'Tantum Ergo Sacramentum (Down in Adoration Falling)',
                'category' => 'Adoration & Benediction',
                'lyrics' => "1. Tantum ergo Sacramentum\nVeneremur cernui:\nEt antiquum documentum\nNovo cedat ritui:\nPraestet fides supplementum\nSensuum defectui.\n\n2. Genitori, Genitoque\nLaus et iubilatio,\nSalus, honor, virtus quoque\nSit et benedictio:\nProcedenti ab utroque\nCompar sit laudatio. Amen.\n\n(English: Down in adoration falling, / Lo! the sacred Host we hail; / Lo! o'er ancient forms departing, / Newer rites of grace prevail; / Faith for all defects supplying, / Where the feeble senses fail.)",
            ],
            [
                'id' => 'h9',
                'number' => 'Hymn 9',
                'title' => 'O Salutaris Hostia (O Saving Victim)',
                'category' => 'Adoration & Benediction',
                'lyrics' => "1. O salutaris Hostia,\nQuae caeli pandis ostium:\nBella premunt hostilia,\nDa robur, fer auxilium.\n\n2. Uni trinoque Domino\nSit sempiterna gloria,\nQui vitam sine termino\nNobis donet in patria. Amen.\n\n(English: O saving Victim, opening wide / The gate of heaven to man below; / Our foes press on from every side: / Thine aid supply, Thy strength bestow.)",
            ],
            [
                'id' => 'h10',
                'number' => 'Hymn 10',
                'title' => 'Immaculate Mary (Lourdes Hymn)',
                'category' => 'Marian',
                'lyrics' => "1. Immaculate Mary, thy praises we sing,\nWho reignest in splendor with Jesus our King.\nAve, ave, ave, Maria!\nAve, ave, ave, Maria!\n\n2. In heaven the blessed thy glory proclaim,\nOn earth we, thy children, invoke thy fair name.\nAve, ave, ave, Maria!\nAve, ave, ave, Maria!\n\n3. We pray for our Mother, the Church upon earth,\nAnd bless, sweetest Lady, the land of our birth.\nAve, ave, ave, Maria!\nAve, ave, ave, Maria!",
            ],
            [
                'id' => 'h11',
                'number' => 'Hymn 11',
                'title' => 'Salve Regina (Hail, Holy Queen)',
                'category' => 'Marian',
                'lyrics' => "Salve, Regina, Mater misericordiae,\nvita, dulcedo, et spes nostra, salve.\nAd te clamamus exsules filii Hevae,\nad te suspiramus, gementes et flentes\nin hac lacrimarum valle.\n\nEia, ergo, advocata nostra, illos tuos\nmisericordes oculos ad nos converte;\net Iesum, benedictum fructum ventris tui,\nnobis post hoc exsilium ostende.\nO clemens, O pia, O dulcis Virgo Maria.",
            ],
            [
                'id' => 'h12',
                'number' => 'Hymn 12',
                'title' => 'Be Thou My Vision',
                'category' => 'Recessional & Youth',
                'lyrics' => "1. Be Thou my Vision, O Lord of my heart;\nNaught be all else to me, save that Thou art—\nThou my best thought, by day or by night,\nWaking or sleeping, Thy presence my light.\n\n2. Be Thou my Wisdom, and Thou my true Word;\nI ever with Thee and Thou with me, Lord;\nThou my great Father, I Thy true son;\nThou in me dwelling, and I with Thee one.\n\n3. High King of Heaven, my victory won,\nMay I reach Heaven's joys, O bright Heaven's Sun!\nHeart of my own heart, whatever befall,\nStill be my Vision, O Ruler of all.",
            ],
            [
                'id' => 'h13',
                'number' => 'Hymn 13',
                'title' => 'Faith of Our Fathers',
                'category' => 'Recessional & Youth',
                'lyrics' => "1. Faith of our fathers, living still\nIn spite of dungeon, fire, and sword,\nO how our hearts beat high with joy\nWhene'er we hear that glorious word!\n\nRefrain:\nFaith of our fathers, holy faith!\nWe will be true to thee till death!\n\n2. Faith of our fathers, we will love\nBoth friend and foe in all our strife,\nAnd preach thee, too, as love knows how,\nBy kindly words and virtuous life.",
            ],
            [
                'id' => 'h14',
                'number' => 'Hymn 14',
                'title' => 'Holy, Holy, Holy! Lord God Almighty',
                'category' => 'Entrance',
                'lyrics' => "1. Holy, Holy, Holy! Lord God Almighty!\nEarly in the morning our song shall rise to Thee;\nHoly, Holy, Holy! Merciful and Mighty!\nGod in Three Persons, blessed Trinity!\n\n2. Holy, Holy, Holy! All the saints adore Thee,\nCasting down their golden crowns around the glassy sea;\nCherubim and seraphim falling down before Thee,\nWho wert, and art, and evermore shalt be.\n\n3. Holy, Holy, Holy! Lord God Almighty!\nAll Thy works shall praise Thy Name, in earth, and sky, and sea;\nHoly, Holy, Holy! Merciful and Mighty!\nGod in Three Persons, blessed Trinity!",
            ],
            [
                'id' => 'h15',
                'number' => 'Hymn 15',
                'title' => 'Praise to the Lord, the Almighty',
                'category' => 'Entrance',
                'lyrics' => "1. Praise to the Lord, the Almighty, the King of creation!\nO my soul, praise Him, for He is thy health and salvation!\nAll ye who hear, now to His temple draw near;\nJoin me in glad adoration!\n\n2. Praise to the Lord, who o'er all things so wondrously reigneth,\nShelters thee under His wings, yea, so gently sustaineth!\nHast thou not seen how thy desires e'er have been\nGranted in what He ordaineth?\n\n3. Praise to the Lord! O let all that is in me adore Him!\nAll that hath life and breath, come now with praises before Him!\nLet the Amen sound from His people again;\nGladly for aye we adore Him.",
            ],
            [
                'id' => 'h16',
                'number' => 'Hymn 16',
                'title' => 'All People That on Earth Do Dwell (Old 100th)',
                'category' => 'Entrance',
                'lyrics' => "1. All people that on earth do dwell,\nSing to the Lord with cheerful voice.\nHim serve with fear, His praise forth tell;\nCome ye before Him and rejoice.\n\n2. Know that the Lord is God indeed;\nWithout our aid He did us make:\nWe are His folk, He doth us feed,\nAnd for His sheep He doth us take.\n\n3. O enter then His gates with praise,\nApproach with joy His courts unto;\nPraise, laud, and bless His Name always,\nFor it is seemly so to do.",
            ],
            [
                'id' => 'h17',
                'number' => 'Hymn 17',
                'title' => 'Come, Thou Almighty King',
                'category' => 'Entrance',
                'lyrics' => "1. Come, Thou Almighty King,\nHelp us Thy Name to sing,\nHelp us to praise!\nFather all-glorious,\nO'er all victorious,\nCome and reign over us,\nAncient of Days!\n\n2. Come, Thou Incarnate Word,\nGird on Thy mighty sword,\nOur prayer attend:\nCome, and Thy people bless,\nAnd give Thy word success;\nSpirit of holiness,\nOn us descend!",
            ],
            [
                'id' => 'h18',
                'number' => 'Hymn 18',
                'title' => 'Kyrie Eleison (Missa de Angelis)',
                'category' => 'Mass Parts',
                'lyrics' => "Kyrie eleison. (x3)\nChriste eleison. (x3)\nKyrie eleison. (x3)\n\n(English: Lord, have mercy. Christ, have mercy. Lord, have mercy.)",
            ],
            [
                'id' => 'h19',
                'number' => 'Hymn 19',
                'title' => 'Gloria in Excelsis Deo (Latin Mass)',
                'category' => 'Mass Parts',
                'lyrics' => "Gloria in excelsis Deo,\net in terra pax hominibus bonae voluntatis.\nLaudamus te, benedicimus te,\nadoramus te, glorificamus te,\ngratias agimus tibi propter magnam gloriam tuam,\nDomine Deus, Rex caelestis, Deus Pater omnipotens.\n\nDomine Fili unigenite, Iesu Christe,\nDomine Deus, Agnus Dei, Filius Patris,\nqui tollis peccata mundi, miserere nobis;\nqui tollis peccata mundi, suscipe deprecationem nostram.\nQui sedes ad dexteram Patris, miserere nobis.\n\nQuoniam tu solus Sanctus, tu solus Dominus,\ntu solus Altissimus, Iesu Christe,\ncum Sancto Spiritu: in gloria Dei Patris. Amen.",
            ],
            [
                'id' => 'h20',
                'number' => 'Hymn 20',
                'title' => 'Sanctus & Agnus Dei (Missa de Angelis)',
                'category' => 'Mass Parts',
                'lyrics' => "Sanctus, Sanctus, Sanctus Dominus Deus Sabaoth.\nPleni sunt caeli et terra gloria tua.\nHosanna in excelsis.\nBenedictus qui venit in nomine Domini.\nHosanna in excelsis.\n\n---\n\nAgnus Dei, qui tollis peccata mundi, miserere nobis.\nAgnus Dei, qui tollis peccata mundi, miserere nobis.\nAgnus Dei, qui tollis peccata mundi, dona nobis pacem.",
            ],
            [
                'id' => 'h21',
                'number' => 'Hymn 21',
                'title' => 'Take My Life, and Let It Be',
                'category' => 'Offertory',
                'lyrics' => "1. Take my life, and let it be\nConsecrated, Lord, to Thee.\nTake my moments and my days;\nLet them flow in ceaseless praise.\n\n2. Take my hands, and let them move\nAt the impulse of Thy love.\nTake my feet, and let them be\nSwift and beautiful for Thee.\n\n3. Take my silver and my gold;\nNot a mite would I withhold.\nTake my intellect, and use\nEvery power as Thou shalt choose.",
            ],
            [
                'id' => 'h22',
                'number' => 'Hymn 22',
                'title' => 'All Things Bright and Beautiful',
                'category' => 'Offertory',
                'lyrics' => "Refrain:\nAll things bright and beautiful,\nAll creatures great and small,\nAll things wise and wonderful,\nThe Lord God made them all.\n\n1. Each little flower that opens,\nEach little bird that sings,\nHe made their glowing colors,\nHe made their tiny wings.\n\n2. The purple-headed mountain,\nThe river running by,\nThe sunset, and the morning\nThat brightens up the sky.",
            ],
            [
                'id' => 'h23',
                'number' => 'Hymn 23',
                'title' => 'Soul of My Saviour (Anima Christi)',
                'category' => 'Communion',
                'lyrics' => "1. Soul of my Saviour, sanctify my breast;\nBody of Christ, be Thou my saving guest;\nBlood of my Saviour, bathe me in Thy tide,\nWash me with water flowing from Thy side.\n\n2. Strength and protection may Thy passion be;\nO blessed Jesus, hear and answer me;\nDeep in Thy wounds, Lord, hide and shelter me;\nSo shall I never, never part from Thee.\n\n3. Guard and defend me from the foe malign;\nIn death's dread moments make me only Thine;\nCall me, and bid me come to Thee on high,\nWhen I may praise Thee with Thy saints for aye.",
            ],
            [
                'id' => 'h24',
                'number' => 'Hymn 24',
                'title' => 'Sweet Sacrament Divine',
                'category' => 'Communion',
                'lyrics' => "1. Sweet Sacrament divine,\nHid in Thine earthly home,\nLo, round Thy lowly shrine,\nWith suppliant hearts we come;\nJesus, to Thee our voice we raise\nIn songs of love and heartfelt praise:\nSweet Sacrament divine.\n\n2. Sweet Sacrament of peace,\nDear home for every heart,\nWhere restless yearnings cease\nAnd sorrows all depart;\nThere in Thine ear all trustfully\nWe tell our tale of misery:\nSweet Sacrament of peace.",
            ],
            [
                'id' => 'h25',
                'number' => 'Hymn 25',
                'title' => 'Jesus, My Lord, My God, My All',
                'category' => 'Communion',
                'lyrics' => "1. Jesus, my Lord, my God, my All,\nHow can I love Thee as I ought?\nAnd how revere this wondrous gift,\nSo far surpassing hope or thought?\n\nRefrain:\nSweet Sacrament, we Thee adore!\nO make us love Thee more and more!\n\n2. Had I but Mary's sinless heart\nTo love Thee with, my dearest King,\nO with what bursts of fervent praise\nThy goodness, Jesus, would I sing!",
            ],
            [
                'id' => 'h26',
                'number' => 'Hymn 26',
                'title' => 'Panis Angelicus (Bread of Angels)',
                'category' => 'Communion',
                'lyrics' => "1. Panis angelicus fit panis hominum;\nDat panis caelicus figuris terminum:\nO res mirabilis! Manducat Dominum\nPauper, servus et humilis.\n\n2. Te trina Deitas unaque poscimus:\nSic nos tu visita, sicut te colimus;\nPer tuas semitas duc nos quo tendimus,\nAd lucem quam inhabitas. Amen.",
            ],
            [
                'id' => 'h27',
                'number' => 'Hymn 27',
                'title' => 'Adoro Te Devote (Godhead Here in Hiding)',
                'category' => 'Adoration & Benediction',
                'lyrics' => "1. Adoro te devote, latens Deitas,\nQuae sub his figuris vere latitas:\nTibi se cor meum totum subicit,\nQuia te contemplans totum deficit.\n\n2. Visus, tactus, gustus in te fallitur,\nSed auditu solo tuto creditur.\nCredo quidquid dixit Dei Filius:\nNil hoc verbo Veritatis verius.\n\n(English: Godhead here in hiding, whom I do adore / Masked by these bare shadows, shape and nothing more, / See, Lord, at Thy service low lies here a heart / Lost, all lost in wonder at the God Thou art.)",
            ],
            [
                'id' => 'h28',
                'number' => 'Hymn 28',
                'title' => 'Holy God, We Praise Thy Name',
                'category' => 'Adoration & Benediction',
                'lyrics' => "1. Holy God, we praise Thy Name;\nLord of all, we bow before Thee!\nAll on earth Thy scepter claim,\nAll in Heaven above adore Thee;\nInfinite Thy vast domain,\nEverlasting is Thy reign.\n\n2. Hark! the loud celestial hymn\nAngel choirs above are raising,\nCherubim and seraphim,\nIn unceasing chorus praising;\nFill the heavens with sweet accord:\nHoly, Holy, Holy, Lord!",
            ],
            [
                'id' => 'h29',
                'number' => 'Hymn 29',
                'title' => 'Hail, Queen of Heaven, the Ocean Star',
                'category' => 'Marian',
                'lyrics' => "1. Hail, Queen of Heaven, the ocean star,\nGuide of the wanderer here below,\nThrown on life's surge, we claim thy care:\nSave us from peril and from woe.\nMother of Christ, star of the sea,\nPray for the wanderer, pray for me.\n\n2. O gentle, chaste, and spotless Maid,\nWe sinners make our prayers through thee;\nRemind thy Son that He has paid\nThe price of our iniquity.\nVirgin most pure, star of the sea,\nPray for the sinner, pray for me.",
            ],
            [
                'id' => 'h30',
                'number' => 'Hymn 30',
                'title' => 'Daily, Daily Sing to Mary',
                'category' => 'Marian',
                'lyrics' => "1. Daily, daily sing to Mary,\nSing, my soul, her praises due;\nAll her feasts her actions worship\nWith the heart's devotion true.\nLost in wondering contemplation,\nBe her majesty confessed:\nCall her Mother, call her Virgin,\nHappy Mother, Virgin blest.\n\n2. She is mighty to deliver;\nCall her, trust her lovingly;\nWhen the tempest rages round thee,\nShe will calm the troubled sea.",
            ],
            [
                'id' => 'h31',
                'number' => 'Hymn 31',
                'title' => 'Regina Caeli (Eastertide Marian Antiphon)',
                'category' => 'Marian',
                'lyrics' => "Regina caeli, laetare, alleluia;\nQuia quem meruisti portare, alleluia,\nResurrexit, sicut dixit, alleluia:\nOra pro nobis Deum, alleluia.\n\nV. Gaude et laetare, Virgo Maria, alleluia.\nR. Quia surrexit Dominus vere, alleluia.",
            ],
            [
                'id' => 'h32',
                'number' => 'Hymn 32',
                'title' => 'O Come, O Come, Emmanuel',
                'category' => 'Advent & Christmas',
                'lyrics' => "1. O come, O come, Emmanuel,\nAnd ransom captive Israel,\nThat mourns in lonely exile here\nUntil the Son of God appear.\n\nRefrain:\nRejoice! Rejoice! Emmanuel\nShall come to thee, O Israel.\n\n2. O come, Thou Rod of Jesse, free\nThine own from Satan's tyranny;\nFrom depths of hell Thy people save,\nAnd give them victory o'er the grave.",
            ],
            [
                'id' => 'h33',
                'number' => 'Hymn 33',
                'title' => 'Adeste Fideles (O Come, All Ye Faithful)',
                'category' => 'Advent & Christmas',
                'lyrics' => "1. Adeste fideles, laeti triumphantes,\nVenite, venite in Bethlehem.\nNatum videte Regem angelorum:\nVenite adoremus, venite adoremus,\nVenite adoremus Dominum.\n\n2. O come, all ye faithful, joyful and triumphant,\nO come ye, O come ye to Bethlehem;\nCome and behold Him, born the King of Angels:\nO come, let us adore Him, O come, let us adore Him,\nO come, let us adore Him, Christ the Lord.",
            ],
            [
                'id' => 'h34',
                'number' => 'Hymn 34',
                'title' => 'Silent Night, Holy Night',
                'category' => 'Advent & Christmas',
                'lyrics' => "1. Silent night, holy night,\nAll is calm, all is bright\nRound yon Virgin Mother and Child.\nHoly Infant so tender and mild,\nSleep in heavenly peace,\nSleep in heavenly peace.\n\n2. Silent night, holy night,\nShepherds quake at the sight;\nGlories stream from heaven afar,\nHeavenly hosts sing Alleluia:\nChrist the Saviour is born!\nChrist the Saviour is born!",
            ],
            [
                'id' => 'h35',
                'number' => 'Hymn 35',
                'title' => 'Joy to the World',
                'category' => 'Advent & Christmas',
                'lyrics' => "1. Joy to the world! the Lord is come:\nLet earth receive her King;\nLet every heart prepare Him room,\nAnd heaven and nature sing,\nAnd heaven and nature sing,\nAnd heaven, and heaven, and nature sing.\n\n2. He rules the world with truth and grace,\nAnd makes the nations prove\nThe glories of His righteousness,\nAnd wonders of His love.",
            ],
            [
                'id' => 'h36',
                'number' => 'Hymn 36',
                'title' => 'Lord, Who Throughout These Forty Days',
                'category' => 'Lent & Holy Week',
                'lyrics' => "1. Lord, who throughout these forty days\nFor us didst fast and pray,\nTeach us with Thee to mourn our sins,\nAnd close by Thee to stay.\n\n2. As Thou didst hunger bear and thirst,\nSo teach us, gracious Lord,\nTo die to self, and chiefly live\nBy Thy most holy Word.\n\n3. Abide with us, that so, this life\nOf suffering overpast,\nAn Easter of unending joy\nWe may attain at last!",
            ],
            [
                'id' => 'h37',
                'number' => 'Hymn 37',
                'title' => 'O Sacred Head, Surrounded',
                'category' => 'Lent & Holy Week',
                'lyrics' => "1. O Sacred Head, surrounded\nBy crown of piercing thorn!\nO bleeding Head, so wounded,\nReviled and put to scorn!\nDeath's pallid hue comes o'er Thee,\nThe glow of life decays,\nYet angel hosts adore Thee,\nAnd tremble as they gaze.\n\n2. In this, Thy bitter passion,\nGood Shepherd, think of me\nWith Thy most sweet compassion,\nUnworthy though I be:\nBeneath Thy cross abiding,\nForever would I rest,\nIn Thy dear love confiding,\nAnd with Thy presence blest.",
            ],
            [
                'id' => 'h38',
                'number' => 'Hymn 38',
                'title' => 'When I Survey the Wondrous Cross',
                'category' => 'Lent & Holy Week',
                'lyrics' => "1. When I survey the wondrous cross\nOn which the Prince of Glory died,\nMy richest gain I count but loss,\nAnd pour contempt on all my pride.\n\n2. See, from His head, His hands, His feet,\nSorrow and love flow mingled down!\nDid e'er such love and sorrow meet,\nOr thorns compose so rich a crown?\n\n3. Were the whole realm of nature mine,\nThat were an offering far too small;\nLove so amazing, so divine,\nDemands my soul, my life, my all.",
            ],
            [
                'id' => 'h39',
                'number' => 'Hymn 39',
                'title' => 'Jesus Christ Is Risen Today',
                'category' => 'Easter & Pentecost',
                'lyrics' => "1. Jesus Christ is risen today, Alleluia!\nOur triumphant holy day, Alleluia!\nWho did once upon the cross, Alleluia!\nSuffer to redeem our loss. Alleluia!\n\n2. Hymns of praise then let us sing, Alleluia!\nUnto Christ, our heavenly King, Alleluia!\nWho endured the cross and grave, Alleluia!\nSinners to redeem and save. Alleluia!",
            ],
            [
                'id' => 'h40',
                'number' => 'Hymn 40',
                'title' => 'Veni Creator Spiritus (Come, Holy Ghost)',
                'category' => 'Easter & Pentecost',
                'lyrics' => "1. Veni, Creator Spiritus,\nMentes tuorum visita,\nImple superna gratia,\nQuae tu creasti pectora.\n\n2. Come, Holy Ghost, Creator blest,\nAnd in our hearts take up Thy rest;\nCome with Thy grace and heavenly aid\nTo fill the hearts which Thou hast made.",
            ],
            [
                'id' => 'h41',
                'number' => 'Hymn 41',
                'title' => 'Crown Him with Many Crowns',
                'category' => 'Recessional & Youth',
                'lyrics' => "1. Crown Him with many crowns,\nThe Lamb upon His throne;\nHark! how the heavenly anthem drowns\nAll music but its own!\nAwake, my soul, and sing\nOf Him who died for thee,\nAnd hail Him as thy matchless King\nThrough all eternity.\n\n2. Crown Him the Lord of love!\nBehold His hands and side,\nRich wounds, yet visible above,\nIn beauty glorified.",
            ],
            [
                'id' => 'h42',
                'number' => 'Hymn 42',
                'title' => 'To God Be the Glory',
                'category' => 'Recessional & Youth',
                'lyrics' => "1. To God be the glory, great things He hath done,\nSo loved He the world that He gave us His Son,\nWho yielded His life an atonement for sin,\nAnd opened the life-gate that all may go in.\n\nRefrain:\nPraise the Lord, praise the Lord,\nLet the earth hear His voice!\nPraise the Lord, praise the Lord,\nLet the people rejoice!\nO come to the Father through Jesus the Son,\nAnd give Him the glory, great things He hath done!",
            ],
            [
                'id' => 'h43',
                'number' => 'Hymn 43',
                'title' => 'Stand Up, Stand Up for Jesus',
                'category' => 'Recessional & Youth',
                'lyrics' => "1. Stand up, stand up for Jesus,\nYe soldiers of the cross;\nLift high His royal banner,\nIt must not suffer loss.\nFrom victory unto victory\nHis army shall He lead,\nTill every foe is vanquished,\nAnd Christ is Lord indeed.",
            ],
            [
                'id' => 'h44',
                'number' => 'Hymn 44',
                'title' => 'Aseda Nka Onyame (Thanks Be to God - Twi)',
                'category' => 'Ghanaian Local',
                'lyrics' => "Refrain:\nAseda nka Onyame,\nAseda nka Ne din kronkron!\nNe dɔ wɔ hɔ daa nyinaa,\nAseda nka Onyame!\n\n1. Momma yɛnto ayeyi dwom,\nMma Otumfoɔ Nyankopɔn;\nƆno na Ɔbɔɔ soro ne asase,\nNe mmɔborɔhunu wɔ hɔ daa.",
            ],
            [
                'id' => 'h45',
                'number' => 'Hymn 45',
                'title' => 'Awurade, Hu Yɛn Mmɔbɔ (Kyrie - Twi)',
                'category' => 'Ghanaian Local',
                'lyrics' => "Awurade, hu yɛn mmɔbɔ,\nAwurade, hu yɛn mmɔbɔ.\nKristo, hu yɛn mmɔbɔ,\nKristo, hu yɛn mmɔbɔ.\nAwurade, hu yɛn mmɔbɔ,\nAwurade, hu yɛn mmɔbɔ.",
            ],
            [
                'id' => 'h46',
                'number' => 'Hymn 46',
                'title' => 'Yesu Ka Yɛn Ho (Jesus Is With Us - Twi)',
                'category' => 'Ghanaian Local',
                'lyrics' => "Refrain:\nYesu ka yɛn ho daa nyinaa,\nYesu ka yɛn ho!\nMma yɛnsuro hwee wɔ wiase mu,\nYesu ka yɛn ho!\n\n1. Sɛ ahum retu na kwan no yɛ den a,\nYesu ka yɛn ho;\nƆbɛkyerɛ yɛn kwan akɔ soro hɔ,\nYesu ka yɛn ho!",
            ],
            [
                'id' => 'h47',
                'number' => 'Hymn 47',
                'title' => 'Miawoezor (Welcome - Ewe Liturgical)',
                'category' => 'Ghanaian Local',
                'lyrics' => "Refrain:\nMiawoezor, miawoezor,\nMiawoezor le Afetɔ la ƒe xɔ me!\n\n1. Miava kple dzidzɔ,\nMiava kple akpedada,\nElabena Afetɔ la nyo,\nEƒe lɔlɔ̃ li tegbee.",
            ],
            [
                'id' => 'h48',
                'number' => 'Hymn 48',
                'title' => 'Onyame Ye (God Is Good - Twi)',
                'category' => 'Ghanaian Local',
                'lyrics' => "Onyame ye, Onyame ye,\nOnyame ye, Ɔyɛ m'agyenkwa.\nMɛda Ne ase daa nyinaa,\nOnyame ye ma me!\n\n(English: God is good, God is good, He is my Saviour; I will thank Him always, God is good to me!)",
            ],
        ];
    }

    /**
     * Curated official Catholic liturgical & doctrinal sources for reading or downloading PDFs.
     *
     * @return list<array{category: string, title: string, publisher: string, description: string, url: string}>
     */
    public static function officialSources(): array
    {
        return [
            [
                'category' => 'GIRM',
                'title' => 'General Instruction of the Roman Missal (Full Text)',
                'publisher' => 'The Holy See (Vatican)',
                'description' => 'Official English editio typica tertia text of the GIRM governing the celebration of Holy Mass.',
                'url' => 'https://www.vatican.va/roman_curia/congregations/ccdds/documents/rc_con_ccdds_doc_20030317_ordinamento-messale_en.html',
            ],
            [
                'category' => 'GIRM',
                'title' => 'GIRM Structured Chapters & Sections',
                'publisher' => 'USCCB',
                'description' => 'Chapter-by-chapter reference for liturgical ministries, postures, vestments, and sanctuary norms.',
                'url' => 'https://www.usccb.org/prayer-and-worship/the-mass/general-instruction-of-the-roman-missal',
            ],
            [
                'category' => 'Roman Missal',
                'title' => 'Order of Mass (Official Ritual Texts & PDFs)',
                'publisher' => 'Liturgy Office (England & Wales)',
                'description' => 'Official Order of Mass texts and printable parish ritual excerpts for servers, choir, and assembly.',
                'url' => 'https://www.liturgyoffice.org.uk/Missal/Text/OrderOfMass.shtml',
            ],
            [
                'category' => 'Roman Missal',
                'title' => 'Order of Mass Guide',
                'publisher' => 'USCCB',
                'description' => 'Complete structure of the Introductory Rites, Liturgy of the Word, Liturgy of the Eucharist, and Concluding Rites.',
                'url' => 'https://www.usccb.org/prayer-and-worship/the-mass/order-of-mass',
            ],
            [
                'category' => 'Ordo',
                'title' => 'Ghana Catholic Bishops’ Conference (National Liturgical Commission)',
                'publisher' => 'CBCGHA',
                'description' => 'Official liturgical directives, pastoral letters, and Ghana National Ordo updates.',
                'url' => 'https://www.cbcgha.org',
            ],
            [
                'category' => 'Ordo',
                'title' => 'Catholic Archdiocese of Accra',
                'publisher' => 'Archdiocese of Accra',
                'description' => 'Archdiocesan liturgical guidelines, local feasts, and parish announcements.',
                'url' => 'https://www.accracatholic.org',
            ],
            [
                'category' => 'Catechism',
                'title' => 'Catechism of the Catholic Church (Full Text)',
                'publisher' => 'The Holy See (Vatican)',
                'description' => 'Complete official Catechism of the Catholic Church for youth formation and study.',
                'url' => 'https://www.vatican.va/archive/ENG0015/_INDEX.HTM',
            ],
        ];
    }
}

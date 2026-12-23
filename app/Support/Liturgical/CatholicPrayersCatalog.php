<?php

declare(strict_types=1);

namespace App\Support\Liturgical;

/**
 * Provides categorized Catholic prayers (English & Latin) and the
 * four sets of Rosary mysteries with weekday assignments.
 */
class CatholicPrayersCatalog
{
    public static function mysteryKeyForWeekday(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            1, 6 => 'joyful',    // Monday & Saturday
            2, 5 => 'sorrowful', // Tuesday & Friday
            4 => 'luminous',     // Thursday
            default => 'glorious', // Sunday & Wednesday
        };
    }

    /**
     * @return array<string, array{title: string, days: string, color: string, description: string, mysteries: array<int, array{number: int, title: string, scripture: string, fruit: string, meditation: string}>}>
     */
    public static function rosaryMysteries(): array
    {
        return [
            'joyful' => [
                'title' => 'The Joyful Mysteries',
                'days' => 'Mondays & Saturdays',
                'color' => 'sky',
                'description' => 'Contemplating the Incarnation and early life of Jesus Christ.',
                'mysteries' => [
                    ['number' => 1, 'title' => 'The Annunciation', 'scripture' => 'Luke 1:26–38', 'fruit' => 'Humility', 'meditation' => 'Mary consents to become the Mother of the Savior.'],
                    ['number' => 2, 'title' => 'The Visitation', 'scripture' => 'Luke 1:39–56', 'fruit' => 'Love of Neighbor', 'meditation' => 'Mary visits Elizabeth and proclaims the Magnificat.'],
                    ['number' => 3, 'title' => 'The Nativity', 'scripture' => 'Luke 2:1–20', 'fruit' => 'Poverty of Spirit', 'meditation' => 'Jesus is born in Bethlehem and laid in a manger.'],
                    ['number' => 4, 'title' => 'The Presentation in the Temple', 'scripture' => 'Luke 2:22–38', 'fruit' => 'Obedience', 'meditation' => 'Simeon and Anna recognize the Child as the Light of the Nations.'],
                    ['number' => 5, 'title' => 'The Finding in the Temple', 'scripture' => 'Luke 2:41–52', 'fruit' => 'Joy in Finding Jesus', 'meditation' => 'After three days, Mary and Joseph find Jesus teaching in the Temple.'],
                ],
            ],
            'luminous' => [
                'title' => 'The Luminous Mysteries',
                'days' => 'Thursdays',
                'color' => 'amber',
                'description' => 'Contemplating the public ministry of Christ, Light of the World.',
                'mysteries' => [
                    ['number' => 1, 'title' => 'The Baptism in the Jordan', 'scripture' => 'Matthew 3:13–17', 'fruit' => 'Openness to the Holy Spirit', 'meditation' => 'The Father proclaims Jesus as His beloved Son as the Spirit descends.'],
                    ['number' => 2, 'title' => 'The Wedding at Cana', 'scripture' => 'John 2:1–12', 'fruit' => 'To Jesus through Mary', 'meditation' => 'At Mary’s intercession, Jesus performs His first sign.'],
                    ['number' => 3, 'title' => 'Proclamation of the Kingdom', 'scripture' => 'Mark 1:14–15', 'fruit' => 'Repentance and Trust', 'meditation' => 'Jesus calls all people to conversion and announces the Gospel.'],
                    ['number' => 4, 'title' => 'The Transfiguration', 'scripture' => 'Luke 9:28–36', 'fruit' => 'Desire for Holiness', 'meditation' => 'Christ reveals His divine glory before Peter, James, and John.'],
                    ['number' => 5, 'title' => 'Institution of the Eucharist', 'scripture' => 'Matthew 26:26–29', 'fruit' => 'Adoration', 'meditation' => 'At the Last Supper, Jesus gives Himself as Bread of Life.'],
                ],
            ],
            'sorrowful' => [
                'title' => 'The Sorrowful Mysteries',
                'days' => 'Tuesdays & Fridays',
                'color' => 'rose',
                'description' => 'Contemplating the Passion and saving sacrifice of Jesus Christ.',
                'mysteries' => [
                    ['number' => 1, 'title' => 'The Agony in the Garden', 'scripture' => 'Luke 22:39–46', 'fruit' => 'Sorrow for Sin', 'meditation' => 'Jesus prays in Gethsemane: "Not my will, but yours be done."'],
                    ['number' => 2, 'title' => 'The Scourging at the Pillar', 'scripture' => 'John 19:1', 'fruit' => 'Purity', 'meditation' => 'Christ endures suffering with meekness for our redemption.'],
                    ['number' => 3, 'title' => 'The Crowning with Thorns', 'scripture' => 'Matthew 27:27–31', 'fruit' => 'Moral Courage', 'meditation' => 'Jesus is mocked as King while remaining the true Sovereign of hearts.'],
                    ['number' => 4, 'title' => 'The Carrying of the Cross', 'scripture' => 'Luke 23:26–32', 'fruit' => 'Patience', 'meditation' => 'Christ walks the way of Calvary, aided by Simon of Cyrene.'],
                    ['number' => 5, 'title' => 'The Crucifixion and Death', 'scripture' => 'John 19:25–30', 'fruit' => 'Perseverance & Forgiveness', 'meditation' => 'Jesus offers His life on the Cross and entrusts Mary to the Church.'],
                ],
            ],
            'glorious' => [
                'title' => 'The Glorious Mysteries',
                'days' => 'Wednesdays & Sundays',
                'color' => 'emerald',
                'description' => 'Contemplating the Resurrection, Ascension, Pentecost, and glory of Mary.',
                'mysteries' => [
                    ['number' => 1, 'title' => 'The Resurrection', 'scripture' => 'Luke 24:1–12', 'fruit' => 'Faith', 'meditation' => 'Christ rises victorious over sin and death on the third day.'],
                    ['number' => 2, 'title' => 'The Ascension', 'scripture' => 'Acts 1:6–11', 'fruit' => 'Hope', 'meditation' => 'Jesus ascends to the Father and sends us as His witnesses.'],
                    ['number' => 3, 'title' => 'The Descent of the Holy Spirit', 'scripture' => 'Acts 2:1–11', 'fruit' => 'Wisdom & Zeal', 'meditation' => 'The Holy Spirit fills the Apostles and Mary at Pentecost.'],
                    ['number' => 4, 'title' => 'The Assumption of Mary', 'scripture' => 'Revelation 12:1', 'fruit' => 'Grace of a Happy Death', 'meditation' => 'The Blessed Virgin Mary is taken body and soul into heavenly glory.'],
                    ['number' => 5, 'title' => 'The Coronation of Mary', 'scripture' => 'Luke 1:48–49', 'fruit' => 'Trust in Mary’s Intercession', 'meditation' => 'Mary is crowned Queen of Heaven and Earth beside her Son.'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{title: string, latinTitle: string, english: string, latin: string}>
     */
    public static function rosaryCorePrayers(): array
    {
        return [
            'sign_of_the_cross' => [
                'title' => 'Sign of the Cross',
                'latinTitle' => 'Signum Crucis',
                'english' => 'In the name of the Father, and of the Son, and of the Holy Spirit. Amen.',
                'latin' => 'In nomine Patris, et Filii, et Spiritus Sancti. Amen.',
            ],
            'apostles_creed' => [
                'title' => 'The Apostles’ Creed',
                'latinTitle' => 'Symbolum Apostolorum',
                'english' => 'I believe in God, the Father Almighty, Creator of heaven and earth, and in Jesus Christ, His only Son, our Lord, who was conceived by the Holy Spirit, born of the Virgin Mary, suffered under Pontius Pilate, was crucified, died and was buried; He descended into hell; on the third day He rose again from the dead; He ascended into heaven, and is seated at the right hand of God the Father Almighty; from there He will come to judge the living and the dead. I believe in the Holy Spirit, the holy Catholic Church, the communion of saints, the forgiveness of sins, the resurrection of the body, and life everlasting. Amen.',
                'latin' => 'Credo in Deum Patrem omnipotentem, Creatorem caeli et terrae. Et in Iesum Christum, Filium eius unicum, Dominum nostrum, qui conceptus est de Spiritu Sancto, natus ex Maria Virgine, passus sub Pontio Pilato, crucifixus, mortuus, et sepultus, descendit ad inferos, tertia die resurrexit a mortuis, ascendit ad caelos, sedet ad dexteram Dei Patris omnipotentis, inde venturus est iudicare vivos et mortuos. Credo in Spiritum Sanctum, sanctam Ecclesiam catholicam, sanctorum communionem, remissionem peccatorum, carnis resurrectionem, vitam aeternam. Amen.',
            ],
            'our_father' => [
                'title' => 'Our Father',
                'latinTitle' => 'Pater Noster',
                'english' => 'Our Father, who art in heaven, hallowed be Thy name; Thy kingdom come; Thy will be done on earth as it is in heaven. Give us this day our daily bread; and forgive us our trespasses as we forgive those who trespass against us; and lead us not into temptation, but deliver us from evil. Amen.',
                'latin' => 'Pater noster, qui es in caelis, sanctificetur nomen tuum. Adveniat regnum tuum. Fiat voluntas tua, sicut in caelo et in terra. Panem nostrum quotidianum da nobis hodie, et dimitte nobis debita nostra sicut et nos dimittimus debitoribus nostris. Et ne nos inducas in tentationem, sed libera nos a malo. Amen.',
            ],
            'hail_mary' => [
                'title' => 'Hail Mary',
                'latinTitle' => 'Ave Maria',
                'english' => 'Hail Mary, full of grace, the Lord is with thee. Blessed art thou among women, and blessed is the fruit of thy womb, Jesus. Holy Mary, Mother of God, pray for us sinners, now and at the hour of our death. Amen.',
                'latin' => 'Ave Maria, gratia plena, Dominus tecum. Benedicta tu in mulieribus, et benedictus fructus ventris tui, Iesus. Sancta Maria, Mater Dei, ora pro nobis peccatoribus, nunc, et in hora mortis nostrae. Amen.',
            ],
            'glory_be' => [
                'title' => 'Glory Be',
                'latinTitle' => 'Gloria Patri',
                'english' => 'Glory be to the Father, and to the Son, and to the Holy Spirit. As it was in the beginning, is now, and ever shall be, world without end. Amen.',
                'latin' => 'Gloria Patri, et Filio, et Spiritui Sancto. Sicut erat in principio, et nunc, et semper, et in saecula saeculorum. Amen.',
            ],
            'fatima_prayer' => [
                'title' => 'Fatima Prayer',
                'latinTitle' => 'Oratio Fatimae',
                'english' => 'O my Jesus, forgive us our sins, save us from the fires of hell, lead all souls to Heaven, especially those most in need of Thy mercy. Amen.',
                'latin' => 'O mi Iesu, dimitte nobis debita nostra, libera nos ab igne inferni, conduc in caelum omnes animas, praesertim illas quae maxime indigent misericordia tua. Amen.',
            ],
            'hail_holy_queen' => [
                'title' => 'Hail, Holy Queen',
                'latinTitle' => 'Salve Regina',
                'english' => 'Hail, holy Queen, Mother of mercy, our life, our sweetness, and our hope. To thee do we cry, poor banished children of Eve. To thee do we send up our sighs, mourning and weeping in this valley of tears. Turn then, most gracious advocate, thine eyes of mercy toward us; and after this our exile, show unto us the blessed fruit of thy womb, Jesus. O clement, O loving, O sweet Virgin Mary. Pray for us, O holy Mother of God, that we may be made worthy of the promises of Christ. Amen.',
                'latin' => 'Salve, Regina, mater misericordiae, vita, dulcedo, et spes nostra, salve. Ad te clamamus exsules filii Hevae. Ad te suspiramus, gementes et flentes in hac lacrimarum valle. Eia, ergo, advocata nostra, illos tuos misericordes oculos ad nos converte. Et Iesum, benedictum fructum ventris tui, nobis post hoc exsilium ostende. O clemens, O pia, O dulcis Virgo Maria. Ora pro nobis, sancta Dei Genetrix, ut digni efficiamur promissionibus Christi. Amen.',
            ],
            'rosary_concluding' => [
                'title' => 'Concluding Rosary Prayer',
                'latinTitle' => 'Oremus',
                'english' => 'O God, whose only begotten Son, by His life, death, and resurrection, has purchased for us the rewards of eternal life, grant, we beseech Thee, that meditating upon these mysteries of the most holy Rosary of the Blessed Virgin Mary, we may imitate what they contain and obtain what they promise, through the same Christ our Lord. Amen.',
                'latin' => 'Deus, cuius Unigenitus per vitam, mortem et resurrectionem suam nobis salutis aeternae praemia comparavit: concede, quaesumus; ut haec mysteria sacratissimo beatae Mariae Virginis Rosario recolentes, et imitemur quod continent, et quod promittunt assequamur. Per eundem Christum Dominum nostrum. Amen.',
            ],
        ];
    }

    /**
     * All prayers & reading slots recordable in the Admin Voice Studio (Rosary + Angelus + Daily Bible Readings).
     *
     * @return array<string, array{title: string, latinTitle: string, english: string, latin: string}>
     */
    public static function studioPrayers(): array
    {
        return array_merge(self::rosaryCorePrayers(), [
            'angelus_full' => [
                'title' => 'The Angelus (Full Prayer)',
                'latinTitle' => 'Angelus Domini (Full)',
                'english' => "V. The Angel of the Lord declared unto Mary.\nR. And she conceived of the Holy Spirit.\nHail Mary...\nV. Behold the handmaid of the Lord.\nR. Be it done unto me according to thy word.\nHail Mary...\nV. And the Word was made flesh.\nR. And dwelt among us.\nHail Mary...\nV. Pray for us, O holy Mother of God.\nR. That we may be made worthy of the promises of Christ.\nLet us pray: Pour forth, we beseech thee, O Lord, thy grace into our hearts...",
                'latin' => "V. Angelus Domini nuntiavit Mariae.\nR. Et concepit de Spiritu Sancto.\nAve Maria...\nV. Ecce ancilla Domini.\nR. Fiat mihi secundum verbum tuum.\nAve Maria...\nV. Et Verbum caro factum est.\nR. Et habitavit in nobis.\nAve Maria...\nV. Ora pro nobis, sancta Dei Genetrix.\nR. Ut digni efficiamur promissionibus Christi.\nOremus: Gratiam tuam, quaesumus, Domine, mentibus nostris infunde...",
            ],
            'angelus_leader' => [
                'title' => 'Angelus — Leader Versicles',
                'latinTitle' => 'Angelus (Versus)',
                'english' => "The Angel of the Lord declared unto Mary. • Behold the handmaid of the Lord. • And the Word was made flesh. • Pray for us, O holy Mother of God. • Let us pray: Pour forth, we beseech thee, O Lord, thy grace into our hearts...",
                'latin' => "Angelus Domini nuntiavit Mariae. • Ecce ancilla Domini. • Et Verbum caro factum est. • Ora pro nobis, sancta Dei Genetrix.",
            ],
            'angelus_response' => [
                'title' => 'Angelus — Congregation Responses',
                'latinTitle' => 'Angelus (Responsa)',
                'english' => "And she conceived of the Holy Spirit. • Be it done unto me according to thy word. • And dwelt among us. • That we may be made worthy of the promises of Christ. • Amen.",
                'latin' => "Et concepit de Spiritu Sancto. • Fiat mihi secundum verbum tuum. • Et habitavit in nobis. • Ut digni efficiamur promissionibus Christi. • Amen.",
            ],
            'bible_first' => [
                'title' => 'Daily Bible — First Reading',
                'latinTitle' => 'Lectio Prima',
                'english' => 'Read today’s First Reading shown in the teleprompter.',
                'latin' => 'Lectio Prima (Today’s First Reading).',
            ],
            'bible_psalm' => [
                'title' => 'Daily Bible — Responsorial Psalm',
                'latinTitle' => 'Psalmus Responsorius',
                'english' => 'Read today’s Responsorial Psalm (with Response) shown in the teleprompter.',
                'latin' => 'Psalmus Responsorius (Today’s Psalm).',
            ],
            'bible_second' => [
                'title' => 'Daily Bible — Second Reading',
                'latinTitle' => 'Lectio Secunda',
                'english' => 'Read today’s Second Reading (Sundays & Solemnities) shown in the teleprompter.',
                'latin' => 'Lectio Secunda (Today’s Second Reading).',
            ],
            'bible_gospel' => [
                'title' => 'Daily Bible — Holy Gospel',
                'latinTitle' => 'Evangelium',
                'english' => 'Read today’s Holy Gospel shown in the teleprompter.',
                'latin' => 'Sanctum Evangelium (Today’s Gospel).',
            ],
        ]);
    }

    /**
     * @return array<int, array{key: string, name: string, description: string, prayers: array<int, array{id: string, title: string, latinTitle: string, occasion: string, english: string, latin: string}>}>
     */
    public static function categories(): array
    {
        $core = self::rosaryCorePrayers();

        return [
            [
                'key' => 'foundational',
                'name' => 'Foundational & Daily Prayers',
                'description' => 'Essential prayers for daily Christian life, family meals, and personal devotion.',
                'prayers' => [
                    array_merge(['id' => 'sign_of_the_cross', 'occasion' => 'Beginning & ending prayer'], $core['sign_of_the_cross']),
                    array_merge(['id' => 'our_father', 'occasion' => 'The Lord’s Prayer'], $core['our_father']),
                    array_merge(['id' => 'hail_mary', 'occasion' => 'Angelic Salutation'], $core['hail_mary']),
                    array_merge(['id' => 'glory_be', 'occasion' => 'Trinitarian Doxology'], $core['glory_be']),
                    [
                        'id' => 'grace_before_meals',
                        'title' => 'Grace Before Meals',
                        'latinTitle' => 'Benedictio Mensae',
                        'occasion' => 'Before eating',
                        'english' => 'Bless us, O Lord, and these Thy gifts, which we are about to receive from Thy bounty, through Christ our Lord. Amen.',
                        'latin' => 'Benedic, Domine, nos et haec tua dona quae de tua largitate sumus sumpturi. Per Christum Dominum nostrum. Amen.',
                    ],
                    [
                        'id' => 'morning_offering',
                        'title' => 'Morning Offering',
                        'latinTitle' => 'Oblatio Matutina',
                        'occasion' => 'Start of the day',
                        'english' => 'O Jesus, through the Immaculate Heart of Mary, I offer You my prayers, works, joys, and sufferings of this day for all the intentions of Your Sacred Heart, in union with the Holy Sacrifice of the Mass throughout the world. Amen.',
                        'latin' => 'Domine Iesu, per Cor Immaculatum Mariae, offero Tibi orationes, opera, gaudia et labores huius diei pro omnibus intentionibus Cordis Tui Sacratissimi. Amen.',
                    ],
                ],
            ],
            [
                'key' => 'creeds',
                'name' => 'Creeds & Acts of Faith',
                'description' => 'Professions of the Catholic faith and prayers of repentance and trust.',
                'prayers' => [
                    array_merge(['id' => 'apostles_creed', 'occasion' => 'Baptismal & Rosary Creed'], $core['apostles_creed']),
                    [
                        'id' => 'nicene_creed',
                        'title' => 'The Nicene Creed',
                        'latinTitle' => 'Symbolum Nicaenum-Constantinopolitanum',
                        'occasion' => 'Sunday & Solemnity Mass',
                        'english' => 'I believe in one God, the Father Almighty, maker of heaven and earth, of all things visible and invisible. I believe in one Lord Jesus Christ, the Only Begotten Son of God, born of the Father before all ages. God from God, Light from Light, true God from true God, begotten, not made, consubstantial with the Father; through him all things were made. For us men and for our salvation he came down from heaven, and by the Holy Spirit was incarnate of the Virgin Mary, and became man. For our sake he was crucified under Pontius Pilate, he suffered death and was buried, and rose again on the third day in accordance with the Scriptures. He ascended into heaven and is seated at the right hand of the Father. He will come again in glory to judge the living and the dead and his kingdom will have no end. I believe in the Holy Spirit, the Lord, the giver of life, who proceeds from the Father and the Son, who with the Father and the Son is adored and glorified, who has spoken through the prophets. I believe in one, holy, catholic and apostolic Church. I confess one Baptism for the forgiveness of sins and I look forward to the resurrection of the dead and the life of the world to come. Amen.',
                        'latin' => 'Credo in unum Deum, Patrem omnipotentem, factorem caeli et terrae, visibilium omnium et invisibilium. Et in unum Dominum Iesum Christum, Filium Dei unigenitum, et ex Patre natum ante omnia saecula. Deum de Deo, lumen de lumine, Deum verum de Deo vero, genitum, non factum, consubstantialem Patri: per quem omnia facta sunt. Qui propter nos homines et propter nostram salutem descendit de caelis. Et incarnatus est de Spiritu Sancto ex Maria Virgine, et homo factus est. Crucifixus etiam pro nobis sub Pontio Pilato; passus et sepultus est, et resurrexit tertia die, secundum Scripturas, et ascendit in caelum, sedet ad dexteram Patris. Et iterum venturus est cum gloria, iudicare vivos et mortuos, cuius regni non erit finis. Et in Spiritum Sanctum, Dominum et vivificantem: qui ex Patre Filioque procedit. Qui cum Patre et Filio simul adoratur et conglorificatur: qui locutus est per prophetas. Et unam, sanctam, catholicam et apostolicam Ecclesiam. Confiteor unum baptisma in remissionem peccatorum. Et exspecto resurrectionem mortuorum, et vitam venturi saeculi. Amen.',
                    ],
                    [
                        'id' => 'act_of_contrition',
                        'title' => 'Act of Contrition',
                        'latinTitle' => 'Actus Contritionis',
                        'occasion' => 'Sacrament of Reconciliation & Night Prayer',
                        'english' => 'O my God, I am heartily sorry for having offended Thee, and I detest all my sins because of Thy just punishments, but most of all because they offend Thee, my God, who art all good and deserving of all my love. I firmly resolve with the help of Thy grace to sin no more and to avoid the near occasion of sin. Amen.',
                        'latin' => 'Deus meus, ex toto corde paenitet me omnium meorum peccatorum, eaque detestor, quia peccando, non solum poenas a Te iuste statutas promeritus sum, sed praesertim quia offendi Te, summum bonum, ac dignum qui super omnia diligaris. Ideo firmiter propono, adiuvante gratia Tua, de cetero me non peccaturum peccandique occasiones proximas fugiturum. Amen.',
                    ],
                ],
            ],
            [
                'key' => 'marian_protection',
                'name' => 'Marian & Protection Prayers',
                'description' => 'Traditional Marian devotions and prayers for spiritual protection and guidance.',
                'prayers' => [
                    array_merge(['id' => 'hail_holy_queen', 'occasion' => 'Closing of the Rosary & Night Prayer'], $core['hail_holy_queen']),
                    [
                        'id' => 'st_michael',
                        'title' => 'Prayer to Saint Michael the Archangel',
                        'latinTitle' => 'Oratio ad Sanctum Michaelem',
                        'occasion' => 'Spiritual protection',
                        'english' => 'Saint Michael the Archangel, defend us in battle. Be our protection against the wickedness and snares of the devil. May God rebuke him, we humbly pray, and do thou, O Prince of the heavenly hosts, by the power of God, thrust into hell Satan and all the evil spirits who prowl about the world seeking the ruin of souls. Amen.',
                        'latin' => 'Sancte Michael Archangele, defende nos in proelio, contra nequitiam et insidias diaboli esto praesidium. Imperet illi Deus, supplices deprecamur: tuque, Princeps militiae caelestis, Satanam aliosque spiritus malignos, qui ad perditionem animarum pervagantur in mundo, divina virtute, in infernum detrude. Amen.',
                    ],
                    [
                        'id' => 'guardian_angel',
                        'title' => 'Prayer to the Guardian Angel',
                        'latinTitle' => 'Angele Dei',
                        'occasion' => 'Daily guidance & protection',
                        'english' => 'Angel of God, my guardian dear, to whom God’s love commits me here, ever this day be at my side, to light and guard, to rule and guide. Amen.',
                        'latin' => 'Angele Dei, qui custos es mei, me tibi commissum pietate superna, hodie illumina, custodi, rege et guberna. Amen.',
                    ],
                    [
                        'id' => 'come_holy_spirit',
                        'title' => 'Come, Holy Spirit',
                        'latinTitle' => 'Veni Sancte Spiritus',
                        'occasion' => 'Before study, service, or meetings',
                        'english' => 'Come, Holy Spirit, fill the hearts of Your faithful and kindle in them the fire of Your love. Send forth Your Spirit and they shall be created, and You shall renew the face of the earth. Amen.',
                        'latin' => 'Veni, Sancte Spiritus, reple tuorum corda fidelium, et tui amoris in eis ignem accende. Emitte Spiritum tuum et creabuntur, et renovabis faciem terrae. Amen.',
                    ],
                    [
                        'id' => 'parish_youth_prayer',
                        'title' => 'St. Cecilia CYC Youth Prayer',
                        'latinTitle' => 'Oratio Iuventutis',
                        'occasion' => 'CYC meetings & youth fellowship',
                        'english' => 'Heavenly Father, bless the youth of St. Cecilia Catholic Church. Grant us the faith to follow Christ, the courage to serve our church with joy, and the wisdom to lead with humility and love, through the intercession of St. Cecilia. Amen.',
                        'latin' => 'Pater caelestis, benedic iuventutem Ecclesiae Sanctae Caeciliae. Da nobis fidem, caritatem et fortitudinem ad serviendum Deo et Ecclesiae. Amen.',
                    ],
                ],
            ],
        ];
    }
}

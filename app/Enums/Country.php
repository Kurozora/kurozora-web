<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;
use Collator;

/**
 * @method static Country Andorra()
 * @method static Country UnitedArabEmirates()
 * @method static Country Afghanistan()
 * @method static Country AntiguaAndBarbuda()
 * @method static Country Anguilla()
 * @method static Country Albania()
 * @method static Country Armenia()
 * @method static Country Angola()
 * @method static Country Antarctica()
 * @method static Country Argentina()
 * @method static Country AmericanSamoa()
 * @method static Country Austria()
 * @method static Country Australia()
 * @method static Country Aruba()
 * @method static Country AlandIslands()
 * @method static Country Azerbaijan()
 * @method static Country BosniaAndHerzegovina()
 * @method static Country Barbados()
 * @method static Country Bangladesh()
 * @method static Country Belgium()
 * @method static Country BurkinaFaso()
 * @method static Country Bulgaria()
 * @method static Country Bahrain()
 * @method static Country Burundi()
 * @method static Country Benin()
 * @method static Country SaintBarthelemy()
 * @method static Country Bermuda()
 * @method static Country BruneiDarussalam()
 * @method static Country Bolivia()
 * @method static Country BonaireSintEustatiusAndSaba()
 * @method static Country Brazil()
 * @method static Country Bahamas()
 * @method static Country Bhutan()
 * @method static Country BouvetIsland()
 * @method static Country Botswana()
 * @method static Country Belarus()
 * @method static Country Belize()
 * @method static Country Canada()
 * @method static Country CocosIslands()
 * @method static Country DemocraticRepublicOfTheCongo()
 * @method static Country CentralAfricanRepublic()
 * @method static Country Congo()
 * @method static Country Switzerland()
 * @method static Country IvoryCoast()
 * @method static Country CookIslands()
 * @method static Country Chile()
 * @method static Country Cameroon()
 * @method static Country China()
 * @method static Country Colombia()
 * @method static Country CostaRica()
 * @method static Country Cuba()
 * @method static Country CaboVerde()
 * @method static Country Curacao()
 * @method static Country ChristmasIsland()
 * @method static Country Cyprus()
 * @method static Country Czechia()
 * @method static Country Germany()
 * @method static Country Djibouti()
 * @method static Country Denmark()
 * @method static Country Dominica()
 * @method static Country DominicanRepublic()
 * @method static Country Algeria()
 * @method static Country Ecuador()
 * @method static Country Estonia()
 * @method static Country Egypt()
 * @method static Country WesternSahara()
 * @method static Country Eritrea()
 * @method static Country Spain()
 * @method static Country Ethiopia()
 * @method static Country Finland()
 * @method static Country Fiji()
 * @method static Country FalklandIslands()
 * @method static Country Micronesia()
 * @method static Country FaroeIslands()
 * @method static Country France()
 * @method static Country Gabon()
 * @method static Country UnitedKingdom()
 * @method static Country Grenada()
 * @method static Country Georgia()
 * @method static Country FrenchGuiana()
 * @method static Country Guernsey()
 * @method static Country Ghana()
 * @method static Country Gibraltar()
 * @method static Country Greenland()
 * @method static Country Gambia()
 * @method static Country Guinea()
 * @method static Country Guadeloupe()
 * @method static Country EquatorialGuinea()
 * @method static Country Greece()
 * @method static Country SouthGeorgiaAndTheSouthSandwichIslands()
 * @method static Country Guatemala()
 * @method static Country Guam()
 * @method static Country GuineaBissau()
 * @method static Country Guyana()
 * @method static Country HongKong()
 * @method static Country HeardIslandAndMcDonaldIslands()
 * @method static Country Honduras()
 * @method static Country Croatia()
 * @method static Country Haiti()
 * @method static Country Hungary()
 * @method static Country Indonesia()
 * @method static Country Ireland()
 * @method static Country Israel()
 * @method static Country IsleOfMan()
 * @method static Country India()
 * @method static Country BritishIndianOceanTerritory()
 * @method static Country Iraq()
 * @method static Country Iran()
 * @method static Country Iceland()
 * @method static Country Italy()
 * @method static Country Jersey()
 * @method static Country Jamaica()
 * @method static Country Jordan()
 * @method static Country Japan()
 * @method static Country Kenya()
 * @method static Country Kyrgyzstan()
 * @method static Country Cambodia()
 * @method static Country Kiribati()
 * @method static Country Comoros()
 * @method static Country SaintKittsAndNevis()
 * @method static Country NorthKorea()
 * @method static Country SouthKorea()
 * @method static Country Kuwait()
 * @method static Country CaymanIslands()
 * @method static Country Kazakhstan()
 * @method static Country Laos()
 * @method static Country Lebanon()
 * @method static Country SaintLucia()
 * @method static Country Liechtenstein()
 * @method static Country SriLanka()
 * @method static Country Liberia()
 * @method static Country Lesotho()
 * @method static Country Lithuania()
 * @method static Country Luxembourg()
 * @method static Country Latvia()
 * @method static Country Libya()
 * @method static Country Morocco()
 * @method static Country Monaco()
 * @method static Country Moldova()
 * @method static Country Montenegro()
 * @method static Country SaintMartin()
 * @method static Country Madagascar()
 * @method static Country MarshallIslands()
 * @method static Country NorthMacedonia()
 * @method static Country Mali()
 * @method static Country Myanmar()
 * @method static Country Mongolia()
 * @method static Country Macao()
 * @method static Country NorthernMarianaIslands()
 * @method static Country Martinique()
 * @method static Country Mauritania()
 * @method static Country Montserrat()
 * @method static Country Malta()
 * @method static Country Mauritius()
 * @method static Country Maldives()
 * @method static Country Malawi()
 * @method static Country Mexico()
 * @method static Country Malaysia()
 * @method static Country Mozambique()
 * @method static Country Namibia()
 * @method static Country NewCaledonia()
 * @method static Country Niger()
 * @method static Country NorfolkIsland()
 * @method static Country Nigeria()
 * @method static Country Nicaragua()
 * @method static Country Netherlands()
 * @method static Country Norway()
 * @method static Country Nepal()
 * @method static Country Nauru()
 * @method static Country Niue()
 * @method static Country NewZealand()
 * @method static Country Oman()
 * @method static Country Panama()
 * @method static Country Peru()
 * @method static Country FrenchPolynesia()
 * @method static Country PapuaNewGuinea()
 * @method static Country Philippines()
 * @method static Country Pakistan()
 * @method static Country Poland()
 * @method static Country SaintPierreAndMiquelon()
 * @method static Country Pitcairn()
 * @method static Country PuertoRico()
 * @method static Country Palestine()
 * @method static Country Portugal()
 * @method static Country Palau()
 * @method static Country Paraguay()
 * @method static Country Qatar()
 * @method static Country Reunion()
 * @method static Country Romania()
 * @method static Country Serbia()
 * @method static Country RussianFederation()
 * @method static Country Rwanda()
 * @method static Country SaudiArabia()
 * @method static Country SolomonIslands()
 * @method static Country Seychelles()
 * @method static Country Sudan()
 * @method static Country Sweden()
 * @method static Country Singapore()
 * @method static Country SaintHelena()
 * @method static Country Slovenia()
 * @method static Country SvalbardAndJanMayen()
 * @method static Country Slovakia()
 * @method static Country SierraLeone()
 * @method static Country SanMarino()
 * @method static Country Senegal()
 * @method static Country Somalia()
 * @method static Country Suriname()
 * @method static Country SouthSudan()
 * @method static Country SaoTomeAndPrincipe()
 * @method static Country ElSalvador()
 * @method static Country SintMaarten()
 * @method static Country SyrianArabRepublic()
 * @method static Country Eswatini()
 * @method static Country TurksAndCaicosIslands()
 * @method static Country Chad()
 * @method static Country FrenchSouthernTerritories()
 * @method static Country Togo()
 * @method static Country Thailand()
 * @method static Country Tajikistan()
 * @method static Country Tokelau()
 * @method static Country TimorLeste()
 * @method static Country Turkmenistan()
 * @method static Country Tunisia()
 * @method static Country Tonga()
 * @method static Country Turkiye()
 * @method static Country TrinidadAndTobago()
 * @method static Country Tuvalu()
 * @method static Country Taiwan()
 * @method static Country Tanzania()
 * @method static Country Ukraine()
 * @method static Country Uganda()
 * @method static Country UnitedStatesMinorOutlyingIslands()
 * @method static Country UnitedStates()
 * @method static Country Uruguay()
 * @method static Country Uzbekistan()
 * @method static Country HolySee()
 * @method static Country SaintVincentAndTheGrenadines()
 * @method static Country Venezuela()
 * @method static Country BritishVirginIslands()
 * @method static Country UnitedStatesVirginIslands()
 * @method static Country VietNam()
 * @method static Country Vanuatu()
 * @method static Country WallisAndFutuna()
 * @method static Country Samoa()
 * @method static Country Yemen()
 * @method static Country Mayotte()
 * @method static Country SouthAfrica()
 * @method static Country Zambia()
 * @method static Country Zimbabwe()
 */
final class Country extends Enum
{
    const string Andorra = 'ad';
    const string UnitedArabEmirates = 'ae';
    const string Afghanistan = 'af';
    const string AntiguaAndBarbuda = 'ag';
    const string Anguilla = 'ai';
    const string Albania = 'al';
    const string Armenia = 'am';
    const string Angola = 'ao';
    const string Antarctica = 'aq';
    const string Argentina = 'ar';
    const string AmericanSamoa = 'as';
    const string Austria = 'at';
    const string Australia = 'au';
    const string Aruba = 'aw';
    const string AlandIslands = 'ax';
    const string Azerbaijan = 'az';
    const string BosniaAndHerzegovina = 'ba';
    const string Barbados = 'bb';
    const string Bangladesh = 'bd';
    const string Belgium = 'be';
    const string BurkinaFaso = 'bf';
    const string Bulgaria = 'bg';
    const string Bahrain = 'bh';
    const string Burundi = 'bi';
    const string Benin = 'bj';
    const string SaintBarthelemy = 'bl';
    const string Bermuda = 'bm';
    const string BruneiDarussalam = 'bn';
    const string Bolivia = 'bo';
    const string BonaireSintEustatiusAndSaba = 'bq';
    const string Brazil = 'br';
    const string Bahamas = 'bs';
    const string Bhutan = 'bt';
    const string BouvetIsland = 'bv';
    const string Botswana = 'bw';
    const string Belarus = 'by';
    const string Belize = 'bz';
    const string Canada = 'ca';
    const string CocosIslands = 'cc';
    const string DemocraticRepublicOfTheCongo = 'cd';
    const string CentralAfricanRepublic = 'cf';
    const string Congo = 'cg';
    const string Switzerland = 'ch';
    const string IvoryCoast = 'ci';
    const string CookIslands = 'ck';
    const string Chile = 'cl';
    const string Cameroon = 'cm';
    const string China = 'cn';
    const string Colombia = 'co';
    const string CostaRica = 'cr';
    const string Cuba = 'cu';
    const string CaboVerde = 'cv';
    const string Curacao = 'cw';
    const string ChristmasIsland = 'cx';
    const string Cyprus = 'cy';
    const string Czechia = 'cz';
    const string Germany = 'de';
    const string Djibouti = 'dj';
    const string Denmark = 'dk';
    const string Dominica = 'dm';
    const string DominicanRepublic = 'do';
    const string Algeria = 'dz';
    const string Ecuador = 'ec';
    const string Estonia = 'ee';
    const string Egypt = 'eg';
    const string WesternSahara = 'eh';
    const string Eritrea = 'er';
    const string Spain = 'es';
    const string Ethiopia = 'et';
    const string Finland = 'fi';
    const string Fiji = 'fj';
    const string FalklandIslands = 'fk';
    const string Micronesia = 'fm';
    const string FaroeIslands = 'fo';
    const string France = 'fr';
    const string Gabon = 'ga';
    const string UnitedKingdom = 'gb';
    const string Grenada = 'gd';
    const string Georgia = 'ge';
    const string FrenchGuiana = 'gf';
    const string Guernsey = 'gg';
    const string Ghana = 'gh';
    const string Gibraltar = 'gi';
    const string Greenland = 'gl';
    const string Gambia = 'gm';
    const string Guinea = 'gn';
    const string Guadeloupe = 'gp';
    const string EquatorialGuinea = 'gq';
    const string Greece = 'gr';
    const string SouthGeorgiaAndTheSouthSandwichIslands = 'gs';
    const string Guatemala = 'gt';
    const string Guam = 'gu';
    const string GuineaBissau = 'gw';
    const string Guyana = 'gy';
    const string HongKong = 'hk';
    const string HeardIslandAndMcDonaldIslands = 'hm';
    const string Honduras = 'hn';
    const string Croatia = 'hr';
    const string Haiti = 'ht';
    const string Hungary = 'hu';
    const string Indonesia = 'id';
    const string Ireland = 'ie';
    const string Israel = 'il';
    const string IsleOfMan = 'im';
    const string India = 'in';
    const string BritishIndianOceanTerritory = 'io';
    const string Iraq = 'iq';
    const string Iran = 'ir';
    const string Iceland = 'is';
    const string Italy = 'it';
    const string Jersey = 'je';
    const string Jamaica = 'jm';
    const string Jordan = 'jo';
    const string Japan = 'jp';
    const string Kenya = 'ke';
    const string Kyrgyzstan = 'kg';
    const string Cambodia = 'kh';
    const string Kiribati = 'ki';
    const string Comoros = 'km';
    const string SaintKittsAndNevis = 'kn';
    const string NorthKorea = 'kp';
    const string SouthKorea = 'kr';
    const string Kuwait = 'kw';
    const string CaymanIslands = 'ky';
    const string Kazakhstan = 'kz';
    const string Laos = 'la';
    const string Lebanon = 'lb';
    const string SaintLucia = 'lc';
    const string Liechtenstein = 'li';
    const string SriLanka = 'lk';
    const string Liberia = 'lr';
    const string Lesotho = 'ls';
    const string Lithuania = 'lt';
    const string Luxembourg = 'lu';
    const string Latvia = 'lv';
    const string Libya = 'ly';
    const string Morocco = 'ma';
    const string Monaco = 'mc';
    const string Moldova = 'md';
    const string Montenegro = 'me';
    const string SaintMartin = 'mf';
    const string Madagascar = 'mg';
    const string MarshallIslands = 'mh';
    const string NorthMacedonia = 'mk';
    const string Mali = 'ml';
    const string Myanmar = 'mm';
    const string Mongolia = 'mn';
    const string Macao = 'mo';
    const string NorthernMarianaIslands = 'mp';
    const string Martinique = 'mq';
    const string Mauritania = 'mr';
    const string Montserrat = 'ms';
    const string Malta = 'mt';
    const string Mauritius = 'mu';
    const string Maldives = 'mv';
    const string Malawi = 'mw';
    const string Mexico = 'mx';
    const string Malaysia = 'my';
    const string Mozambique = 'mz';
    const string Namibia = 'na';
    const string NewCaledonia = 'nc';
    const string Niger = 'ne';
    const string NorfolkIsland = 'nf';
    const string Nigeria = 'ng';
    const string Nicaragua = 'ni';
    const string Netherlands = 'nl';
    const string Norway = 'no';
    const string Nepal = 'np';
    const string Nauru = 'nr';
    const string Niue = 'nu';
    const string NewZealand = 'nz';
    const string Oman = 'om';
    const string Panama = 'pa';
    const string Peru = 'pe';
    const string FrenchPolynesia = 'pf';
    const string PapuaNewGuinea = 'pg';
    const string Philippines = 'ph';
    const string Pakistan = 'pk';
    const string Poland = 'pl';
    const string SaintPierreAndMiquelon = 'pm';
    const string Pitcairn = 'pn';
    const string PuertoRico = 'pr';
    const string Palestine = 'ps';
    const string Portugal = 'pt';
    const string Palau = 'pw';
    const string Paraguay = 'py';
    const string Qatar = 'qa';
    const string Reunion = 're';
    const string Romania = 'ro';
    const string Serbia = 'rs';
    const string RussianFederation = 'ru';
    const string Rwanda = 'rw';
    const string SaudiArabia = 'sa';
    const string SolomonIslands = 'sb';
    const string Seychelles = 'sc';
    const string Sudan = 'sd';
    const string Sweden = 'se';
    const string Singapore = 'sg';
    const string SaintHelena = 'sh';
    const string Slovenia = 'si';
    const string SvalbardAndJanMayen = 'sj';
    const string Slovakia = 'sk';
    const string SierraLeone = 'sl';
    const string SanMarino = 'sm';
    const string Senegal = 'sn';
    const string Somalia = 'so';
    const string Suriname = 'sr';
    const string SouthSudan = 'ss';
    const string SaoTomeAndPrincipe = 'st';
    const string ElSalvador = 'sv';
    const string SintMaarten = 'sx';
    const string SyrianArabRepublic = 'sy';
    const string Eswatini = 'sz';
    const string TurksAndCaicosIslands = 'tc';
    const string Chad = 'td';
    const string FrenchSouthernTerritories = 'tf';
    const string Togo = 'tg';
    const string Thailand = 'th';
    const string Tajikistan = 'tj';
    const string Tokelau = 'tk';
    const string TimorLeste = 'tl';
    const string Turkmenistan = 'tm';
    const string Tunisia = 'tn';
    const string Tonga = 'to';
    const string Turkiye = 'tr';
    const string TrinidadAndTobago = 'tt';
    const string Tuvalu = 'tv';
    const string Taiwan = 'tw';
    const string Tanzania = 'tz';
    const string Ukraine = 'ua';
    const string Uganda = 'ug';
    const string UnitedStatesMinorOutlyingIslands = 'um';
    const string UnitedStates = 'us';
    const string Uruguay = 'uy';
    const string Uzbekistan = 'uz';
    const string HolySee = 'va';
    const string SaintVincentAndTheGrenadines = 'vc';
    const string Venezuela = 've';
    const string BritishVirginIslands = 'vg';
    const string UnitedStatesVirginIslands = 'vi';
    const string VietNam = 'vn';
    const string Vanuatu = 'vu';
    const string WallisAndFutuna = 'wf';
    const string Samoa = 'ws';
    const string Yemen = 'ye';
    const string Mayotte = 'yt';
    const string SouthAfrica = 'za';
    const string Zambia = 'zm';
    const string Zimbabwe = 'zw';

    /**
     * The name and ISO 3166-1 alpha-3 code of every enum member.
     *
     * @var array
     */
    protected static array $details = [
        self::Andorra => ['name' => 'Andorra', 'alpha3' => 'and'],
        self::UnitedArabEmirates => ['name' => 'United Arab Emirates', 'alpha3' => 'are'],
        self::Afghanistan => ['name' => 'Afghanistan', 'alpha3' => 'afg'],
        self::AntiguaAndBarbuda => ['name' => 'Antigua and Barbuda', 'alpha3' => 'atg'],
        self::Anguilla => ['name' => 'Anguilla', 'alpha3' => 'aia'],
        self::Albania => ['name' => 'Albania', 'alpha3' => 'alb'],
        self::Armenia => ['name' => 'Armenia', 'alpha3' => 'arm'],
        self::Angola => ['name' => 'Angola', 'alpha3' => 'ago'],
        self::Antarctica => ['name' => 'Antarctica', 'alpha3' => 'ata'],
        self::Argentina => ['name' => 'Argentina', 'alpha3' => 'arg'],
        self::AmericanSamoa => ['name' => 'American Samoa', 'alpha3' => 'asm'],
        self::Austria => ['name' => 'Austria', 'alpha3' => 'aut'],
        self::Australia => ['name' => 'Australia', 'alpha3' => 'aus'],
        self::Aruba => ['name' => 'Aruba', 'alpha3' => 'abw'],
        self::AlandIslands => ['name' => 'Åland Islands', 'alpha3' => 'ala'],
        self::Azerbaijan => ['name' => 'Azerbaijan', 'alpha3' => 'aze'],
        self::BosniaAndHerzegovina => ['name' => 'Bosnia and Herzegovina', 'alpha3' => 'bih'],
        self::Barbados => ['name' => 'Barbados', 'alpha3' => 'brb'],
        self::Bangladesh => ['name' => 'Bangladesh', 'alpha3' => 'bgd'],
        self::Belgium => ['name' => 'Belgium', 'alpha3' => 'bel'],
        self::BurkinaFaso => ['name' => 'Burkina Faso', 'alpha3' => 'bfa'],
        self::Bulgaria => ['name' => 'Bulgaria', 'alpha3' => 'bgr'],
        self::Bahrain => ['name' => 'Bahrain', 'alpha3' => 'bhr'],
        self::Burundi => ['name' => 'Burundi', 'alpha3' => 'bdi'],
        self::Benin => ['name' => 'Benin', 'alpha3' => 'ben'],
        self::SaintBarthelemy => ['name' => 'Saint Barthélemy', 'alpha3' => 'blm'],
        self::Bermuda => ['name' => 'Bermuda', 'alpha3' => 'bmu'],
        self::BruneiDarussalam => ['name' => 'Brunei Darussalam', 'alpha3' => 'brn'],
        self::Bolivia => ['name' => 'Bolivia', 'alpha3' => 'bol'],
        self::BonaireSintEustatiusAndSaba => ['name' => 'Bonaire, Sint Eustatius and Saba', 'alpha3' => 'bes'],
        self::Brazil => ['name' => 'Brazil', 'alpha3' => 'bra'],
        self::Bahamas => ['name' => 'Bahamas', 'alpha3' => 'bhs'],
        self::Bhutan => ['name' => 'Bhutan', 'alpha3' => 'btn'],
        self::BouvetIsland => ['name' => 'Bouvet Island', 'alpha3' => 'bvt'],
        self::Botswana => ['name' => 'Botswana', 'alpha3' => 'bwa'],
        self::Belarus => ['name' => 'Belarus', 'alpha3' => 'blr'],
        self::Belize => ['name' => 'Belize', 'alpha3' => 'blz'],
        self::Canada => ['name' => 'Canada', 'alpha3' => 'can'],
        self::CocosIslands => ['name' => 'Cocos (Keeling) Islands', 'alpha3' => 'cck'],
        self::DemocraticRepublicOfTheCongo => ['name' => 'Congo, Democratic Republic of the', 'alpha3' => 'cod'],
        self::CentralAfricanRepublic => ['name' => 'Central African Republic', 'alpha3' => 'caf'],
        self::Congo => ['name' => 'Congo', 'alpha3' => 'cog'],
        self::Switzerland => ['name' => 'Switzerland', 'alpha3' => 'che'],
        self::IvoryCoast => ['name' => 'Côte d\'Ivoire', 'alpha3' => 'civ'],
        self::CookIslands => ['name' => 'Cook Islands', 'alpha3' => 'cok'],
        self::Chile => ['name' => 'Chile', 'alpha3' => 'chl'],
        self::Cameroon => ['name' => 'Cameroon', 'alpha3' => 'cmr'],
        self::China => ['name' => 'China', 'alpha3' => 'chn'],
        self::Colombia => ['name' => 'Colombia', 'alpha3' => 'col'],
        self::CostaRica => ['name' => 'Costa Rica', 'alpha3' => 'cri'],
        self::Cuba => ['name' => 'Cuba', 'alpha3' => 'cub'],
        self::CaboVerde => ['name' => 'Cabo Verde', 'alpha3' => 'cpv'],
        self::Curacao => ['name' => 'Curaçao', 'alpha3' => 'cuw'],
        self::ChristmasIsland => ['name' => 'Christmas Island', 'alpha3' => 'cxr'],
        self::Cyprus => ['name' => 'Cyprus', 'alpha3' => 'cyp'],
        self::Czechia => ['name' => 'Czechia', 'alpha3' => 'cze'],
        self::Germany => ['name' => 'Germany', 'alpha3' => 'deu'],
        self::Djibouti => ['name' => 'Djibouti', 'alpha3' => 'dji'],
        self::Denmark => ['name' => 'Denmark', 'alpha3' => 'dnk'],
        self::Dominica => ['name' => 'Dominica', 'alpha3' => 'dma'],
        self::DominicanRepublic => ['name' => 'Dominican Republic', 'alpha3' => 'dom'],
        self::Algeria => ['name' => 'Algeria', 'alpha3' => 'dza'],
        self::Ecuador => ['name' => 'Ecuador', 'alpha3' => 'ecu'],
        self::Estonia => ['name' => 'Estonia', 'alpha3' => 'est'],
        self::Egypt => ['name' => 'Egypt', 'alpha3' => 'egy'],
        self::WesternSahara => ['name' => 'Western Sahara', 'alpha3' => 'esh'],
        self::Eritrea => ['name' => 'Eritrea', 'alpha3' => 'eri'],
        self::Spain => ['name' => 'Spain', 'alpha3' => 'esp'],
        self::Ethiopia => ['name' => 'Ethiopia', 'alpha3' => 'eth'],
        self::Finland => ['name' => 'Finland', 'alpha3' => 'fin'],
        self::Fiji => ['name' => 'Fiji', 'alpha3' => 'fji'],
        self::FalklandIslands => ['name' => 'Falkland Islands (Malvinas)', 'alpha3' => 'flk'],
        self::Micronesia => ['name' => 'Micronesia', 'alpha3' => 'fsm'],
        self::FaroeIslands => ['name' => 'Faroe Islands', 'alpha3' => 'fro'],
        self::France => ['name' => 'France', 'alpha3' => 'fra'],
        self::Gabon => ['name' => 'Gabon', 'alpha3' => 'gab'],
        self::UnitedKingdom => ['name' => 'United Kingdom', 'alpha3' => 'gbr'],
        self::Grenada => ['name' => 'Grenada', 'alpha3' => 'grd'],
        self::Georgia => ['name' => 'Georgia', 'alpha3' => 'geo'],
        self::FrenchGuiana => ['name' => 'French Guiana', 'alpha3' => 'guf'],
        self::Guernsey => ['name' => 'Guernsey', 'alpha3' => 'ggy'],
        self::Ghana => ['name' => 'Ghana', 'alpha3' => 'gha'],
        self::Gibraltar => ['name' => 'Gibraltar', 'alpha3' => 'gib'],
        self::Greenland => ['name' => 'Greenland', 'alpha3' => 'grl'],
        self::Gambia => ['name' => 'Gambia', 'alpha3' => 'gmb'],
        self::Guinea => ['name' => 'Guinea', 'alpha3' => 'gin'],
        self::Guadeloupe => ['name' => 'Guadeloupe', 'alpha3' => 'glp'],
        self::EquatorialGuinea => ['name' => 'Equatorial Guinea', 'alpha3' => 'gnq'],
        self::Greece => ['name' => 'Greece', 'alpha3' => 'grc'],
        self::SouthGeorgiaAndTheSouthSandwichIslands => ['name' => 'South Georgia and the South Sandwich Islands', 'alpha3' => 'sgs'],
        self::Guatemala => ['name' => 'Guatemala', 'alpha3' => 'gtm'],
        self::Guam => ['name' => 'Guam', 'alpha3' => 'gum'],
        self::GuineaBissau => ['name' => 'Guinea-Bissau', 'alpha3' => 'gnb'],
        self::Guyana => ['name' => 'Guyana', 'alpha3' => 'guy'],
        self::HongKong => ['name' => 'Hong Kong', 'alpha3' => 'hkg'],
        self::HeardIslandAndMcDonaldIslands => ['name' => 'Heard Island and McDonald Islands', 'alpha3' => 'hmd'],
        self::Honduras => ['name' => 'Honduras', 'alpha3' => 'hnd'],
        self::Croatia => ['name' => 'Croatia', 'alpha3' => 'hrv'],
        self::Haiti => ['name' => 'Haiti', 'alpha3' => 'hti'],
        self::Hungary => ['name' => 'Hungary', 'alpha3' => 'hun'],
        self::Indonesia => ['name' => 'Indonesia', 'alpha3' => 'idn'],
        self::Ireland => ['name' => 'Ireland', 'alpha3' => 'irl'],
        self::Israel => ['name' => 'Israel', 'alpha3' => 'isr'],
        self::IsleOfMan => ['name' => 'Isle of Man', 'alpha3' => 'imn'],
        self::India => ['name' => 'India', 'alpha3' => 'ind'],
        self::BritishIndianOceanTerritory => ['name' => 'British Indian Ocean Territory', 'alpha3' => 'iot'],
        self::Iraq => ['name' => 'Iraq', 'alpha3' => 'irq'],
        self::Iran => ['name' => 'Iran', 'alpha3' => 'irn'],
        self::Iceland => ['name' => 'Iceland', 'alpha3' => 'isl'],
        self::Italy => ['name' => 'Italy', 'alpha3' => 'ita'],
        self::Jersey => ['name' => 'Jersey', 'alpha3' => 'jey'],
        self::Jamaica => ['name' => 'Jamaica', 'alpha3' => 'jam'],
        self::Jordan => ['name' => 'Jordan', 'alpha3' => 'jor'],
        self::Japan => ['name' => 'Japan', 'alpha3' => 'jpn'],
        self::Kenya => ['name' => 'Kenya', 'alpha3' => 'ken'],
        self::Kyrgyzstan => ['name' => 'Kyrgyzstan', 'alpha3' => 'kgz'],
        self::Cambodia => ['name' => 'Cambodia', 'alpha3' => 'khm'],
        self::Kiribati => ['name' => 'Kiribati', 'alpha3' => 'kir'],
        self::Comoros => ['name' => 'Comoros', 'alpha3' => 'com'],
        self::SaintKittsAndNevis => ['name' => 'Saint Kitts and Nevis', 'alpha3' => 'kna'],
        self::NorthKorea => ['name' => 'North Korea', 'alpha3' => 'prk'],
        self::SouthKorea => ['name' => 'South Korea', 'alpha3' => 'kor'],
        self::Kuwait => ['name' => 'Kuwait', 'alpha3' => 'kwt'],
        self::CaymanIslands => ['name' => 'Cayman Islands', 'alpha3' => 'cym'],
        self::Kazakhstan => ['name' => 'Kazakhstan', 'alpha3' => 'kaz'],
        self::Laos => ['name' => 'Lao People\'s Democratic Republic', 'alpha3' => 'lao'],
        self::Lebanon => ['name' => 'Lebanon', 'alpha3' => 'lbn'],
        self::SaintLucia => ['name' => 'Saint Lucia', 'alpha3' => 'lca'],
        self::Liechtenstein => ['name' => 'Liechtenstein', 'alpha3' => 'lie'],
        self::SriLanka => ['name' => 'Sri Lanka', 'alpha3' => 'lka'],
        self::Liberia => ['name' => 'Liberia', 'alpha3' => 'lbr'],
        self::Lesotho => ['name' => 'Lesotho', 'alpha3' => 'lso'],
        self::Lithuania => ['name' => 'Lithuania', 'alpha3' => 'ltu'],
        self::Luxembourg => ['name' => 'Luxembourg', 'alpha3' => 'lux'],
        self::Latvia => ['name' => 'Latvia', 'alpha3' => 'lva'],
        self::Libya => ['name' => 'Libya', 'alpha3' => 'lby'],
        self::Morocco => ['name' => 'Morocco', 'alpha3' => 'mar'],
        self::Monaco => ['name' => 'Monaco', 'alpha3' => 'mco'],
        self::Moldova => ['name' => 'Moldova', 'alpha3' => 'mda'],
        self::Montenegro => ['name' => 'Montenegro', 'alpha3' => 'mne'],
        self::SaintMartin => ['name' => 'Saint Martin (French part)', 'alpha3' => 'maf'],
        self::Madagascar => ['name' => 'Madagascar', 'alpha3' => 'mdg'],
        self::MarshallIslands => ['name' => 'Marshall Islands', 'alpha3' => 'mhl'],
        self::NorthMacedonia => ['name' => 'North Macedonia', 'alpha3' => 'mkd'],
        self::Mali => ['name' => 'Mali', 'alpha3' => 'mli'],
        self::Myanmar => ['name' => 'Myanmar', 'alpha3' => 'mmr'],
        self::Mongolia => ['name' => 'Mongolia', 'alpha3' => 'mng'],
        self::Macao => ['name' => 'Macao', 'alpha3' => 'mac'],
        self::NorthernMarianaIslands => ['name' => 'Northern Mariana Islands', 'alpha3' => 'mnp'],
        self::Martinique => ['name' => 'Martinique', 'alpha3' => 'mtq'],
        self::Mauritania => ['name' => 'Mauritania', 'alpha3' => 'mrt'],
        self::Montserrat => ['name' => 'Montserrat', 'alpha3' => 'msr'],
        self::Malta => ['name' => 'Malta', 'alpha3' => 'mlt'],
        self::Mauritius => ['name' => 'Mauritius', 'alpha3' => 'mus'],
        self::Maldives => ['name' => 'Maldives', 'alpha3' => 'mdv'],
        self::Malawi => ['name' => 'Malawi', 'alpha3' => 'mwi'],
        self::Mexico => ['name' => 'Mexico', 'alpha3' => 'mex'],
        self::Malaysia => ['name' => 'Malaysia', 'alpha3' => 'mys'],
        self::Mozambique => ['name' => 'Mozambique', 'alpha3' => 'moz'],
        self::Namibia => ['name' => 'Namibia', 'alpha3' => 'nam'],
        self::NewCaledonia => ['name' => 'New Caledonia', 'alpha3' => 'ncl'],
        self::Niger => ['name' => 'Niger', 'alpha3' => 'ner'],
        self::NorfolkIsland => ['name' => 'Norfolk Island', 'alpha3' => 'nfk'],
        self::Nigeria => ['name' => 'Nigeria', 'alpha3' => 'nga'],
        self::Nicaragua => ['name' => 'Nicaragua', 'alpha3' => 'nic'],
        self::Netherlands => ['name' => 'The Netherlands', 'alpha3' => 'nld'],
        self::Norway => ['name' => 'Norway', 'alpha3' => 'nor'],
        self::Nepal => ['name' => 'Nepal', 'alpha3' => 'npl'],
        self::Nauru => ['name' => 'Nauru', 'alpha3' => 'nru'],
        self::Niue => ['name' => 'Niue', 'alpha3' => 'niu'],
        self::NewZealand => ['name' => 'New Zealand', 'alpha3' => 'nzl'],
        self::Oman => ['name' => 'Oman', 'alpha3' => 'omn'],
        self::Panama => ['name' => 'Panama', 'alpha3' => 'pan'],
        self::Peru => ['name' => 'Peru', 'alpha3' => 'per'],
        self::FrenchPolynesia => ['name' => 'French Polynesia', 'alpha3' => 'pyf'],
        self::PapuaNewGuinea => ['name' => 'Papua New Guinea', 'alpha3' => 'png'],
        self::Philippines => ['name' => 'Philippines', 'alpha3' => 'phl'],
        self::Pakistan => ['name' => 'Pakistan', 'alpha3' => 'pak'],
        self::Poland => ['name' => 'Poland', 'alpha3' => 'pol'],
        self::SaintPierreAndMiquelon => ['name' => 'Saint Pierre and Miquelon', 'alpha3' => 'spm'],
        self::Pitcairn => ['name' => 'Pitcairn', 'alpha3' => 'pcn'],
        self::PuertoRico => ['name' => 'Puerto Rico', 'alpha3' => 'pri'],
        self::Palestine => ['name' => 'Palestine', 'alpha3' => 'pse'],
        self::Portugal => ['name' => 'Portugal', 'alpha3' => 'prt'],
        self::Palau => ['name' => 'Palau', 'alpha3' => 'plw'],
        self::Paraguay => ['name' => 'Paraguay', 'alpha3' => 'pry'],
        self::Qatar => ['name' => 'Qatar', 'alpha3' => 'qat'],
        self::Reunion => ['name' => 'Réunion', 'alpha3' => 'reu'],
        self::Romania => ['name' => 'Romania', 'alpha3' => 'rou'],
        self::Serbia => ['name' => 'Serbia', 'alpha3' => 'srb'],
        self::RussianFederation => ['name' => 'Russian Federation', 'alpha3' => 'rus'],
        self::Rwanda => ['name' => 'Rwanda', 'alpha3' => 'rwa'],
        self::SaudiArabia => ['name' => 'Saudi Arabia', 'alpha3' => 'sau'],
        self::SolomonIslands => ['name' => 'Solomon Islands', 'alpha3' => 'slb'],
        self::Seychelles => ['name' => 'Seychelles', 'alpha3' => 'syc'],
        self::Sudan => ['name' => 'Sudan', 'alpha3' => 'sdn'],
        self::Sweden => ['name' => 'Sweden', 'alpha3' => 'swe'],
        self::Singapore => ['name' => 'Singapore', 'alpha3' => 'sgp'],
        self::SaintHelena => ['name' => 'Saint Helena', 'alpha3' => 'shn'],
        self::Slovenia => ['name' => 'Slovenia', 'alpha3' => 'svn'],
        self::SvalbardAndJanMayen => ['name' => 'Svalbard and Jan Mayen', 'alpha3' => 'sjm'],
        self::Slovakia => ['name' => 'Slovakia', 'alpha3' => 'svk'],
        self::SierraLeone => ['name' => 'Sierra Leone', 'alpha3' => 'sle'],
        self::SanMarino => ['name' => 'San Marino', 'alpha3' => 'smr'],
        self::Senegal => ['name' => 'Senegal', 'alpha3' => 'sen'],
        self::Somalia => ['name' => 'Somalia', 'alpha3' => 'som'],
        self::Suriname => ['name' => 'Suriname', 'alpha3' => 'sur'],
        self::SouthSudan => ['name' => 'South Sudan', 'alpha3' => 'ssd'],
        self::SaoTomeAndPrincipe => ['name' => 'Sao Tome and Principe', 'alpha3' => 'stp'],
        self::ElSalvador => ['name' => 'El Salvador', 'alpha3' => 'slv'],
        self::SintMaarten => ['name' => 'Sint Maarten (Dutch part)', 'alpha3' => 'sxm'],
        self::SyrianArabRepublic => ['name' => 'Syrian Arab Republic', 'alpha3' => 'syr'],
        self::Eswatini => ['name' => 'Eswatini', 'alpha3' => 'swz'],
        self::TurksAndCaicosIslands => ['name' => 'Turks and Caicos Islands', 'alpha3' => 'tca'],
        self::Chad => ['name' => 'Chad', 'alpha3' => 'tcd'],
        self::FrenchSouthernTerritories => ['name' => 'French Southern Territories', 'alpha3' => 'atf'],
        self::Togo => ['name' => 'Togo', 'alpha3' => 'tgo'],
        self::Thailand => ['name' => 'Thailand', 'alpha3' => 'tha'],
        self::Tajikistan => ['name' => 'Tajikistan', 'alpha3' => 'tjk'],
        self::Tokelau => ['name' => 'Tokelau', 'alpha3' => 'tkl'],
        self::TimorLeste => ['name' => 'Timor-Leste', 'alpha3' => 'tls'],
        self::Turkmenistan => ['name' => 'Turkmenistan', 'alpha3' => 'tkm'],
        self::Tunisia => ['name' => 'Tunisia', 'alpha3' => 'tun'],
        self::Tonga => ['name' => 'Tonga', 'alpha3' => 'ton'],
        self::Turkiye => ['name' => 'Türkiye', 'alpha3' => 'tur'],
        self::TrinidadAndTobago => ['name' => 'Trinidad and Tobago', 'alpha3' => 'tto'],
        self::Tuvalu => ['name' => 'Tuvalu', 'alpha3' => 'tuv'],
        self::Taiwan => ['name' => 'Taiwan', 'alpha3' => 'twn'],
        self::Tanzania => ['name' => 'Tanzania', 'alpha3' => 'tza'],
        self::Ukraine => ['name' => 'Ukraine', 'alpha3' => 'ukr'],
        self::Uganda => ['name' => 'Uganda', 'alpha3' => 'uga'],
        self::UnitedStatesMinorOutlyingIslands => ['name' => 'United States Minor Outlying Islands', 'alpha3' => 'umi'],
        self::UnitedStates => ['name' => 'United States', 'alpha3' => 'usa'],
        self::Uruguay => ['name' => 'Uruguay', 'alpha3' => 'ury'],
        self::Uzbekistan => ['name' => 'Uzbekistan', 'alpha3' => 'uzb'],
        self::HolySee => ['name' => 'Holy See', 'alpha3' => 'vat'],
        self::SaintVincentAndTheGrenadines => ['name' => 'Saint Vincent and the Grenadines', 'alpha3' => 'vct'],
        self::Venezuela => ['name' => 'Venezuela', 'alpha3' => 'ven'],
        self::BritishVirginIslands => ['name' => 'Virgin Islands (British)', 'alpha3' => 'vgb'],
        self::UnitedStatesVirginIslands => ['name' => 'Virgin Islands (U.S.)', 'alpha3' => 'vir'],
        self::VietNam => ['name' => 'Viet Nam', 'alpha3' => 'vnm'],
        self::Vanuatu => ['name' => 'Vanuatu', 'alpha3' => 'vut'],
        self::WallisAndFutuna => ['name' => 'Wallis and Futuna', 'alpha3' => 'wlf'],
        self::Samoa => ['name' => 'Samoa', 'alpha3' => 'wsm'],
        self::Yemen => ['name' => 'Yemen', 'alpha3' => 'yem'],
        self::Mayotte => ['name' => 'Mayotte', 'alpha3' => 'myt'],
        self::SouthAfrica => ['name' => 'South Africa', 'alpha3' => 'zaf'],
        self::Zambia => ['name' => 'Zambia', 'alpha3' => 'zmb'],
        self::Zimbabwe => ['name' => 'Zimbabwe', 'alpha3' => 'zwe'],
    ];

    /**
     * The display name of one of the enum members.
     *
     * @var string
     */
    public string $name;

    /**
     * The ISO 3166-1 alpha-3 code of one of the enum members.
     *
     * @var string
     */
    public string $alpha3;

    /**
     * Construct an Enum instance.
     *
     * @param mixed $enumValue
     * @return void
     * @throws InvalidEnumMemberException
     */
    public function __construct(mixed $enumValue)
    {
        parent::__construct($enumValue);

        $this->name = Country::getName($enumValue);
        $this->alpha3 = self::$details[$enumValue]['alpha3'];
    }

    /**
     * Get the display name for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getName(mixed $value): string
    {
        return self::$details[$value]['name'];
    }

    /**
     * Get the description for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return self::$details[$value]['name'] ?? parent::getDescription($value);
    }

    /**
     * The display names keyed by value, in alphabetical order.
     *
     * @return array
     */
    public static function names(): array
    {
        $names = array_map(fn (array $details) => $details['name'], self::$details);
        new Collator('en')->asort($names);

        return $names;
    }

    /**
     * Get the indexable data array for the enum member.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->value,
            'iso_3166_3' => $this->alpha3,
        ];
    }
}

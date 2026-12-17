<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;
use Collator;

/**
 * @method static Language Abkhazian()
 * @method static Language Afar()
 * @method static Language Afrikaans()
 * @method static Language Akan()
 * @method static Language Albanian()
 * @method static Language Amharic()
 * @method static Language Arabic()
 * @method static Language Aragonese()
 * @method static Language Armenian()
 * @method static Language Assamese()
 * @method static Language Avaric()
 * @method static Language Avestan()
 * @method static Language Aymara()
 * @method static Language Azerbaijani()
 * @method static Language Bambara()
 * @method static Language Bashkir()
 * @method static Language Basque()
 * @method static Language Belarusian()
 * @method static Language Bengali()
 * @method static Language BihariLanguages()
 * @method static Language Bislama()
 * @method static Language Bosnian()
 * @method static Language Breton()
 * @method static Language Bulgarian()
 * @method static Language Burmese()
 * @method static Language Catalan()
 * @method static Language Chamorro()
 * @method static Language Chechen()
 * @method static Language Chichewa()
 * @method static Language Chinese()
 * @method static Language Chuvash()
 * @method static Language Cornish()
 * @method static Language Corsican()
 * @method static Language Cree()
 * @method static Language Croatian()
 * @method static Language Czech()
 * @method static Language Danish()
 * @method static Language Divehi()
 * @method static Language Dutch()
 * @method static Language Dzongkha()
 * @method static Language English()
 * @method static Language Esperanto()
 * @method static Language Estonian()
 * @method static Language Ewe()
 * @method static Language Faroese()
 * @method static Language Fijian()
 * @method static Language Finnish()
 * @method static Language French()
 * @method static Language Fulah()
 * @method static Language Galician()
 * @method static Language Georgian()
 * @method static Language German()
 * @method static Language Greek()
 * @method static Language Guarani()
 * @method static Language Gujarati()
 * @method static Language Haitian()
 * @method static Language Hausa()
 * @method static Language Hebrew()
 * @method static Language Herero()
 * @method static Language Hindi()
 * @method static Language HiriMotu()
 * @method static Language Hungarian()
 * @method static Language Interlingua()
 * @method static Language Indonesian()
 * @method static Language Interlingue()
 * @method static Language Irish()
 * @method static Language Igbo()
 * @method static Language Inupiaq()
 * @method static Language Ido()
 * @method static Language Icelandic()
 * @method static Language Italian()
 * @method static Language Inuktitut()
 * @method static Language Japanese()
 * @method static Language Javanese()
 * @method static Language Kalaallisut()
 * @method static Language Kannada()
 * @method static Language Kanuri()
 * @method static Language Kashmiri()
 * @method static Language Kazakh()
 * @method static Language CentralKhmer()
 * @method static Language Kikuyu()
 * @method static Language Kinyarwanda()
 * @method static Language Kirghiz()
 * @method static Language Komi()
 * @method static Language Kongo()
 * @method static Language Korean()
 * @method static Language Kurdish()
 * @method static Language Kuanyama()
 * @method static Language Latin()
 * @method static Language Luxembourgish()
 * @method static Language Ganda()
 * @method static Language Limburgan()
 * @method static Language Lingala()
 * @method static Language Lao()
 * @method static Language Lithuanian()
 * @method static Language LubaKatanga()
 * @method static Language Latvian()
 * @method static Language Manx()
 * @method static Language Macedonian()
 * @method static Language Malagasy()
 * @method static Language Malay()
 * @method static Language Malayalam()
 * @method static Language Maltese()
 * @method static Language Maori()
 * @method static Language Marathi()
 * @method static Language Marshallese()
 * @method static Language Mongolian()
 * @method static Language Nauru()
 * @method static Language Navajo()
 * @method static Language NorthNdebele()
 * @method static Language Nepali()
 * @method static Language Ndonga()
 * @method static Language NorwegianBokmal()
 * @method static Language NorwegianNynorsk()
 * @method static Language Norwegian()
 * @method static Language SichuanYi()
 * @method static Language SouthNdebele()
 * @method static Language Occitan()
 * @method static Language Ojibwa()
 * @method static Language ChurchSlavic()
 * @method static Language Oromo()
 * @method static Language Oriya()
 * @method static Language Ossetian()
 * @method static Language Punjabi()
 * @method static Language Pali()
 * @method static Language Persian()
 * @method static Language Polish()
 * @method static Language Pashto()
 * @method static Language Portuguese()
 * @method static Language Quechua()
 * @method static Language Romansh()
 * @method static Language Rundi()
 * @method static Language Romanian()
 * @method static Language Russian()
 * @method static Language Sanskrit()
 * @method static Language Sardinian()
 * @method static Language Sindhi()
 * @method static Language NorthernSami()
 * @method static Language Samoan()
 * @method static Language Sango()
 * @method static Language Serbian()
 * @method static Language Gaelic()
 * @method static Language Shona()
 * @method static Language Sinhala()
 * @method static Language Slovak()
 * @method static Language Slovenian()
 * @method static Language Somali()
 * @method static Language SouthernSotho()
 * @method static Language Spanish()
 * @method static Language Sundanese()
 * @method static Language Swahili()
 * @method static Language Swati()
 * @method static Language Swedish()
 * @method static Language Tamil()
 * @method static Language Telugu()
 * @method static Language Tajik()
 * @method static Language Thai()
 * @method static Language Tigrinya()
 * @method static Language Tibetan()
 * @method static Language Turkmen()
 * @method static Language Tagalog()
 * @method static Language Tswana()
 * @method static Language TongaTongaIslands()
 * @method static Language Turkish()
 * @method static Language Tsonga()
 * @method static Language Tatar()
 * @method static Language Twi()
 * @method static Language Tahitian()
 * @method static Language Uighur()
 * @method static Language Ukrainian()
 * @method static Language Urdu()
 * @method static Language Uzbek()
 * @method static Language Venda()
 * @method static Language Vietnamese()
 * @method static Language Volapuk()
 * @method static Language Walloon()
 * @method static Language Welsh()
 * @method static Language Wolof()
 * @method static Language WesternFrisian()
 * @method static Language Xhosa()
 * @method static Language Yiddish()
 * @method static Language Yoruba()
 * @method static Language ZhuangChuang()
 * @method static Language Zulu()
 */
final class Language extends Enum
{
    const int Abkhazian = 1;
    const int Afar = 2;
    const int Afrikaans = 3;
    const int Akan = 4;
    const int Albanian = 5;
    const int Amharic = 6;
    const int Arabic = 7;
    const int Aragonese = 8;
    const int Armenian = 9;
    const int Assamese = 10;
    const int Avaric = 11;
    const int Avestan = 12;
    const int Aymara = 13;
    const int Azerbaijani = 14;
    const int Bambara = 15;
    const int Bashkir = 16;
    const int Basque = 17;
    const int Belarusian = 18;
    const int Bengali = 19;
    const int BihariLanguages = 20;
    const int Bislama = 21;
    const int Bosnian = 22;
    const int Breton = 23;
    const int Bulgarian = 24;
    const int Burmese = 25;
    const int Catalan = 26;
    const int Chamorro = 27;
    const int Chechen = 28;
    const int Chichewa = 29;
    const int Chinese = 30;
    const int Chuvash = 31;
    const int Cornish = 32;
    const int Corsican = 33;
    const int Cree = 34;
    const int Croatian = 35;
    const int Czech = 36;
    const int Danish = 37;
    const int Divehi = 38;
    const int Dutch = 39;
    const int Dzongkha = 40;
    const int English = 41;
    const int Esperanto = 42;
    const int Estonian = 43;
    const int Ewe = 44;
    const int Faroese = 45;
    const int Fijian = 46;
    const int Finnish = 47;
    const int French = 48;
    const int Fulah = 49;
    const int Galician = 50;
    const int Georgian = 51;
    const int German = 52;
    const int Greek = 53;
    const int Guarani = 54;
    const int Gujarati = 55;
    const int Haitian = 56;
    const int Hausa = 57;
    const int Hebrew = 58;
    const int Herero = 59;
    const int Hindi = 60;
    const int HiriMotu = 61;
    const int Hungarian = 62;
    const int Interlingua = 63;
    const int Indonesian = 64;
    const int Interlingue = 65;
    const int Irish = 66;
    const int Igbo = 67;
    const int Inupiaq = 68;
    const int Ido = 69;
    const int Icelandic = 70;
    const int Italian = 71;
    const int Inuktitut = 72;
    const int Japanese = 73;
    const int Javanese = 74;
    const int Kalaallisut = 75;
    const int Kannada = 76;
    const int Kanuri = 77;
    const int Kashmiri = 78;
    const int Kazakh = 79;
    const int CentralKhmer = 80;
    const int Kikuyu = 81;
    const int Kinyarwanda = 82;
    const int Kirghiz = 83;
    const int Komi = 84;
    const int Kongo = 85;
    const int Korean = 86;
    const int Kurdish = 87;
    const int Kuanyama = 88;
    const int Latin = 89;
    const int Luxembourgish = 90;
    const int Ganda = 91;
    const int Limburgan = 92;
    const int Lingala = 93;
    const int Lao = 94;
    const int Lithuanian = 95;
    const int LubaKatanga = 96;
    const int Latvian = 97;
    const int Manx = 98;
    const int Macedonian = 99;
    const int Malagasy = 100;
    const int Malay = 101;
    const int Malayalam = 102;
    const int Maltese = 103;
    const int Maori = 104;
    const int Marathi = 105;
    const int Marshallese = 106;
    const int Mongolian = 107;
    const int Nauru = 108;
    const int Navajo = 109;
    const int NorthNdebele = 110;
    const int Nepali = 111;
    const int Ndonga = 112;
    const int NorwegianBokmal = 113;
    const int NorwegianNynorsk = 114;
    const int Norwegian = 115;
    const int SichuanYi = 116;
    const int SouthNdebele = 117;
    const int Occitan = 118;
    const int Ojibwa = 119;
    const int ChurchSlavic = 120;
    const int Oromo = 121;
    const int Oriya = 122;
    const int Ossetian = 123;
    const int Punjabi = 124;
    const int Pali = 125;
    const int Persian = 126;
    const int Polish = 127;
    const int Pashto = 128;
    const int Portuguese = 129;
    const int Quechua = 130;
    const int Romansh = 131;
    const int Rundi = 132;
    const int Romanian = 133;
    const int Russian = 134;
    const int Sanskrit = 135;
    const int Sardinian = 136;
    const int Sindhi = 137;
    const int NorthernSami = 138;
    const int Samoan = 139;
    const int Sango = 140;
    const int Serbian = 141;
    const int Gaelic = 142;
    const int Shona = 143;
    const int Sinhala = 144;
    const int Slovak = 145;
    const int Slovenian = 146;
    const int Somali = 147;
    const int SouthernSotho = 148;
    const int Spanish = 149;
    const int Sundanese = 150;
    const int Swahili = 151;
    const int Swati = 152;
    const int Swedish = 153;
    const int Tamil = 154;
    const int Telugu = 155;
    const int Tajik = 156;
    const int Thai = 157;
    const int Tigrinya = 158;
    const int Tibetan = 159;
    const int Turkmen = 160;
    const int Tagalog = 161;
    const int Tswana = 162;
    const int TongaTongaIslands = 163;
    const int Turkish = 164;
    const int Tsonga = 165;
    const int Tatar = 166;
    const int Twi = 167;
    const int Tahitian = 168;
    const int Uighur = 169;
    const int Ukrainian = 170;
    const int Urdu = 171;
    const int Uzbek = 172;
    const int Venda = 173;
    const int Vietnamese = 174;
    const int Volapuk = 175;
    const int Walloon = 176;
    const int Welsh = 177;
    const int Wolof = 178;
    const int WesternFrisian = 179;
    const int Xhosa = 180;
    const int Yiddish = 181;
    const int Yoruba = 182;
    const int ZhuangChuang = 183;
    const int Zulu = 184;

    /**
     * The English name and ISO 639-1 and ISO 639-3 codes of every enum member.
     *
     * @var array
     */
    protected static array $details = [
        self::Abkhazian => ['name' => 'Abkhazian', 'code' => 'ab', 'iso_639_3' => 'abk'],
        self::Afar => ['name' => 'Afar', 'code' => 'aa', 'iso_639_3' => 'aar'],
        self::Afrikaans => ['name' => 'Afrikaans', 'code' => 'af', 'iso_639_3' => 'afr'],
        self::Akan => ['name' => 'Akan', 'code' => 'ak', 'iso_639_3' => 'aka'],
        self::Albanian => ['name' => 'Albanian', 'code' => 'sq', 'iso_639_3' => 'sqi'],
        self::Amharic => ['name' => 'Amharic', 'code' => 'am', 'iso_639_3' => 'amh'],
        self::Arabic => ['name' => 'Arabic', 'code' => 'ar', 'iso_639_3' => 'ara'],
        self::Aragonese => ['name' => 'Aragonese', 'code' => 'an', 'iso_639_3' => 'arg'],
        self::Armenian => ['name' => 'Armenian', 'code' => 'hy', 'iso_639_3' => 'hye'],
        self::Assamese => ['name' => 'Assamese', 'code' => 'as', 'iso_639_3' => 'asm'],
        self::Avaric => ['name' => 'Avaric', 'code' => 'av', 'iso_639_3' => 'ava'],
        self::Avestan => ['name' => 'Avestan', 'code' => 'ae', 'iso_639_3' => 'ave'],
        self::Aymara => ['name' => 'Aymara', 'code' => 'ay', 'iso_639_3' => 'aym'],
        self::Azerbaijani => ['name' => 'Azerbaijani', 'code' => 'az', 'iso_639_3' => 'aze'],
        self::Bambara => ['name' => 'Bambara', 'code' => 'bm', 'iso_639_3' => 'bam'],
        self::Bashkir => ['name' => 'Bashkir', 'code' => 'ba', 'iso_639_3' => 'bak'],
        self::Basque => ['name' => 'Basque', 'code' => 'eu', 'iso_639_3' => 'eus'],
        self::Belarusian => ['name' => 'Belarusian', 'code' => 'be', 'iso_639_3' => 'bel'],
        self::Bengali => ['name' => 'Bengali', 'code' => 'bn', 'iso_639_3' => 'ben'],
        self::BihariLanguages => ['name' => 'Bihari languages', 'code' => 'bh', 'iso_639_3' => 'bih'],
        self::Bislama => ['name' => 'Bislama', 'code' => 'bi', 'iso_639_3' => 'bis'],
        self::Bosnian => ['name' => 'Bosnian', 'code' => 'bs', 'iso_639_3' => 'bos'],
        self::Breton => ['name' => 'Breton', 'code' => 'br', 'iso_639_3' => 'bre'],
        self::Bulgarian => ['name' => 'Bulgarian', 'code' => 'bg', 'iso_639_3' => 'bul'],
        self::Burmese => ['name' => 'Burmese', 'code' => 'my', 'iso_639_3' => 'mya'],
        self::Catalan => ['name' => 'Catalan', 'code' => 'ca', 'iso_639_3' => 'cat'],
        self::Chamorro => ['name' => 'Chamorro', 'code' => 'ch', 'iso_639_3' => 'cha'],
        self::Chechen => ['name' => 'Chechen', 'code' => 'ce', 'iso_639_3' => 'che'],
        self::Chichewa => ['name' => 'Chichewa', 'code' => 'ny', 'iso_639_3' => 'nya'],
        self::Chinese => ['name' => 'Chinese', 'code' => 'zh', 'iso_639_3' => 'zho'],
        self::Chuvash => ['name' => 'Chuvash', 'code' => 'cv', 'iso_639_3' => 'chv'],
        self::Cornish => ['name' => 'Cornish', 'code' => 'kw', 'iso_639_3' => 'cor'],
        self::Corsican => ['name' => 'Corsican', 'code' => 'co', 'iso_639_3' => 'cos'],
        self::Cree => ['name' => 'Cree', 'code' => 'cr', 'iso_639_3' => 'cre'],
        self::Croatian => ['name' => 'Croatian', 'code' => 'hr', 'iso_639_3' => 'hrv'],
        self::Czech => ['name' => 'Czech', 'code' => 'cs', 'iso_639_3' => 'ces'],
        self::Danish => ['name' => 'Danish', 'code' => 'da', 'iso_639_3' => 'dan'],
        self::Divehi => ['name' => 'Divehi', 'code' => 'dv', 'iso_639_3' => 'div'],
        self::Dutch => ['name' => 'Dutch', 'code' => 'nl', 'iso_639_3' => 'nld'],
        self::Dzongkha => ['name' => 'Dzongkha', 'code' => 'dz', 'iso_639_3' => 'dzo'],
        self::English => ['name' => 'English', 'code' => 'en', 'iso_639_3' => 'eng'],
        self::Esperanto => ['name' => 'Esperanto', 'code' => 'eo', 'iso_639_3' => 'epo'],
        self::Estonian => ['name' => 'Estonian', 'code' => 'et', 'iso_639_3' => 'est'],
        self::Ewe => ['name' => 'Ewe', 'code' => 'ee', 'iso_639_3' => 'ewe'],
        self::Faroese => ['name' => 'Faroese', 'code' => 'fo', 'iso_639_3' => 'fao'],
        self::Fijian => ['name' => 'Fijian', 'code' => 'fj', 'iso_639_3' => 'fij'],
        self::Finnish => ['name' => 'Finnish', 'code' => 'fi', 'iso_639_3' => 'fin'],
        self::French => ['name' => 'French', 'code' => 'fr', 'iso_639_3' => 'fra'],
        self::Fulah => ['name' => 'Fulah', 'code' => 'ff', 'iso_639_3' => 'ful'],
        self::Galician => ['name' => 'Galician', 'code' => 'gl', 'iso_639_3' => 'glg'],
        self::Georgian => ['name' => 'Georgian', 'code' => 'ka', 'iso_639_3' => 'kat'],
        self::German => ['name' => 'German', 'code' => 'de', 'iso_639_3' => 'deu'],
        self::Greek => ['name' => 'Greek', 'code' => 'el', 'iso_639_3' => 'ell'],
        self::Guarani => ['name' => 'Guarani', 'code' => 'gn', 'iso_639_3' => 'grn'],
        self::Gujarati => ['name' => 'Gujarati', 'code' => 'gu', 'iso_639_3' => 'guj'],
        self::Haitian => ['name' => 'Haitian', 'code' => 'ht', 'iso_639_3' => 'hat'],
        self::Hausa => ['name' => 'Hausa', 'code' => 'ha', 'iso_639_3' => 'hau'],
        self::Hebrew => ['name' => 'Hebrew', 'code' => 'he', 'iso_639_3' => 'heb'],
        self::Herero => ['name' => 'Herero', 'code' => 'hz', 'iso_639_3' => 'her'],
        self::Hindi => ['name' => 'Hindi', 'code' => 'hi', 'iso_639_3' => 'hin'],
        self::HiriMotu => ['name' => 'Hiri Motu', 'code' => 'ho', 'iso_639_3' => 'hmo'],
        self::Hungarian => ['name' => 'Hungarian', 'code' => 'hu', 'iso_639_3' => 'hun'],
        self::Interlingua => ['name' => 'Interlingua', 'code' => 'ia', 'iso_639_3' => 'ina'],
        self::Indonesian => ['name' => 'Indonesian', 'code' => 'id', 'iso_639_3' => 'ind'],
        self::Interlingue => ['name' => 'Interlingue', 'code' => 'ie', 'iso_639_3' => 'ile'],
        self::Irish => ['name' => 'Irish', 'code' => 'ga', 'iso_639_3' => 'gle'],
        self::Igbo => ['name' => 'Igbo', 'code' => 'ig', 'iso_639_3' => 'ibo'],
        self::Inupiaq => ['name' => 'Inupiaq', 'code' => 'ik', 'iso_639_3' => 'ipk'],
        self::Ido => ['name' => 'Ido', 'code' => 'io', 'iso_639_3' => 'ido'],
        self::Icelandic => ['name' => 'Icelandic', 'code' => 'is', 'iso_639_3' => 'isl'],
        self::Italian => ['name' => 'Italian', 'code' => 'it', 'iso_639_3' => 'ita'],
        self::Inuktitut => ['name' => 'Inuktitut', 'code' => 'iu', 'iso_639_3' => 'iku'],
        self::Japanese => ['name' => 'Japanese', 'code' => 'ja', 'iso_639_3' => 'jpn'],
        self::Javanese => ['name' => 'Javanese', 'code' => 'jv', 'iso_639_3' => 'jav'],
        self::Kalaallisut => ['name' => 'Kalaallisut', 'code' => 'kl', 'iso_639_3' => 'kal'],
        self::Kannada => ['name' => 'Kannada', 'code' => 'kn', 'iso_639_3' => 'kan'],
        self::Kanuri => ['name' => 'Kanuri', 'code' => 'kr', 'iso_639_3' => 'kau'],
        self::Kashmiri => ['name' => 'Kashmiri', 'code' => 'ks', 'iso_639_3' => 'kas'],
        self::Kazakh => ['name' => 'Kazakh', 'code' => 'kk', 'iso_639_3' => 'kaz'],
        self::CentralKhmer => ['name' => 'Central Khmer', 'code' => 'km', 'iso_639_3' => 'khm'],
        self::Kikuyu => ['name' => 'Kikuyu', 'code' => 'ki', 'iso_639_3' => 'kik'],
        self::Kinyarwanda => ['name' => 'Kinyarwanda', 'code' => 'rw', 'iso_639_3' => 'kin'],
        self::Kirghiz => ['name' => 'Kirghiz', 'code' => 'ky', 'iso_639_3' => 'kir'],
        self::Komi => ['name' => 'Komi', 'code' => 'kv', 'iso_639_3' => 'kom'],
        self::Kongo => ['name' => 'Kongo', 'code' => 'kg', 'iso_639_3' => 'kon'],
        self::Korean => ['name' => 'Korean', 'code' => 'ko', 'iso_639_3' => 'kor'],
        self::Kurdish => ['name' => 'Kurdish', 'code' => 'ku', 'iso_639_3' => 'kur'],
        self::Kuanyama => ['name' => 'Kuanyama', 'code' => 'kj', 'iso_639_3' => 'kua'],
        self::Latin => ['name' => 'Latin', 'code' => 'la', 'iso_639_3' => 'lat'],
        self::Luxembourgish => ['name' => 'Luxembourgish', 'code' => 'lb', 'iso_639_3' => 'ltz'],
        self::Ganda => ['name' => 'Ganda', 'code' => 'lg', 'iso_639_3' => 'lug'],
        self::Limburgan => ['name' => 'Limburgan', 'code' => 'li', 'iso_639_3' => 'lim'],
        self::Lingala => ['name' => 'Lingala', 'code' => 'ln', 'iso_639_3' => 'lin'],
        self::Lao => ['name' => 'Lao', 'code' => 'lo', 'iso_639_3' => 'lao'],
        self::Lithuanian => ['name' => 'Lithuanian', 'code' => 'lt', 'iso_639_3' => 'lit'],
        self::LubaKatanga => ['name' => 'Luba-Katanga', 'code' => 'lu', 'iso_639_3' => 'lub'],
        self::Latvian => ['name' => 'Latvian', 'code' => 'lv', 'iso_639_3' => 'lav'],
        self::Manx => ['name' => 'Manx', 'code' => 'gv', 'iso_639_3' => 'glv'],
        self::Macedonian => ['name' => 'Macedonian', 'code' => 'mk', 'iso_639_3' => 'mkd'],
        self::Malagasy => ['name' => 'Malagasy', 'code' => 'mg', 'iso_639_3' => 'mlg'],
        self::Malay => ['name' => 'Malay', 'code' => 'ms', 'iso_639_3' => 'msa'],
        self::Malayalam => ['name' => 'Malayalam', 'code' => 'ml', 'iso_639_3' => 'mal'],
        self::Maltese => ['name' => 'Maltese', 'code' => 'mt', 'iso_639_3' => 'mlt'],
        self::Maori => ['name' => 'Māori', 'code' => 'mi', 'iso_639_3' => 'mri'],
        self::Marathi => ['name' => 'Marathi', 'code' => 'mr', 'iso_639_3' => 'mar'],
        self::Marshallese => ['name' => 'Marshallese', 'code' => 'mh', 'iso_639_3' => 'mah'],
        self::Mongolian => ['name' => 'Mongolian', 'code' => 'mn', 'iso_639_3' => 'mon'],
        self::Nauru => ['name' => 'Nauru', 'code' => 'na', 'iso_639_3' => 'nau'],
        self::Navajo => ['name' => 'Navajo', 'code' => 'nv', 'iso_639_3' => 'nav'],
        self::NorthNdebele => ['name' => 'North Ndebele', 'code' => 'nd', 'iso_639_3' => 'nde'],
        self::Nepali => ['name' => 'Nepali', 'code' => 'ne', 'iso_639_3' => 'nep'],
        self::Ndonga => ['name' => 'Ndonga', 'code' => 'ng', 'iso_639_3' => 'ndo'],
        self::NorwegianBokmal => ['name' => 'Norwegian Bokmål', 'code' => 'nb', 'iso_639_3' => 'nob'],
        self::NorwegianNynorsk => ['name' => 'Norwegian Nynorsk', 'code' => 'nn', 'iso_639_3' => 'nno'],
        self::Norwegian => ['name' => 'Norwegian', 'code' => 'no', 'iso_639_3' => 'nor'],
        self::SichuanYi => ['name' => 'Sichuan Yi', 'code' => 'ii', 'iso_639_3' => 'iii'],
        self::SouthNdebele => ['name' => 'South Ndebele', 'code' => 'nr', 'iso_639_3' => 'nbl'],
        self::Occitan => ['name' => 'Occitan', 'code' => 'oc', 'iso_639_3' => 'oci'],
        self::Ojibwa => ['name' => 'Ojibwa', 'code' => 'oj', 'iso_639_3' => 'oji'],
        self::ChurchSlavic => ['name' => 'Church Slavic', 'code' => 'cu', 'iso_639_3' => 'chu'],
        self::Oromo => ['name' => 'Oromo', 'code' => 'om', 'iso_639_3' => 'orm'],
        self::Oriya => ['name' => 'Oriya', 'code' => 'or', 'iso_639_3' => 'ori'],
        self::Ossetian => ['name' => 'Ossetian', 'code' => 'os', 'iso_639_3' => 'oss'],
        self::Punjabi => ['name' => 'Punjabi', 'code' => 'pa', 'iso_639_3' => 'pan'],
        self::Pali => ['name' => 'Pali', 'code' => 'pi', 'iso_639_3' => 'pli'],
        self::Persian => ['name' => 'Persian', 'code' => 'fa', 'iso_639_3' => 'fas'],
        self::Polish => ['name' => 'Polish', 'code' => 'pl', 'iso_639_3' => 'pol'],
        self::Pashto => ['name' => 'Pashto', 'code' => 'ps', 'iso_639_3' => 'pus'],
        self::Portuguese => ['name' => 'Portuguese', 'code' => 'pt', 'iso_639_3' => 'por'],
        self::Quechua => ['name' => 'Quechua', 'code' => 'qu', 'iso_639_3' => 'que'],
        self::Romansh => ['name' => 'Romansh', 'code' => 'rm', 'iso_639_3' => 'roh'],
        self::Rundi => ['name' => 'Rundi', 'code' => 'rn', 'iso_639_3' => 'run'],
        self::Romanian => ['name' => 'Romanian', 'code' => 'ro', 'iso_639_3' => 'ron'],
        self::Russian => ['name' => 'Russian', 'code' => 'ru', 'iso_639_3' => 'rus'],
        self::Sanskrit => ['name' => 'Sanskrit', 'code' => 'sa', 'iso_639_3' => 'san'],
        self::Sardinian => ['name' => 'Sardinian', 'code' => 'sc', 'iso_639_3' => 'srd'],
        self::Sindhi => ['name' => 'Sindhi', 'code' => 'sd', 'iso_639_3' => 'snd'],
        self::NorthernSami => ['name' => 'Northern Sami', 'code' => 'se', 'iso_639_3' => 'sme'],
        self::Samoan => ['name' => 'Samoan', 'code' => 'sm', 'iso_639_3' => 'smo'],
        self::Sango => ['name' => 'Sango', 'code' => 'sg', 'iso_639_3' => 'sag'],
        self::Serbian => ['name' => 'Serbian', 'code' => 'sr', 'iso_639_3' => 'srp'],
        self::Gaelic => ['name' => 'Gaelic', 'code' => 'gd', 'iso_639_3' => 'gla'],
        self::Shona => ['name' => 'Shona', 'code' => 'sn', 'iso_639_3' => 'sna'],
        self::Sinhala => ['name' => 'Sinhala', 'code' => 'si', 'iso_639_3' => 'sin'],
        self::Slovak => ['name' => 'Slovak', 'code' => 'sk', 'iso_639_3' => 'slk'],
        self::Slovenian => ['name' => 'Slovenian', 'code' => 'sl', 'iso_639_3' => 'slv'],
        self::Somali => ['name' => 'Somali', 'code' => 'so', 'iso_639_3' => 'som'],
        self::SouthernSotho => ['name' => 'Southern Sotho', 'code' => 'st', 'iso_639_3' => 'sot'],
        self::Spanish => ['name' => 'Spanish', 'code' => 'es', 'iso_639_3' => 'spa'],
        self::Sundanese => ['name' => 'Sundanese', 'code' => 'su', 'iso_639_3' => 'sun'],
        self::Swahili => ['name' => 'Swahili', 'code' => 'sw', 'iso_639_3' => 'swa'],
        self::Swati => ['name' => 'Swati', 'code' => 'ss', 'iso_639_3' => 'ssw'],
        self::Swedish => ['name' => 'Swedish', 'code' => 'sv', 'iso_639_3' => 'swe'],
        self::Tamil => ['name' => 'Tamil', 'code' => 'ta', 'iso_639_3' => 'tam'],
        self::Telugu => ['name' => 'Telugu', 'code' => 'te', 'iso_639_3' => 'tel'],
        self::Tajik => ['name' => 'Tajik', 'code' => 'tg', 'iso_639_3' => 'tgk'],
        self::Thai => ['name' => 'Thai', 'code' => 'th', 'iso_639_3' => 'tha'],
        self::Tigrinya => ['name' => 'Tigrinya', 'code' => 'ti', 'iso_639_3' => 'tir'],
        self::Tibetan => ['name' => 'Tibetan', 'code' => 'bo', 'iso_639_3' => 'bod'],
        self::Turkmen => ['name' => 'Turkmen', 'code' => 'tk', 'iso_639_3' => 'tuk'],
        self::Tagalog => ['name' => 'Tagalog', 'code' => 'tl', 'iso_639_3' => 'tgl'],
        self::Tswana => ['name' => 'Tswana', 'code' => 'tn', 'iso_639_3' => 'tsn'],
        self::TongaTongaIslands => ['name' => 'Tonga (Tonga Islands)', 'code' => 'to', 'iso_639_3' => 'ton'],
        self::Turkish => ['name' => 'Turkish', 'code' => 'tr', 'iso_639_3' => 'tur'],
        self::Tsonga => ['name' => 'Tsonga', 'code' => 'ts', 'iso_639_3' => 'tso'],
        self::Tatar => ['name' => 'Tatar', 'code' => 'tt', 'iso_639_3' => 'tat'],
        self::Twi => ['name' => 'Twi', 'code' => 'tw', 'iso_639_3' => 'twi'],
        self::Tahitian => ['name' => 'Tahitian', 'code' => 'ty', 'iso_639_3' => 'tah'],
        self::Uighur => ['name' => 'Uighur', 'code' => 'ug', 'iso_639_3' => 'uig'],
        self::Ukrainian => ['name' => 'Ukrainian', 'code' => 'uk', 'iso_639_3' => 'ukr'],
        self::Urdu => ['name' => 'Urdu', 'code' => 'ur', 'iso_639_3' => 'urd'],
        self::Uzbek => ['name' => 'Uzbek', 'code' => 'uz', 'iso_639_3' => 'uzb'],
        self::Venda => ['name' => 'Venda', 'code' => 've', 'iso_639_3' => 'ven'],
        self::Vietnamese => ['name' => 'Vietnamese', 'code' => 'vi', 'iso_639_3' => 'vie'],
        self::Volapuk => ['name' => 'Volapük', 'code' => 'vo', 'iso_639_3' => 'vol'],
        self::Walloon => ['name' => 'Walloon', 'code' => 'wa', 'iso_639_3' => 'wln'],
        self::Welsh => ['name' => 'Welsh', 'code' => 'cy', 'iso_639_3' => 'cym'],
        self::Wolof => ['name' => 'Wolof', 'code' => 'wo', 'iso_639_3' => 'wol'],
        self::WesternFrisian => ['name' => 'Western Frisian', 'code' => 'fy', 'iso_639_3' => 'fry'],
        self::Xhosa => ['name' => 'Xhosa', 'code' => 'xh', 'iso_639_3' => 'xho'],
        self::Yiddish => ['name' => 'Yiddish', 'code' => 'yi', 'iso_639_3' => 'yid'],
        self::Yoruba => ['name' => 'Yoruba', 'code' => 'yo', 'iso_639_3' => 'yor'],
        self::ZhuangChuang => ['name' => 'Zhuang, Chuang', 'code' => 'za', 'iso_639_3' => 'zha'],
        self::Zulu => ['name' => 'Zulu', 'code' => 'zu', 'iso_639_3' => 'zul'],
    ];

    /**
     * The other names importers give some languages.
     *
     * @var array
     */
    protected static array $aliases = [
        'cantonese' => self::Chinese,
        'mandarin' => self::Chinese,
        'portuguese (br)' => self::Portuguese,
    ];

    /**
     * The English name of one of the enum members.
     *
     * @var string
     */
    public string $name;

    /**
     * The ISO 639-1 code of one of the enum members.
     *
     * @var string
     */
    public string $code;

    /**
     * The ISO 639-3 code of one of the enum members.
     *
     * @var string
     */
    public string $iso_639_3;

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

        $this->name = Language::getName($enumValue);
        $this->code = self::$details[$enumValue]['code'];
        $this->iso_639_3 = self::$details[$enumValue]['iso_639_3'];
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
     * Get the enum member with the given ISO 639-1 code.
     *
     * @param string|null $code
     * @return Language|null
     */
    public static function fromCode(?string $code): ?Language
    {
        $value = array_search(mb_strtolower(trim((string) $code)), self::codes(), true);

        return $value === false ? null : Language::fromValue($value);
    }

    /**
     * Get the enum member with the given ISO 639-3 code.
     *
     * @param string|null $code
     * @return Language|null
     */
    public static function fromIso6393(?string $code): ?Language
    {
        $value = array_search(mb_strtolower(trim((string) $code)), array_map(fn (array $details) => $details['iso_639_3'], self::$details), true);

        return $value === false ? null : Language::fromValue($value);
    }

    /**
     * Get the enum member with the given English name.
     *
     * @param string $name
     * @return Language|null
     */
    public static function fromName(string $name): ?Language
    {
        $name = mb_strtolower(trim($name));
        $value = array_search($name, array_map('mb_strtolower', self::names()), true);
        $value = $value === false ? (self::$aliases[$name] ?? false) : $value;

        return $value === false ? null : Language::fromValue($value);
    }

    /**
     * The English names keyed by value, in alphabetical order.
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
     * The English names keyed by ISO 639-1 code, in alphabetical order.
     *
     * @return array
     */
    public static function namesByCode(): array
    {
        $names = self::names();

        return array_combine(array_map(fn (int $value) => self::$details[$value]['code'], array_keys($names)), $names);
    }

    /**
     * The ISO 639-1 codes keyed by value.
     *
     * @return array
     */
    public static function codes(): array
    {
        return array_map(fn (array $details) => $details['code'], self::$details);
    }

    /**
     * Get the indexable data array for the enum member.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->value,
            'name' => $this->name,
            'code' => $this->code,
            'iso_639_3' => $this->iso_639_3,
        ];
    }
}

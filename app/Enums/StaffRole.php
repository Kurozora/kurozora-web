<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;
use Collator;

/**
 * @method static StaffRole Other()
 * @method static StaffRole ADRDirector()
 * @method static StaffRole AnimationCharacterDesign()
 * @method static StaffRole AnimationCheck()
 * @method static StaffRole AnimationDirector()
 * @method static StaffRole AnimationDirectorAssistant()
 * @method static StaffRole AnimationProducer()
 * @method static StaffRole AnimationProduction()
 * @method static StaffRole AnimationProductionAssistance()
 * @method static StaffRole AnimationSupervision()
 * @method static StaffRole Animator()
 * @method static StaffRole Art()
 * @method static StaffRole ArtAssistant()
 * @method static StaffRole ArtDirector()
 * @method static StaffRole ArtDirectorAssistant()
 * @method static StaffRole ArtSetting()
 * @method static StaffRole Assistance()
 * @method static StaffRole AssistantAnimationDirector()
 * @method static StaffRole AssistantDirector()
 * @method static StaffRole AssistantEngineer()
 * @method static StaffRole AssistantEpisodeDirector()
 * @method static StaffRole AssistantProducer()
 * @method static StaffRole AssistantProductionCoordinator()
 * @method static StaffRole AssociateCastingDirector()
 * @method static StaffRole AssociateProducer()
 * @method static StaffRole AudioRecording()
 * @method static StaffRole AudioRecordingAdjustment()
 * @method static StaffRole AudioRecordingAssistant()
 * @method static StaffRole AudioRecordingDirection()
 * @method static StaffRole AudioRecordingProduction()
 * @method static StaffRole AudioRecordingStudio()
 * @method static StaffRole BackgroundArt()
 * @method static StaffRole BackgroundArtProcessing()
 * @method static StaffRole CastingDirector()
 * @method static StaffRole CellInspection()
 * @method static StaffRole CGIDirector()
 * @method static StaffRole CGIProducer()
 * @method static StaffRole CGIProduction()
 * @method static StaffRole CGIProductionDesk()
 * @method static StaffRole CGIProductionManagerAssistant()
 * @method static StaffRole CharacterDesign()
 * @method static StaffRole ChiefAnimationDirector()
 * @method static StaffRole ChiefAnimationSupervisor()
 * @method static StaffRole ChiefDirector()
 * @method static StaffRole ChiefProducer()
 * @method static StaffRole ChiefProductionAdvancement()
 * @method static StaffRole ChiefSupervision()
 * @method static StaffRole CoDirector()
 * @method static StaffRole ColorDesign()
 * @method static StaffRole ColorDesignAssistance()
 * @method static StaffRole ColorSetting()
 * @method static StaffRole ColorSpecificationInspection()
 * @method static StaffRole Composer()
 * @method static StaffRole ConceptDesign()
 * @method static StaffRole CoProducer()
 * @method static StaffRole CreativeProducer()
 * @method static StaffRole Creator()
 * @method static StaffRole CreatureDesign()
 * @method static StaffRole Design()
 * @method static StaffRole DesignManager()
 * @method static StaffRole DesignProduction()
 * @method static StaffRole DialogueEditing()
 * @method static StaffRole DigitalColoring()
 * @method static StaffRole DigitalDirector()
 * @method static StaffRole DigitalPaint()
 * @method static StaffRole DigitalPhotography()
 * @method static StaffRole DigitalProduction()
 * @method static StaffRole Director()
 * @method static StaffRole DirectorOfDigitalPhotography()
 * @method static StaffRole DirectorOfPhotography()
 * @method static StaffRole DVDProducer()
 * @method static StaffRole Editing()
 * @method static StaffRole Editor()
 * @method static StaffRole EditorAssistant()
 * @method static StaffRole EpisodeDirector()
 * @method static StaffRole ExecutiveProducer()
 * @method static StaffRole Film()
 * @method static StaffRole FilmEditing()
 * @method static StaffRole FilmProcessing()
 * @method static StaffRole FinancialProduction()
 * @method static StaffRole GeneralManager()
 * @method static StaffRole HDEditor()
 * @method static StaffRole ImageBoard()
 * @method static StaffRole InBetweenAnimation()
 * @method static StaffRole InBetweenAnimationAssistance()
 * @method static StaffRole InBetweenAnimationCheck()
 * @method static StaffRole InBetweenAnimationInspection()
 * @method static StaffRole InsertedSongPerformance()
 * @method static StaffRole KeyAnimation()
 * @method static StaffRole Layout()
 * @method static StaffRole LogoDesign()
 * @method static StaffRole Lyrics()
 * @method static StaffRole MainAnimator()
 * @method static StaffRole MainTitleDesign()
 * @method static StaffRole MainTitlePhotography()
 * @method static StaffRole MechanicalDesign()
 * @method static StaffRole Music()
 * @method static StaffRole MusicArrangement()
 * @method static StaffRole MusicAssistance()
 * @method static StaffRole MusicDirector()
 * @method static StaffRole MusicEngineer()
 * @method static StaffRole MusicManager()
 * @method static StaffRole MusicProducer()
 * @method static StaffRole MusicProduction()
 * @method static StaffRole MusicProductionAssistance()
 * @method static StaffRole OnlineEditingSupervision()
 * @method static StaffRole OnlineEditor()
 * @method static StaffRole OnlineEditorManager()
 * @method static StaffRole OpeningAnimation()
 * @method static StaffRole OriginalCharacterDesign()
 * @method static StaffRole OriginalCreator()
 * @method static StaffRole OriginalIllustration()
 * @method static StaffRole OriginalStory()
 * @method static StaffRole Photography()
 * @method static StaffRole PhotographyAssistance()
 * @method static StaffRole Planning()
 * @method static StaffRole PlanningCooperation()
 * @method static StaffRole PlanningManager()
 * @method static StaffRole PlanningProducer()
 * @method static StaffRole PostProductionAssistant()
 * @method static StaffRole PrincipleDrawing()
 * @method static StaffRole Producer()
 * @method static StaffRole Production()
 * @method static StaffRole ProductionAssistant()
 * @method static StaffRole ProductionControl()
 * @method static StaffRole ProductionCoordination()
 * @method static StaffRole ProductionDesk()
 * @method static StaffRole ProductionManager()
 * @method static StaffRole ProductionOfficeWork()
 * @method static StaffRole ProductionStudio()
 * @method static StaffRole Promotion()
 * @method static StaffRole PropDesign()
 * @method static StaffRole Publication()
 * @method static StaffRole Publicity()
 * @method static StaffRole PublicityAssistance()
 * @method static StaffRole Recording()
 * @method static StaffRole RecordingAssistant()
 * @method static StaffRole RecordingEngineer()
 * @method static StaffRole ReRecordingMixing()
 * @method static StaffRole Screenplay()
 * @method static StaffRole Script()
 * @method static StaffRole SecondKeyAnimation()
 * @method static StaffRole SellingAgency()
 * @method static StaffRole SeriesComposition()
 * @method static StaffRole SeriesCompositionAssistant()
 * @method static StaffRole SeriesDirector()
 * @method static StaffRole SeriesEpisodeDirector()
 * @method static StaffRole SeriesProductionDirector()
 * @method static StaffRole SetDesign()
 * @method static StaffRole Setting()
 * @method static StaffRole SettingManager()
 * @method static StaffRole SettingProduction()
 * @method static StaffRole Sound()
 * @method static StaffRole SoundDirector()
 * @method static StaffRole SoundEffects()
 * @method static StaffRole SoundManager()
 * @method static StaffRole SoundMixer()
 * @method static StaffRole SoundProduction()
 * @method static StaffRole SoundSupervisor()
 * @method static StaffRole SoundWorkManager()
 * @method static StaffRole SpecialEffects()
 * @method static StaffRole Sponsor()
 * @method static StaffRole Spotting()
 * @method static StaffRole Story()
 * @method static StaffRole StoryAndArt()
 * @method static StaffRole StoryComposition()
 * @method static StaffRole Storyboard()
 * @method static StaffRole Supervision()
 * @method static StaffRole ThemeSongArrangement()
 * @method static StaffRole ThemeSongComposition()
 * @method static StaffRole ThemeSongLyrics()
 * @method static StaffRole ThemeSongPerformance()
 * @method static StaffRole Titling()
 * @method static StaffRole TouchUp()
 * @method static StaffRole TouchUpAssistance()
 * @method static StaffRole TouchUpInspection()
 * @method static StaffRole TouchUpManager()
 * @method static StaffRole TwoDimensionalEffects()
 * @method static StaffRole TwoDimensionalEffectsChief()
 * @method static StaffRole Vocal()
 * @method static StaffRole QualityAssurance()
 * @method static StaffRole Translator()
 */
final class StaffRole extends Enum
{
    const int Other = 1;
    const int ADRDirector = 2;
    const int AnimationCharacterDesign = 3;
    const int AnimationCheck = 4;
    const int AnimationDirector = 5;
    const int AnimationDirectorAssistant = 6;
    const int AnimationProducer = 7;
    const int AnimationProduction = 8;
    const int AnimationProductionAssistance = 9;
    const int AnimationSupervision = 10;
    const int Animator = 11;
    const int Art = 12;
    const int ArtAssistant = 13;
    const int ArtDirector = 14;
    const int ArtDirectorAssistant = 15;
    const int ArtSetting = 16;
    const int Assistance = 17;
    const int AssistantAnimationDirector = 18;
    const int AssistantDirector = 19;
    const int AssistantEngineer = 20;
    const int AssistantEpisodeDirector = 21;
    const int AssistantProducer = 22;
    const int AssistantProductionCoordinator = 23;
    const int AssociateCastingDirector = 24;
    const int AssociateProducer = 25;
    const int AudioRecording = 26;
    const int AudioRecordingAdjustment = 27;
    const int AudioRecordingAssistant = 28;
    const int AudioRecordingDirection = 29;
    const int AudioRecordingProduction = 30;
    const int AudioRecordingStudio = 31;
    const int BackgroundArt = 32;
    const int BackgroundArtProcessing = 33;
    const int CastingDirector = 34;
    const int CellInspection = 35;
    const int CGIDirector = 36;
    const int CGIProducer = 37;
    const int CGIProduction = 38;
    const int CGIProductionDesk = 39;
    const int CGIProductionManagerAssistant = 40;
    const int CharacterDesign = 41;
    const int ChiefAnimationDirector = 42;
    const int ChiefAnimationSupervisor = 43;
    const int ChiefDirector = 44;
    const int ChiefProducer = 45;
    const int ChiefProductionAdvancement = 46;
    const int ChiefSupervision = 47;
    const int CoDirector = 48;
    const int ColorDesign = 49;
    const int ColorDesignAssistance = 50;
    const int ColorSetting = 51;
    const int ColorSpecificationInspection = 52;
    const int Composer = 53;
    const int ConceptDesign = 54;
    const int CoProducer = 55;
    const int CreativeProducer = 56;
    const int Creator = 57;
    const int CreatureDesign = 58;
    const int Design = 59;
    const int DesignManager = 60;
    const int DesignProduction = 61;
    const int DialogueEditing = 62;
    const int DigitalColoring = 63;
    const int DigitalDirector = 64;
    const int DigitalPaint = 65;
    const int DigitalPhotography = 66;
    const int DigitalProduction = 67;
    const int Director = 68;
    const int DirectorOfDigitalPhotography = 69;
    const int DirectorOfPhotography = 70;
    const int DVDProducer = 71;
    const int Editing = 72;
    const int Editor = 73;
    const int EditorAssistant = 74;
    const int EpisodeDirector = 75;
    const int ExecutiveProducer = 76;
    const int Film = 77;
    const int FilmEditing = 78;
    const int FilmProcessing = 79;
    const int FinancialProduction = 80;
    const int GeneralManager = 81;
    const int HDEditor = 82;
    const int ImageBoard = 83;
    const int InBetweenAnimation = 84;
    const int InBetweenAnimationAssistance = 85;
    const int InBetweenAnimationCheck = 86;
    const int InBetweenAnimationInspection = 87;
    const int InsertedSongPerformance = 88;
    const int KeyAnimation = 89;
    const int Layout = 90;
    const int LogoDesign = 91;
    const int Lyrics = 92;
    const int MainAnimator = 93;
    const int MainTitleDesign = 94;
    const int MainTitlePhotography = 95;
    const int MechanicalDesign = 96;
    const int Music = 97;
    const int MusicArrangement = 98;
    const int MusicAssistance = 99;
    const int MusicDirector = 100;
    const int MusicEngineer = 101;
    const int MusicManager = 102;
    const int MusicProducer = 103;
    const int MusicProduction = 104;
    const int MusicProductionAssistance = 105;
    const int OnlineEditingSupervision = 106;
    const int OnlineEditor = 107;
    const int OnlineEditorManager = 108;
    const int OpeningAnimation = 109;
    const int OriginalCharacterDesign = 110;
    const int OriginalCreator = 111;
    const int OriginalIllustration = 112;
    const int OriginalStory = 113;
    const int Photography = 114;
    const int PhotographyAssistance = 115;
    const int Planning = 116;
    const int PlanningCooperation = 117;
    const int PlanningManager = 118;
    const int PlanningProducer = 119;
    const int PostProductionAssistant = 120;
    const int PrincipleDrawing = 121;
    const int Producer = 122;
    const int Production = 123;
    const int ProductionAssistant = 124;
    const int ProductionControl = 125;
    const int ProductionCoordination = 126;
    const int ProductionDesk = 127;
    const int ProductionManager = 128;
    const int ProductionOfficeWork = 129;
    const int ProductionStudio = 130;
    const int Promotion = 131;
    const int PropDesign = 132;
    const int Publication = 133;
    const int Publicity = 134;
    const int PublicityAssistance = 135;
    const int Recording = 136;
    const int RecordingAssistant = 137;
    const int RecordingEngineer = 138;
    const int ReRecordingMixing = 139;
    const int Screenplay = 140;
    const int Script = 141;
    const int SecondKeyAnimation = 142;
    const int SellingAgency = 143;
    const int SeriesComposition = 144;
    const int SeriesCompositionAssistant = 145;
    const int SeriesDirector = 146;
    const int SeriesEpisodeDirector = 147;
    const int SeriesProductionDirector = 148;
    const int SetDesign = 149;
    const int Setting = 150;
    const int SettingManager = 151;
    const int SettingProduction = 152;
    const int Sound = 153;
    const int SoundDirector = 154;
    const int SoundEffects = 155;
    const int SoundManager = 156;
    const int SoundMixer = 157;
    const int SoundProduction = 158;
    const int SoundSupervisor = 159;
    const int SoundWorkManager = 160;
    const int SpecialEffects = 161;
    const int Sponsor = 162;
    const int Spotting = 163;
    const int Story = 164;
    const int StoryAndArt = 165;
    const int StoryComposition = 166;
    const int Storyboard = 167;
    const int Supervision = 168;
    const int ThemeSongArrangement = 169;
    const int ThemeSongComposition = 170;
    const int ThemeSongLyrics = 171;
    const int ThemeSongPerformance = 172;
    const int Titling = 173;
    const int TouchUp = 174;
    const int TouchUpAssistance = 175;
    const int TouchUpInspection = 176;
    const int TouchUpManager = 177;
    const int TwoDimensionalEffects = 178;
    const int TwoDimensionalEffectsChief = 179;
    const int Vocal = 180;
    const int QualityAssurance = 181;
    const int Translator = 182;

    /**
     * The name and description of every enum member.
     *
     * @var array
     */
    protected static array $details = [
        self::Other => ['name' => 'Other', 'description' => 'Any role that does not fit into the other categories.'],
        self::ADRDirector => ['name' => 'ADR Director', 'description' => 'Oversees the dubbing process, ensuring voice actors\' performances match lip flaps and intent.'],
        self::AnimationCharacterDesign => ['name' => 'Animation Character Design', 'description' => 'Designs and illustrates characters, often working closely with the original creator or source material.'],
        self::AnimationCheck => ['name' => 'Animation Check', 'description' => 'Ensures each frame is animated correctly, adhering to consistency, quality, and continuity standards.'],
        self::AnimationDirector => ['name' => 'Animation Director', 'description' => 'Oversees the animation team, ensuring the visual storytelling meets the director\'s and client\'s vision.'],
        self::AnimationDirectorAssistant => ['name' => 'Animation Director Assistant', 'description' => 'Supports the Animation Director in their duties, such as handling animators and ensuring quality standards.'],
        self::AnimationProducer => ['name' => 'Animation Producer', 'description' => 'Manages the animation project from pre-production to post-production, coordinating with all departments and ensuring deadlines are met.'],
        self::AnimationProduction => ['name' => 'Animation Production', 'description' => 'Refers to the process of bringing an animated project to life, from storyboarding to keyframing, inbetweening, coloring, and compositing.'],
        self::AnimationProductionAssistance => ['name' => 'Animation Production Assistance', 'description' => 'Provides support in various aspects of the animation production process, including administrative tasks, scheduling, and budgeting.'],
        self::AnimationSupervision => ['name' => 'Animation Supervision', 'description' => 'Oversees and directs the animation team, ensuring that the animation adheres to the creative vision of the project.'],
        self::Animator => ['name' => 'Animator', 'description' => 'Creates the individual frames that make up the animation, bringing the characters and scenes to life.'],
        self::Art => ['name' => 'Art', 'description' => 'Responsible for creating the overall look and feel of the series, from character designs to backgrounds and props.'],
        self::ArtAssistant => ['name' => 'Art Assistant', 'description' => 'Provides support to the art team, including researching and gathering reference materials and assisting with the creation of art assets.'],
        self::ArtDirector => ['name' => 'Art Director', 'description' => 'Oversees the art team and ensures that the visual style of the series is consistent and meets the creative vision of the project.'],
        self::ArtDirectorAssistant => ['name' => 'Art Director Assistant', 'description' => 'Provides support to the art director, including managing schedules and deadlines and communicating with the rest of the production team.'],
        self::ArtSetting => ['name' => 'Art Setting', 'description' => 'Creates detailed designs and sketches of the various settings in the series, including backgrounds and props.'],
        self::Assistance => ['name' => 'Assistance', 'description' => 'Provides general support to the production team, including administrative tasks and communication between different departments.'],
        self::AssistantAnimationDirector => ['name' => 'Assistant Animation Director', 'description' => 'Assists the animation director in overseeing the animation team and ensuring that the animation adheres to the creative vision of the project.'],
        self::AssistantDirector => ['name' => 'Assistant Director', 'description' => 'Provides support to the director, including managing schedules and deadlines and communicating with the rest of the production team.'],
        self::AssistantEngineer => ['name' => 'Assistant Engineer', 'description' => 'Provides technical support to the production team, including managing equipment and troubleshooting technical issues.'],
        self::AssistantEpisodeDirector => ['name' => 'Assistant Episode Director', 'description' => 'Assists the episode director with tasks such as storyboarding, layout, and animation supervision.'],
        self::AssistantProducer => ['name' => 'Assistant Producer', 'description' => 'Assists the producer with various aspects of production, such as scheduling, budgeting, and logistics.'],
        self::AssistantProductionCoordinator => ['name' => 'Assistant Production Coordinator', 'description' => 'Assists the production coordinator with tasks such as scheduling, budgeting, and communication.'],
        self::AssociateCastingDirector => ['name' => 'Associate Casting Director', 'description' => 'Assists the casting director with tasks such as auditions, talent scouting, and actor management.'],
        self::AssociateProducer => ['name' => 'Associate Producer', 'description' => 'Assists the producer with various aspects of production, such as financing, marketing, and distribution.'],
        self::AudioRecording => ['name' => 'Audio Recording', 'description' => 'Records sound effects, dialogue, and music for the production.'],
        self::AudioRecordingAdjustment => ['name' => 'Audio Recording Adjustment', 'description' => 'Edits and adjusts recorded audio to fit the needs of the production.'],
        self::AudioRecordingAssistant => ['name' => 'Audio Recording Assistant', 'description' => 'Assists the audio recording team with tasks such as setup, mixing, and editing.'],
        self::AudioRecordingDirection => ['name' => 'Audio Recording Direction', 'description' => 'Directs the actors during the recording of dialogue and other vocal performances.'],
        self::AudioRecordingProduction => ['name' => 'Audio Recording Production', 'description' => 'Oversees the audio recording process and ensures it meets the quality standards of the production.'],
        self::AudioRecordingStudio => ['name' => 'Audio Recording Studio', 'description' => 'Provides a space and equipment for the recording of sound effects, dialogue, and music.'],
        self::BackgroundArt => ['name' => 'Background Art', 'description' => 'Creates and designs the background art for the production.'],
        self::BackgroundArtProcessing => ['name' => 'Background Art Processing', 'description' => 'Edits and enhances the background art to fit the needs of the production.'],
        self::CastingDirector => ['name' => 'Casting Director', 'description' => 'Casts actors for the production and manages their schedules and contracts.'],
        self::CellInspection => ['name' => 'Cell Inspection', 'description' => 'Checks animation cells for quality and consistency.'],
        self::CGIDirector => ['name' => 'CGI Director', 'description' => 'Oversees the use of computer-generated imagery (CGI) in the production.'],
        self::CGIProducer => ['name' => 'CGI Producer', 'description' => 'Manages the use of computer-generated imagery (CGI) in the production.'],
        self::CGIProduction => ['name' => 'CGI Production', 'description' => 'Creates and designs computer-generated imagery (CGI) for the production.'],
        self::CGIProductionDesk => ['name' => 'CGI Production Desk', 'description' => 'Coordinates and manages the use of computer-generated imagery (CGI) in the production.'],
        self::CGIProductionManagerAssistant => ['name' => 'CGI Production Manager Assistant', 'description' => 'Assists the CGI production manager with tasks such as scheduling, budgeting, and communication.'],
        self::CharacterDesign => ['name' => 'Character Design', 'description' => 'Responsible for creating and designing the appearance of characters in the series.'],
        self::ChiefAnimationDirector => ['name' => 'Chief Animation Director', 'description' => 'Oversees the animation process and ensures consistency in the visual style throughout the series or project.'],
        self::ChiefAnimationSupervisor => ['name' => 'Chief Animation Supervisor', 'description' => 'Provides guidance and support to the animation team to ensure quality and consistency in the animation process.'],
        self::ChiefDirector => ['name' => 'Chief Director', 'description' => 'Has overall responsibility for the direction of the series and ensures that it aligns with the intended vision.'],
        self::ChiefProducer => ['name' => 'Chief Producer', 'description' => 'Has the highest level of authority in the production and ensures that the series is completed on time and budget.'],
        self::ChiefProductionAdvancement => ['name' => 'Chief Production Advancement', 'description' => 'Responsible for managing the production schedule, budget, and resources, ensuring the project is completed efficiently.'],
        self::ChiefSupervision => ['name' => 'Chief Supervision', 'description' => 'Responsible for supervising the production process and ensuring that the staff adheres to the intended vision and quality.'],
        self::CoDirector => ['name' => 'Co-Director', 'description' => 'Assists the chief director in overseeing the production and direction of the series.'],
        self::ColorDesign => ['name' => 'Color Design', 'description' => 'Designs the color palette for the series and ensures consistency in the color schemes.'],
        self::ColorDesignAssistance => ['name' => 'Color Design Assistance', 'description' => 'Assists the color designer in creating the color schemes and ensuring that the colors align with the intended vision.'],
        self::ColorSetting => ['name' => 'Color Setting', 'description' => 'Responsible for determining the colors to be used in the series and how they should be applied.'],
        self::ColorSpecificationInspection => ['name' => 'Color Specification Inspection', 'description' => 'Ensures that the colors are accurately applied in the final product, making necessary corrections.'],
        self::Composer => ['name' => 'Composer', 'description' => 'Creates the musical score or soundtrack for the series.'],
        self::ConceptDesign => ['name' => 'Concept Design', 'description' => 'Creates the initial concepts for the characters, settings, and world of the series.'],
        self::CoProducer => ['name' => 'Co-Producer', 'description' => 'Assists the chief producer in managing the production and ensuring the project is completed efficiently.'],
        self::CreativeProducer => ['name' => 'Creative Producer', 'description' => 'Involved in the creative direction of the series, collaborating with the chief producer and director.'],
        self::Creator => ['name' => 'Creator', 'description' => 'The original source of the series, such as a manga artist, light novel author, or game developer.'],
        self::CreatureDesign => ['name' => 'Creature Design', 'description' => 'Designs the appearance of creatures or monsters in the series.'],
        self::Design => ['name' => 'Design', 'description' => 'Creates the designs for various aspects of the series, such as props, vehicles, and weapons.'],
        self::DesignManager => ['name' => 'Design Manager', 'description' => 'Oversees the design team and ensures that the designs align with the intended vision and style of the project.'],
        self::DesignProduction => ['name' => 'Design Production', 'description' => 'Oversees the design team and ensures their designs meet the director\'s vision.'],
        self::DialogueEditing => ['name' => 'Dialogue Editing', 'description' => 'Edits and adjusts the dialogue audio to fit with the visual scenes.'],
        self::DigitalColoring => ['name' => 'Digital Coloring', 'description' => 'Digitally colors the animation frames.'],
        self::DigitalDirector => ['name' => 'Digital Director', 'description' => 'Uses digital technology to produce and edit animation.'],
        self::DigitalPaint => ['name' => 'Digital Paint', 'description' => 'Digitally paints the animation frames.'],
        self::DigitalPhotography => ['name' => 'Digital Photography', 'description' => 'Uses digital cameras to capture animation and live-action footage.'],
        self::DigitalProduction => ['name' => 'Digital Production', 'description' => 'Uses digital technology to produce and distribute a series.'],
        self::Director => ['name' => 'Director', 'description' => 'Directs the production, works with the scriptwriter, and oversees the animation and audio departments.'],
        self::DirectorOfDigitalPhotography => ['name' => 'Director Of Digital Photography', 'description' => 'Oversees the digital photography team and makes sure the visuals are of high quality.'],
        self::DirectorOfPhotography => ['name' => 'Director Of Photography', 'description' => 'Oversees the camera and lighting team and ensures the visual style is consistent with the director\'s vision.'],
        self::DVDProducer => ['name' => 'DVD Producer', 'description' => 'Oversees the production of the DVD version of a series.'],
        self::Editing => ['name' => 'Editing', 'description' => 'Cuts and splices together the animation, audio, and visual effects.'],
        self::Editor => ['name' => 'Editor', 'description' => 'Oversees the editing process and ensures the final product is cohesive and meets the director\'s vision.'],
        self::EditorAssistant => ['name' => 'Editor Assistant', 'description' => 'Assists the editor in the editing process.'],
        self::EpisodeDirector => ['name' => 'Episode Director', 'description' => 'Directs specific episodes, works with the scriptwriter, and oversees the animation and audio departments.'],
        self::ExecutiveProducer => ['name' => 'Executive Producer', 'description' => 'Manages the production and finances of the series, and ensures the final product is delivered on time and on budget.'],
        self::Film => ['name' => 'Film', 'description' => 'Uses traditional film cameras to capture animation and live-action footage.'],
        self::FilmEditing => ['name' => 'Film Editing', 'description' => 'Cuts and splices together the film footage, audio, and visual effects.'],
        self::FilmProcessing => ['name' => 'Film Processing', 'description' => 'Develops the film negatives to create the final film product.'],
        self::FinancialProduction => ['name' => 'Financial Production', 'description' => 'Manages the finances of the series production.'],
        self::GeneralManager => ['name' => 'General Manager', 'description' => 'Oversees the entire series production and ensures all departments are working effectively.'],
        self::HDEditor => ['name' => 'HD Editor', 'description' => 'Edits and adjusts the high-definition video and audio to fit with the visual scenes.'],
        self::ImageBoard => ['name' => 'Image Board', 'description' => 'Creates the rough sketches and storyboards that guide the animation process.'],
        self::InBetweenAnimation => ['name' => 'In-Between Animation', 'description' => 'Animates the intermediate frames between the key frames.'],
        self::InBetweenAnimationAssistance => ['name' => 'In-Between Animation Assistance', 'description' => 'Assists the in-between animators in creating the intermediate frames.'],
        self::InBetweenAnimationCheck => ['name' => 'In-Between Animation Check', 'description' => 'Checks the in-between animation frames for quality and consistency.'],
        self::InBetweenAnimationInspection => ['name' => 'In-Between Animation Inspection', 'description' => 'Inspects the in-between animation frames for quality and consistency.'],
        self::InsertedSongPerformance => ['name' => 'Inserted Song Performance', 'description' => 'Performs the music for the inserted songs in the series.'],
        self::KeyAnimation => ['name' => 'Key Animation', 'description' => 'Animates the important frames in the animation, which set the tone for the overall movement and action.'],
        self::Layout => ['name' => 'Layout', 'description' => 'Creates the initial designs for the characters, backgrounds, and props in the series.'],
        self::LogoDesign => ['name' => 'Logo Design', 'description' => 'Responsible for designing and creating logos for the series.'],
        self::Lyrics => ['name' => 'Lyrics', 'description' => 'Creates the lyrics for the songs featured in the series.'],
        self::MainAnimator => ['name' => 'Main Animator', 'description' => 'Oversees and directs the key animation of a series.'],
        self::MainTitleDesign => ['name' => 'Main Title Design', 'description' => 'Designs the main titles and opening credits of a series.'],
        self::MainTitlePhotography => ['name' => 'Main Title Photography', 'description' => 'Captures footage for the main titles and opening credits of a series.'],
        self::MechanicalDesign => ['name' => 'Mechanical Design', 'description' => 'Designs mechanical objects and machinery in a series.'],
        self::Music => ['name' => 'Music', 'description' => 'Composes and produces the music for the series.'],
        self::MusicArrangement => ['name' => 'Music Arrangement', 'description' => 'Arranges and adapts music to fit within a series.'],
        self::MusicAssistance => ['name' => 'Music Assistance', 'description' => 'Assists in the production of the music for the series.'],
        self::MusicDirector => ['name' => 'Music Director', 'description' => 'Oversees the production of the music for the series.'],
        self::MusicEngineer => ['name' => 'Music Engineer', 'description' => 'Records, mixes, and masters the music for the series.'],
        self::MusicManager => ['name' => 'Music Manager', 'description' => 'Manages the music production for the series.'],
        self::MusicProducer => ['name' => 'Music Producer', 'description' => 'Manages and produces the music for the series.'],
        self::MusicProduction => ['name' => 'Music Production', 'description' => 'Assists in the production of the music for the series.'],
        self::MusicProductionAssistance => ['name' => 'Music Production Assistance', 'description' => 'Provides assistance in the production of the music for the series.'],
        self::OnlineEditingSupervision => ['name' => 'Online Editing Supervision', 'description' => 'Supervises the online editing process for the series.'],
        self::OnlineEditor => ['name' => 'Online Editor', 'description' => 'Edits the series in an online environment.'],
        self::OnlineEditorManager => ['name' => 'Online Editor Manager', 'description' => 'Manages the online editing process for the series.'],
        self::OpeningAnimation => ['name' => 'Opening Animation', 'description' => 'Animates the opening credits of a series.'],
        self::OriginalCharacterDesign => ['name' => 'Original Character Design', 'description' => 'Designs the original characters for a series.'],
        self::OriginalCreator => ['name' => 'Original Creator', 'description' => 'The original creator of the source material of the series.'],
        self::OriginalIllustration => ['name' => 'Original Illustration', 'description' => 'Creates the original illustrations for a series.'],
        self::OriginalStory => ['name' => 'Original Story', 'description' => 'The original story that a series is based on.'],
        self::Photography => ['name' => 'Photography', 'description' => 'Responsible for capturing footage for a series.'],
        self::PhotographyAssistance => ['name' => 'Photography Assistance', 'description' => 'Provides assistance in capturing footage for a series.'],
        self::Planning => ['name' => 'Planning', 'description' => 'Involved in the planning and development of a series.'],
        self::PlanningCooperation => ['name' => 'Planning Cooperation', 'description' => 'Collaborates with other companies or individuals involved in the planning of the series.'],
        self::PlanningManager => ['name' => 'Planning Manager', 'description' => 'Manages the planning and development of a series.'],
        self::PlanningProducer => ['name' => 'Planning Producer', 'description' => 'Produces the planning and development of a series.'],
        self::PostProductionAssistant => ['name' => 'Post-Production Assistant', 'description' => 'Provides assistance in the post-production process for a series.'],
        self::PrincipleDrawing => ['name' => 'Principle Drawing', 'description' => 'Draws the key frames for a series.'],
        self::Producer => ['name' => 'Producer', 'description' => 'Manages and oversees the production of a series.'],
        self::Production => ['name' => 'Production', 'description' => 'Involved in the overall production of a series.'],
        self::ProductionAssistant => ['name' => 'Production Assistant', 'description' => 'Provides assistance in the production of a series.'],
        self::ProductionControl => ['name' => 'Production Control', 'description' => 'Monitors and manages the progress of the production of a series.'],
        self::ProductionCoordination => ['name' => 'Production Coordination', 'description' => 'Coordinates the various departments involved in the production of a series.'],
        self::ProductionDesk => ['name' => 'Production Desk', 'description' => 'Manages the production schedule and workflow for a series.'],
        self::ProductionManager => ['name' => 'Production Manager', 'description' => 'Manages the overall production of a series.'],
        self::ProductionOfficeWork => ['name' => 'Production Office Work', 'description' => 'Performs administrative and clerical tasks required in the production office.'],
        self::ProductionStudio => ['name' => 'Production Studio', 'description' => 'Responsible for producing and managing the production of a series.'],
        self::Promotion => ['name' => 'Promotion', 'description' => 'Coordinates advertising and marketing efforts to increase awareness and engagement with the production.'],
        self::PropDesign => ['name' => 'Prop Design', 'description' => 'Designs and creates detailed props and objects to enhance the visual setting and storytelling of the production.'],
        self::Publication => ['name' => 'Publication', 'description' => 'Manages the production\'s publishing schedule and content, ensuring consistent quality and adherence to brand standards.'],
        self::Publicity => ['name' => 'Publicity', 'description' => 'Develops and executes strategic publicity campaigns to raise awareness and drive engagement with the production.'],
        self::PublicityAssistance => ['name' => 'Publicity Assistance', 'description' => 'Supports the publicity team with administrative and creative tasks, including social media management and event planning.'],
        self::Recording => ['name' => 'Recording', 'description' => 'Oversees the recording process, ensuring high-quality sound and accurate voice acting performances.'],
        self::RecordingAssistant => ['name' => 'Recording Assistant', 'description' => 'Assists the recording team with scheduling, script review, and other administrative tasks.'],
        self::RecordingEngineer => ['name' => 'Recording Engineer', 'description' => 'Operates and maintains recording equipment to capture high-quality audio for the production.'],
        self::ReRecordingMixing => ['name' => 'Re-Recording Mixing', 'description' => 'Mixes and balances sound elements to create the final audio track for the production.'],
        self::Screenplay => ['name' => 'Screenplay', 'description' => 'Develops and writes the script for the production, working closely with the director and other key stakeholders.'],
        self::Script => ['name' => 'Script', 'description' => 'Transcribes and edits the script based on feedback from the director and other key stakeholders.'],
        self::SecondKeyAnimation => ['name' => '2nd Key Animation', 'description' => 'Assists the key animator with creating detailed and nuanced animation sequences.'],
        self::SellingAgency => ['name' => 'Selling Agency', 'description' => 'Manages the production\'s distribution and licensing agreements with international partners.'],
        self::SeriesComposition => ['name' => 'Series Composition', 'description' => 'Oversees the overall narrative direction and pacing of the production, ensuring consistency and coherence across episodes.'],
        self::SeriesCompositionAssistant => ['name' => 'Series Composition Assistant', 'description' => 'Supports the series composition team with research, analysis, and creative tasks.'],
        self::SeriesDirector => ['name' => 'Series Director', 'description' => 'Manages the overall creative direction and execution of the production, working closely with other key stakeholders.'],
        self::SeriesEpisodeDirector => ['name' => 'Series Episode Director', 'description' => 'Directs individual episodes, ensuring consistent quality and adherence to the production\'s overall creative vision.'],
        self::SeriesProductionDirector => ['name' => 'Series Production Director', 'description' => 'Oversees the overall production process, ensuring efficient and effective use of resources and timely delivery of episodes.'],
        self::SetDesign => ['name' => 'Set Design', 'description' => 'Creates and designs the detailed backgrounds and environments for the production.'],
        self::Setting => ['name' => 'Setting', 'description' => 'Develops and maintains the visual and thematic consistency of the production\'s setting and worldbuilding.'],
        self::SettingManager => ['name' => 'Setting Manager', 'description' => 'Oversees the production\'s setting and worldbuilding, ensuring consistency and adherence to brand standards.'],
        self::SettingProduction => ['name' => 'Setting Production', 'description' => 'Manages the setting and worldbuilding production process, ensuring efficient and effective use of resources.'],
        self::Sound => ['name' => 'Sound', 'description' => 'Creates and designs the production\'s overall sound, including music, sound effects, and ambient noise.'],
        self::SoundDirector => ['name' => 'Sound Director', 'description' => 'Oversees the sound production process, working closely with the director and other key stakeholders.'],
        self::SoundEffects => ['name' => 'Sound Effects', 'description' => 'Designs and creates unique and effective sound effects to enhance the production\'s audio.'],
        self::SoundManager => ['name' => 'Sound Manager', 'description' => 'Oversees the sound production process, ensuring consistent quality and adherence to the production\'s overall creative vision.'],
        self::SoundMixer => ['name' => 'Sound Mixer', 'description' => 'Balances and mixes sound elements to create the final audio track for the production.'],
        self::SoundProduction => ['name' => 'Sound Production', 'description' => 'Manages the sound production process, ensuring efficient and effective use of resources.'],
        self::SoundSupervisor => ['name' => 'Sound Supervisor', 'description' => 'Directs the overall sound design and production process, working closely with the director and other key stakeholders.'],
        self::SoundWorkManager => ['name' => 'Sound Work Manager', 'description' => 'Manages the sound production team and process, ensuring consistent quality and timely delivery of audio assets.'],
        self::SpecialEffects => ['name' => 'Special Effects', 'description' => 'Creates various special effects for the production.'],
        self::Sponsor => ['name' => 'Sponsor', 'description' => 'The company that provides funding for the production.'],
        self::Spotting => ['name' => 'Spotting', 'description' => 'The process of determining the timing of sound effects.'],
        self::Story => ['name' => 'Story', 'description' => 'Responsible for the overall story of the production.'],
        self::StoryAndArt => ['name' => 'Story & Art', 'description' => 'Responsible for both the story and the artwork.'],
        self::StoryComposition => ['name' => 'Story Composition', 'description' => 'Helps to develop the overall story of the production.'],
        self::Storyboard => ['name' => 'Storyboard', 'description' => 'Draws the visual sequence of the production.'],
        self::Supervision => ['name' => 'Supervision', 'description' => 'Oversees and manages the production process.'],
        self::ThemeSongArrangement => ['name' => 'Theme Song Arrangement', 'description' => 'Creates the arrangement for the theme song.'],
        self::ThemeSongComposition => ['name' => 'Theme Song Composition', 'description' => 'Writes the music for the theme song.'],
        self::ThemeSongLyrics => ['name' => 'Theme Song Lyrics', 'description' => 'Writes the lyrics for the theme song.'],
        self::ThemeSongPerformance => ['name' => 'Theme Song Performance', 'description' => 'Performs the opening or ending theme song.'],
        self::Titling => ['name' => 'Titling', 'description' => 'Creates the opening and closing titles for the production.'],
        self::TouchUp => ['name' => 'Touch Up', 'description' => 'Corrects minor mistakes in the artwork.'],
        self::TouchUpAssistance => ['name' => 'Touch Up Assistance', 'description' => 'Assists with correcting minor mistakes in the artwork.'],
        self::TouchUpInspection => ['name' => 'Touch Up Inspection', 'description' => 'Checks the artwork for minor mistakes.'],
        self::TouchUpManager => ['name' => 'Touch Up Manager', 'description' => 'Oversees the touch up process.'],
        self::TwoDimensionalEffects => ['name' => 'Two Dimensional Effects', 'description' => 'Creates various 2D effects for the production.'],
        self::TwoDimensionalEffectsChief => ['name' => 'Two Dimensional Effects Chief', 'description' => 'Oversees the creation of 2D effects.'],
        self::Vocal => ['name' => 'Vocal', 'description' => 'Provides vocals for the production.'],
        self::QualityAssurance => ['name' => 'Quality Assurance', 'description' => 'Tests the production for bugs and reports them before release.'],
        self::Translator => ['name' => 'Translator', 'description' => 'Translates the script into another language.'],
    ];

    /**
     * The display name of one of the enum members.
     *
     * @var string
     */
    public string $name;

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

        $this->name = StaffRole::getName($enumValue);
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
        return isset(self::$details[$value])
            ? __(self::$details[$value]['description'])
            : parent::getDescription($value);
    }

    /**
     * Get the enum member with the given display name.
     *
     * @param string $name
     * @return StaffRole|null
     */
    public static function fromName(string $name): ?StaffRole
    {
        $name = mb_strtolower(trim($name));
        $names = array_map('mb_strtolower', self::names());
        $value = array_search($name, $names, true);

        // MyAnimeList cuts long names to 30 characters on some pages.
        if ($value === false && mb_strlen($name) === 30) {
            $matches = array_filter($names, fn (string $roleName) => str_starts_with($roleName, $name));
            $value = count($matches) === 1 ? array_key_first($matches) : false;
        }

        return $value === false ? null : StaffRole::fromValue($value);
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
}

<?php

namespace App\Console\Commands\Importers;

use App\Enums\MediaCollection;
use App\Models\AppTheme;
use File;
use Illuminate\Console\Command;
use Illuminate\Http\File as HttpFile;
use Laravel\Telescope\Telescope;
use Pulse;
use Ramsey\Uuid\Uuid;
use Validator;

class ImportAppThemeScreenshots extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:app_theme_screenshots
                            {theme : The ID or name of the app theme}
                            {paths* : The screenshot files, in the order they are shown}
                            {--replace : Remove the theme\'s current screenshots once the new ones are added}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports the screenshots of an app theme from files.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $themeKey = $this->argument('theme');
        $appTheme = is_numeric($themeKey)
            ? AppTheme::where('id', '=', $themeKey)->first()
            : AppTheme::where('name', '=', $themeKey)->first();

        if ($appTheme === null) {
            $this->error('No app theme matches "' . $themeKey . '".');
            return Command::FAILURE;
        }

        $paths = $this->argument('paths');

        foreach ($paths as $path) {
            if (!File::isFile($path)) {
                $this->error('"' . $path . '" isn\'t a file.');
                return Command::FAILURE;
            }

            $validator = Validator::make(['screenshot' => new HttpFile($path)], [
                'screenshot' => ['image', AppTheme::SCREENSHOT_RULES],
            ]);

            if ($validator->fails()) {
                $this->error('"' . $path . '" isn\'t a valid screenshot: ' . $validator->errors()->first('screenshot'));
                return Command::FAILURE;
            }
        }

        Pulse::stopRecording();
        Telescope::stopRecording();

        $addedMedia = [];

        foreach ($paths as $path) {
            // The upload pipeline converts and moves the file it's given.
            $temporaryPath = sys_get_temp_dir() . '/' . Uuid::uuid4() . '.' . File::extension($path);
            File::copy($path, $temporaryPath);

            try {
                $addedMedia[] = $appTheme->addMedia($temporaryPath)
                    ->usingName($appTheme->name)
                    ->toMediaCollection(MediaCollection::Screenshot);
            } finally {
                File::delete($temporaryPath);
            }
        }

        if ($this->option('replace')) {
            $appTheme->clearMediaCollectionExcept(MediaCollection::Screenshot, $addedMedia);
        }

        $this->info('Imported ' . count($addedMedia) . ' screenshots for ' . $appTheme->name . '.');

        Pulse::startRecording();
        Telescope::startRecording();

        return Command::SUCCESS;
    }
}

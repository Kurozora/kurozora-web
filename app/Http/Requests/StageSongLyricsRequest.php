<?php

namespace App\Http\Requests;

use App\Services\SongLyricsImporter;
use Illuminate\Foundation\Http\FormRequest;

class StageSongLyricsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'lyrics' => ['bail', 'required_without:file', 'prohibits:file', 'array'],
            'file' => ['bail', 'required_without:lyrics', 'file', 'max:' . SongLyricsImporter::MAX_FILE_SIZE, 'extensions:ttml,xml'],
            'language' => ['bail', 'missing_with:lyrics', 'nullable', 'string', 'max:16'],
        ];
    }
}

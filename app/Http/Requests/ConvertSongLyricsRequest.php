<?php

namespace App\Http\Requests;

use App\Services\SongLyricsImporter;
use Illuminate\Foundation\Http\FormRequest;

class ConvertSongLyricsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'max:' . SongLyricsImporter::MAX_FILE_SIZE, 'extensions:ttml,xml,lrc,srt,ass,ssa'],
            'language' => ['nullable', 'string', 'max:16'],
        ];
    }
}

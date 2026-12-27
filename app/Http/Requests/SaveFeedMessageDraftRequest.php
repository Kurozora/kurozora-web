<?php

namespace App\Http\Requests;

use App\Models\FeedMessageDraft;
use Illuminate\Foundation\Http\FormRequest;

class SaveFeedMessageDraftRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return FeedMessageDraft::rules($this->filled('scheduled_at'));
    }
}

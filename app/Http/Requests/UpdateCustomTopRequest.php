<?php

namespace App\Http\Requests;

class UpdateCustomTopRequest extends UpdateSongsRequest
{
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:40'], ...parent::rules()];
    }

    public function title(): string
    {
        return trim($this->validated('title'));
    }
}

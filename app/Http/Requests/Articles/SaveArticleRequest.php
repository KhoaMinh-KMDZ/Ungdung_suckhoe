<?php

namespace App\Http\Requests\Articles;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SaveArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $article = $this->route('article');

        if ($article !== null) {
            return $user?->can('update', $article) ?? false;
        }

        return in_array($user?->role, [User::ROLE_ADMIN, User::ROLE_COACH], true);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:50'],
            'summary' => ['nullable', 'string', 'max:300'],
            'content' => ['required', 'string', 'max:15000'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,png,webp', 'max:2048'],
            'is_published' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'tiêu đề',
            'category' => 'chuyên mục',
            'summary' => 'tóm tắt',
            'content' => 'nội dung',
            'thumbnail' => 'ảnh đại diện',
            'is_published' => 'trạng thái xuất bản',
        ];
    }
}

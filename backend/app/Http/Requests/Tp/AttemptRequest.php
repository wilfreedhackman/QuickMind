<?php

namespace App\Http\Requests\Tp;

use App\Services\Sandbox\SqlStatementInspector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttemptRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['sql' => ['required', 'string', 'max:5000']];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $sql = (string) $this->input('sql');
                if ($sql !== '' && SqlStatementInspector::statementCount($sql) > 1) {
                    $validator->errors()->add('sql', 'Une seule requête à la fois.');
                }
            },
        ];
    }
}
